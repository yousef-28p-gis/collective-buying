<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Services\Management\PhaseFProductPricingService;
use Illuminate\Http\Request;

class PhaseFProductPricingController extends Controller
{
    public function __construct(
        private PhaseFProductPricingService $pricing
    ) {}

    public function history(int $productId)
    {
        return response()->json([
            'success' => true,
            'data' => $this->pricing->history($productId),
        ]);
    }

    public function update(Request $request, int $productId)
    {
        $validated = $request->validate([
            'price' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'currency' => ['required', 'string', 'in:ILS,USD,JOD,EUR'],
            'effective_from' => ['nullable', 'date'],
        ]);

        $result = $this->pricing->setPrice(
            $productId,
            (float) $validated['price'],
            $validated['currency'],
            $validated['effective_from'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل السعر الجديد وحفظ سجل الأسعار السابق.',
            'data' => $result,
        ]);
    }
}
