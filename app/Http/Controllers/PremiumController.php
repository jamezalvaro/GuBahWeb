<?php

namespace App\Http\Controllers;

use App\Http\Requests\CalculateHppRequest;
use App\Http\Requests\ExportBlueprintPdfRequest;
use App\Http\Requests\GenerateStrategyRequest;
use App\Services\AiIdeationService;
use App\Services\HppCalculatorService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Throwable;

class PremiumController extends Controller
{
    public function kalkulator(Request $request)
    {
        if (! $request->filled('recipe')) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'Pilih resep terlebih dahulu untuk menghitung HPP.');
        }

        return Inertia::render('Premium/KalkulatorHpp', [
            'recipe' => $request->input('recipe'),
        ]);
    }

    public function calculateHpp(CalculateHppRequest $request, HppCalculatorService $calculator): JsonResponse
    {
        $result = $calculator->calculateAndStore($request->user(), $request->validated());

        return response()->json($result);
    }

    public function generateStrategy(GenerateStrategyRequest $request, AiIdeationService $aiService): JsonResponse
    {
        try {
            $validated = $request->validated();
            $hargaJual = isset($validated['harga_jual']) ? (float) $validated['harga_jual'] : null;

            $result = $aiService->generateStrategy(
                $validated['nama_resep'],
                $validated['bahan_baku'],
                $hargaJual
            );

            return response()->json($result);
        } catch (Throwable $e) {
            Log::error('Gagal generate strategi AI', ['message' => $e->getMessage()]);

            return response()->json([
                'error' => 'Konsultan AI kami sedang sibuk. Silakan tekan tombol Generate kembali dalam beberapa detik.',
            ], 503);
        }
    }

    public function exportPdf(ExportBlueprintPdfRequest $request)
    {
        $data = $request->validated();

        try {
            $pdf = Pdf::loadView('pdf.cetak-biru', $data)->setPaper('a4', 'portrait');
            $filename = 'Cetak-Biru-' . Str::slug($data['nama_resep']) . '.pdf';

            return $pdf->download($filename);
        } catch (Throwable $e) {
            Log::error('Gagal render PDF Cetak Biru', ['message' => $e->getMessage()]);

            $message = 'Gagal membuat PDF. Silakan coba beberapa saat lagi, atau screenshot halaman ini.';

            if ($request->expectsJson()) {
                return response()->json(['error' => $message], 500);
            }

            return back()->with('error', $message);
        }
    }
}