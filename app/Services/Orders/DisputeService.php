<?php

namespace App\Services\Orders;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class DisputeService
{
    private const ALLOWED_CATEGORIES = [
        'not_delivered', 'wrong_item', 'damaged', 'quality_issue',
        'quantity_mismatch', 'late_delivery', 'other',
    ];

    private const ALLOWED_MIME = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
    private const MAX_FILE = 15728640;

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['dispute' => $message]);
    }

    private function history(int $id, ?int $actor, ?string $from, string $to, ?string $reason = null, array $meta = []): void
    {
        DB::table('dispute_status_history')->insert([
            'dispute_id' => $id,
            'actor_id' => $actor,
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'metadata' => $meta ? json_encode($meta) : null,
            'created_at' => now(),
        ]);
    }

    public function open(int $orderId, int $userId, string $category, string $description): object
    {
        if (!in_array($category, self::ALLOWED_CATEGORIES, true)) {
            $this->fail('فئة النزاع غير معتمدة.');
        }
        if (mb_strlen(trim($description)) < 20) {
            $this->fail('الوصف قصير جدًا.');
        }

        return DB::transaction(function () use ($orderId, $userId, $category, $description) {
            $order = DB::table('collective_orders')->where('id', $orderId)->lockForUpdate()->first();
            if (!$order || (int) $order->user_id !== $userId) {
                $this->fail('الطلب غير موجود أو غير تابع لك.');
            }
            if (!in_array($order->status, ['delivered', 'return_requested', 'returned'], true)) {
                $this->fail('لا يمكن فتح نزاع في هذه الحالة.');
            }
            if (DB::table('order_disputes')->where('collective_order_id', $orderId)
                ->whereIn('status', ['open', 'under_review', 'awaiting_supplier'])->exists()) {
                $this->fail('يوجد نزاع مفتوح لهذا الطلب.');
            }

            $id = DB::table('order_disputes')->insertGetId([
                'collective_order_id' => $orderId,
                'opened_by' => $userId,
                'supplier_id' => $order->supplier_id ?? null,
                'dispute_number' => 'DSP-' . strtoupper(Str::random(12)),
                'category' => $category,
                'status' => 'open',
                'priority' => 'normal',
                'description' => $description,
                'opened_at' => now(),
                'response_deadline' => now()->addDays(3),
                'resolution_deadline' => now()->addDays(10),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->history($id, $userId, null, 'open', 'فتح النزاع');
            return DB::table('order_disputes')->find($id);
        }, 3);
    }

    public function addMessage(int $disputeId, int $userId, string $body, bool $internal = false): object
    {
        if (trim($body) === '') {
            $this->fail('لا يمكن إرسال رسالة فارغة.');
        }

        return DB::transaction(function () use ($disputeId, $userId, $body, $internal) {
            $dispute = DB::table('order_disputes')->where('id', $disputeId)->lockForUpdate()->first();
            if (!$dispute || $dispute->status === 'resolved') {
                $this->fail('النزاع غير متاح للمراسلة.');
            }

            $isOpener = (int) $userId === (int) $dispute->opened_by;
            $isAssignee = $dispute->assigned_to && (int) $userId === (int) $dispute->assigned_to;
            $isSupplier = $dispute->supplier_id && DB::table('supplier_profiles')
                ->where('id', $dispute->supplier_id)->where('user_id', $userId)->exists();

            if (!$isOpener && !$isAssignee && !$isSupplier) {
                $this->fail('لا تملك صلاحية المشاركة.');
            }

            $id = DB::table('dispute_messages')->insertGetId([
                'dispute_id' => $disputeId,
                'user_id' => $userId,
                'message_type' => 'message',
                'body' => $body,
                'internal' => $isAssignee && $internal,
                'created_at' => now(),
            ]);

            if ($isSupplier && $dispute->status === 'open') {
                DB::table('order_disputes')->where('id', $disputeId)->update([
                    'status' => 'under_review', 'updated_at' => now(),
                ]);
                $this->history($disputeId, $userId, 'open', 'under_review', 'رد المورد');
            }

            return DB::table('dispute_messages')->find($id);
        }, 3);
    }

    public function attachEvidence(int $disputeId, int $userId, UploadedFile $file): object
    {
        if (!$file->isValid()) {
            $this->fail('الملف غير صالح.');
        }
        if ($file->getSize() > self::MAX_FILE) {
            $this->fail('حجم الملف كبير.');
        }
        $mime = $file->getMimeType();
        if (!in_array($mime, self::ALLOWED_MIME, true)) {
            $this->fail('نوع الملف غير مدعوم.');
        }

        return DB::transaction(function () use ($disputeId, $userId, $file, $mime) {
            $dispute = DB::table('order_disputes')->where('id', $disputeId)->lockForUpdate()->first();
            if (!$dispute || $dispute->status === 'resolved') {
                $this->fail('النزاع غير متاح لرفع الأدلة.');
            }
            $isOpener = (int) $userId === (int) $dispute->opened_by;
            $isAssignee = $dispute->assigned_to && (int) $userId === (int) $dispute->assigned_to;
            if (!$isOpener && !$isAssignee) {
                $this->fail('لا تملك صلاحية رفع الأدلة.');
            }

            $path = $file->store("private/disputes/{$disputeId}", 'local');
            if (!$path) {
                $this->fail('فشل تخزين الملف.');
            }

            try {
                $id = DB::table('dispute_evidence')->insertGetId([
                    'dispute_id' => $disputeId,
                    'uploaded_by' => $userId,
                    'disk' => 'local',
                    'path' => $path,
                    'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                    'mime_type' => $mime,
                    'size' => $file->getSize(),
                    'sha256' => hash_file('sha256', $file->getRealPath()),
                    'status' => 'pending_scan',
                    'created_at' => now(),
                ]);
                return DB::table('dispute_evidence')->find($id);
            } catch (Throwable $e) {
                Storage::disk('local')->delete($path);
                throw $e;
            }
        }, 3);
    }

    public function assign(int $disputeId, int $managerId, int $assigneeId): object
    {
        return DB::transaction(function () use ($disputeId, $managerId, $assigneeId) {
            $dispute = DB::table('order_disputes')->where('id', $disputeId)->lockForUpdate()->first();
            if (!$dispute || $dispute->status === 'resolved') {
                $this->fail('لا يمكن إسناد هذا النزاع.');
            }
            if (!DB::table('users')->where('id', $assigneeId)->where('account_status', 'active')->exists()) {
                $this->fail('المستخدم غير نشط أو غير موجود.');
            }

            DB::table('order_disputes')->where('id', $disputeId)->update([
                'assigned_to' => $assigneeId,
                'status' => 'under_review',
                'updated_at' => now(),
            ]);

            $this->history($disputeId, $managerId, $dispute->status, 'under_review', 'إسناد للمراجعة', [
                'assignee_id' => $assigneeId,
            ]);
            return DB::table('order_disputes')->find($disputeId);
        }, 3);
    }

    public function resolve(int $disputeId, int $reviewerId, string $resolution, string $notes): object
    {
        if (!in_array($resolution, ['member_favor', 'supplier_favor', 'partial_resolution', 'no_action'], true)) {
            $this->fail('قرار التسوية غير صحيح.');
        }
        if (trim($notes) === '') {
            $this->fail('يجب تسجيل سبب القرار.');
        }

        return DB::transaction(function () use ($disputeId, $reviewerId, $resolution, $notes) {
            $dispute = DB::table('order_disputes')->where('id', $disputeId)->lockForUpdate()->first();
            if (!$dispute || $dispute->status === 'resolved') {
                $this->fail('النزاع غير موجود أو مُسوّى مسبقًا.');
            }

            DB::table('order_disputes')->where('id', $disputeId)->update([
                'status' => 'resolved',
                'resolution' => $resolution,
                'resolution_notes' => $notes,
                'resolved_by' => $reviewerId,
                'resolved_at' => now(),
                'updated_at' => now(),
            ]);

            $this->history($disputeId, $reviewerId, $dispute->status, 'resolved', $notes);
            return DB::table('order_disputes')->find($disputeId);
        }, 3);
    }

    public function overdue(): array
    {
        return DB::table('order_disputes')
            ->whereIn('status', ['open', 'under_review', 'awaiting_supplier'])
            ->where('response_deadline', '<', now())
            ->orderBy('response_deadline')
            ->get()
            ->all();
    }

    public function timeline(int $disputeId): array
    {
        return DB::table('dispute_status_history')
            ->where('dispute_id', $disputeId)
            ->orderBy('created_at')
            ->get()
            ->all();
    }
}
