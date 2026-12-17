<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateIdeationRequest;
use App\Services\AiIdeationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class IdeationController extends Controller
{
    public function generate(GenerateIdeationRequest $request, AiIdeationService $aiService): JsonResponse
    {
        $user = $request->user();
        $ingredients = $request->validated('ingredients');

        if ($user->role === 'free') {
            $usageToday = DB::table('innovations')
                ->where('user_id', $user->id)
                ->whereDate('created_at', today())
                ->count();

            if ($usageToday >= 5) {
                return response()->json([
                    'error' => 'Limit harian habis (5/5). Upgrade ke GuBah Pro untuk inovasi tanpa batas!',
                ], 429);
            }
        }

        try {
            $result = $aiService->generateRecipe($ingredients);

            DB::table('innovations')->insert([
                'user_id' => $user->id,
                'ingredients' => $ingredients,
                'ai_response' => json_encode($result),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json($result);
        } catch (Throwable $e) {
            if ($e->getMessage() === 'PRO_TRIGGER') {
                return response()->json(['is_pro_trigger' => true], 403);
            }

            if ($e->getCode() === 400 || str_contains($e->getMessage(), 'tidak valid')) {
                return response()->json(['error' => $e->getMessage()], 400);
            }

            Log::error('Gagal generate ideasi AI', ['message' => $e->getMessage()]);

            return response()->json([
                'error' => 'Mesin ide kami sedang beristirahat. Silakan coba klik Generate sekali lagi dalam beberapa detik.',
            ], 503);
        }
    }
}