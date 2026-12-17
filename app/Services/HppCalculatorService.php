<?php

namespace App\Services;

use App\Models\FinancialCalculation;
use App\Models\User;

class HppCalculatorService
{
    public const CONVERSION_RATES = [
        'kg' => 1000,
        'g' => 1,
        'liter' => 1000,
        'ml' => 1,
        'sdm' => 15,
        'sdt' => 5,
        'pcs' => 1,
        'butir' => 1,
        'siung' => 1,
    ];

    public function calculateAndStore(User $user, array $payload): array
    {
        $yieldPorsi = max(1, (int) ($payload['yield_porsi'] ?? 1));
        $targetPorsi = max(1, (int) ($payload['target_porsi'] ?? 1));
        $marginPersen = (float) $payload['margin_persen'];
        $scaleFactor = $targetPorsi / $yieldPorsi;

        $calculatedItems = [];
        $totalHppResep = 0.0;

        foreach ($payload['bahan'] as $item) {
            $reqQty = (float) $item['req_qty'];
            $buyQty = (float) $item['buy_qty'];
            $buyPrice = (float) $item['buy_price'];
            $reqUnit = (string) $item['req_unit'];
            $buyUnit = (string) $item['buy_unit'];

            $baseReqQty = $reqQty * self::CONVERSION_RATES[$reqUnit];
            $baseBuyQty = $buyQty * self::CONVERSION_RATES[$buyUnit];

            $cost = ($buyPrice / $baseBuyQty) * $baseReqQty;
            $scaledQty = round($reqQty * $scaleFactor, 2);
            $scaledCost = round($cost * $scaleFactor, 2);

            $totalHppResep += $cost;

            $calculatedItems[] = [
                'nama' => $item['nama'],
                'label_asli' => $item['label_asli'] ?? $item['nama'],
                'req_qty' => $reqQty,
                'req_unit' => $reqUnit,
                'buy_qty' => $buyQty,
                'buy_unit' => $buyUnit,
                'buy_price' => $buyPrice,
                'cost' => round($cost, 2),
                'scaled_qty' => $scaledQty,
                'scaled_cost' => $scaledCost,
            ];
        }

        $totalHppResep = round($totalHppResep, 2);
        $hppPerPorsi = round($totalHppResep / $yieldPorsi, 2);
        $totalHppScaleUp = round($hppPerPorsi * $targetPorsi, 2);
        $hargaJualIdeal = round($hppPerPorsi * (1 + ($marginPersen / 100)), 2);
        $profitPerPorsi = round($hargaJualIdeal - $hppPerPorsi, 2);
        $totalProfitScaleUp = round($profitPerPorsi * $targetPorsi, 2);

        $record = FinancialCalculation::create([
            'user_id' => $user->id,
            'innovation_id' => $payload['innovation_id'] ?? null,
            'nama_resep' => $payload['nama_resep'],
            'yield_porsi' => $yieldPorsi,
            'target_porsi' => $targetPorsi,
            'target_margin_persen' => $marginPersen,
            'total_hpp_resep' => $totalHppResep,
            'hpp_per_porsi' => $hppPerPorsi,
            'total_hpp_scale_up' => $totalHppScaleUp,
            'harga_jual_ideal' => $hargaJualIdeal,
            'detail_bahan_json' => $calculatedItems,
        ]);

        return [
            'calculation_id' => $record->id,
            'yield_porsi' => $yieldPorsi,
            'target_porsi' => $targetPorsi,
            'margin_persen' => $marginPersen,
            'total_hpp' => $totalHppResep,
            'hpp_per_porsi' => $hppPerPorsi,
            'total_hpp_scale_up' => $totalHppScaleUp,
            'harga_jual' => $hargaJualIdeal,
            'profit_per_porsi' => $profitPerPorsi,
            'total_profit_scale_up' => $totalProfitScaleUp,
            'bahan' => $calculatedItems,
        ];
    }
}