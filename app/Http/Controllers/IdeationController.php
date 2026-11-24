<?php

namespace App\Http\Controllers;

use App\Services\AiIdeationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IdeationController extends Controller
{
public function generate(Request $request, AiIdeationService $aiService)
    {
        $request->validate(['ingredients' => 'required|string']);

        // 1. Validasi manual: Pisahkan input berdasarkan koma
        $ingredientsArray = array_filter(array_map('trim', explode(',', $request->ingredients)));
        
        // 2. Tolak jika jumlah bahan kurang dari 3
        if (count($ingredientsArray) < 3) {
            return response()->json(['error' => 'Mohon masukkan minimal 3 bahan baku yang dipisahkan dengan tanda koma (,).'], 422);
        }

        $user = $request->user();

        // (Lanjutkan dengan logika limitasi 5 resep akun Free Anda seperti sebelumnya)
        if ($user->role === 'free') {
            $usageToday = DB::table('innovations')
                ->where('user_id', $user->id)
                ->whereDate('created_at', today())
                ->count();

            if ($usageToday >= 5) {
                return response()->json(['error' => 'Limit harian habis. Upgrade ke Premium untuk inovasi tanpa batas!'], 429);
            }
        }

        try {
            $result = $aiService->generateRecipe($request->ingredients);

            DB::table('innovations')->insert([
                'user_id' => $user->id,
                'ingredients' => $request->ingredients,
                'ai_response' => json_encode($result),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json($result);

        } catch (\Exception $e) {
            // Gunakan str_contains agar kebal terhadap spasi ekstra atau format tersembunyi
            if (str_contains($e->getMessage(), 'PRO_TRIGGER')) {
                return response()->json(['is_pro_trigger' => true], 403);
            }

            // Jika eror karena input bahan yang tidak valid (batu, semen, dll)
            if (str_contains($e->getMessage(), 'tidak valid')) {
                return response()->json(['error' => $e->getMessage()], 400);
            }

            // Jika error sistem lainnya (timeout, dll)
            return response()->json(['error' => $e->getMessage()], 500); 
        }
    }
}