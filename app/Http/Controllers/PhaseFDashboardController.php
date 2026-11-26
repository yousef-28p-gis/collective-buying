<?php

namespace App\Http\Controllers;

use App\Services\PhaseFDashboardService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PhaseFDashboardController extends Controller
{
    public function __construct(
        private PhaseFDashboardService $dashboard
    ) {}

    public function general(): JsonResponse
    {
        return response()->json($this->dashboard->general());
    }

    public function accounting(): JsonResponse
    {
        return response()->json($this->dashboard->accounting());
    }

    public function compliance(): JsonResponse
    {
        return response()->json($this->dashboard->compliance());
    }

    public function supplier(Request $request): JsonResponse
    {
        return response()->json(
            $this->dashboard->supplier((int) $request->user()->id)
        );
    }

    public function member(Request $request): JsonResponse
    {
        return response()->json(
            $this->dashboard->member((int) $request->user()->id)
        );
    }

    public function operationalReport(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date'],
            'until' => ['required', 'date', 'after_or_equal:from'],
        ]);

        return response()->json(
            $this->dashboard->operationalReport(
                $data['from'],
                $data['until']
            )
        );
    }

    public function financialReport(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date'],
            'until' => ['required', 'date', 'after_or_equal:from'],
            'currency' => ['nullable', 'string', 'size:3'],
        ]);

        return response()->json(
            $this->dashboard->financialReport(
                $data['from'],
                $data['until'],
                $data['currency'] ?? 'ILS'
            )
        );
    }

    public function exportOperational(Request $request): StreamedResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date'],
            'until' => ['required', 'date', 'after_or_equal:from'],
        ]);

        $report = $this->dashboard->operationalReport(
            $data['from'],
            $data['until']
        );

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');

            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['نوع البيانات', 'الحالة', 'العدد']);

            foreach ($report['orders'] as $row) {
                fputcsv($out, [
                    'طلبات',
                    $row->status,
                    $row->total,
                ]);
            }

            fputcsv($out, ['مجموعات الشراء', '', $report['groups']]);
            fputcsv($out, ['أعضاء جدد', '', $report['new_members']]);

            fclose($out);
        }, 'operational-report.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportFinancial(Request $request): StreamedResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date'],
            'until' => ['required', 'date', 'after_or_equal:from'],
            'currency' => ['nullable', 'string', 'size:3'],
        ]);

        $report = $this->dashboard->financialReport(
            $data['from'],
            $data['until'],
            $data['currency'] ?? 'ILS'
        );

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');

            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['البند', 'القيمة']);

            fputcsv($out, [
                'إجمالي المستحقات',
                $report['payables']->gross,
            ]);

            fputcsv($out, [
                'المدفوع',
                $report['payables']->paid,
            ]);

            fputcsv($out, [
                'العمولات',
                $report['commissions']->total,
            ]);

            fclose($out);
        }, 'financial-report.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
