<?php

namespace App\Services\Suppliers;

use App\Models\SupplierProfile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SupplierOnboardingService
{
    public function register(int $userId, array $data): SupplierProfile
    {
        $name = trim((string) ($data['business_name'] ?? ''));

        if ($name === '' || mb_strlen($name) > 200) {
            throw new InvalidArgumentException('Invalid business name.');
        }

        return DB::transaction(function () use ($userId, $data, $name) {
            return SupplierProfile::query()->firstOrCreate(
                ['user_id' => $userId],
                [
                    'business_name' => $name,
                    'business_type' => $data['business_type'] ?? null,
                    'registration_number' => $data['registration_number'] ?? null,
                    'tax_number' => $data['tax_number'] ?? null,
                    'contact_phone' => $data['contact_phone'] ?? null,
                    'contact_email' => $data['contact_email'] ?? null,
                    'city' => $data['city'] ?? null,
                    'business_address' => $data['business_address'] ?? null,
                    'description' => $data['description'] ?? null,
                    'status' => 'pending',
                ]
            );
        });
    }

    public function review(
        int $supplierId,
        int $reviewerId,
        string $decision,
        ?string $notes = null
    ): SupplierProfile {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw new InvalidArgumentException('Invalid supplier decision.');
        }

        return DB::transaction(function () use (
            $supplierId,
            $reviewerId,
            $decision,
            $notes
        ) {
            $supplier = SupplierProfile::query()
                ->lockForUpdate()
                ->findOrFail($supplierId);

            if (!in_array($supplier->status, ['pending', 'rejected'], true)) {
                throw new InvalidArgumentException('Supplier cannot be reviewed.');
            }

            $supplier->update([
                'status' => $decision,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ]);

            return $supplier->refresh();
        });
    }
}
