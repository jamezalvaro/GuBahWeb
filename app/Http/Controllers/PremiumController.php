<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;

class PremiumController extends Controller
{
    // Render Halaman Kalkulator HPP
    public function kalkulator(Request $request)
    {
        // Mengamankan halaman khusus Premium
        if ($request->user()->role !== 'premium' && $request->user()->role !== 'admin') {
            return redirect()->route('dashboard')->with('error', 'Fitur ini khusus akun Premium.');
        }

        return Inertia::render('Premium/KalkulatorHpp', [
            'recipe' => $request->recipe // Data resep dikirim dari halaman Dashboard
        ]);
    }

    public function generateStrategy(Request $request, \App\Services\AiIdeationService $aiService)
    {
        $request->validate(['nama_resep' => 'required|string', 'bahan_baku' => 'required|string']);
        try {
            $result = $aiService->generateStrategy($request->nama_resep, $request->bahan_baku);
            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // Export PDF Cetak Biru
    public function exportPdf(Request $request)
    {
        $data = $request->validate([
            'nama_resep' => 'required|string',
            'waktu_total' => 'nullable|string',
            'alat_dibutuhkan' => 'nullable|array',
            'langkah_langkah' => 'nullable|array',
            'bahan' => 'required|array',
            'total_hpp' => 'required|numeric',
            'hpp_per_porsi' => 'required|numeric',
            'harga_jual' => 'required|numeric',
            'margin_persen' => 'required|numeric',
            'strategi' => 'nullable|array',
        ]);

        $pdf = Pdf::loadView('pdf.cetak-biru', $data);
        return $pdf->download('Cetak-Biru-' . str_replace(' ', '-', $data['nama_resep']) . '.pdf');
    }
}