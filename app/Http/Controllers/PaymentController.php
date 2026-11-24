<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Midtrans\Config;
use Midtrans\Snap;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class PaymentController extends Controller
{
    public function __construct()
    {
        Config::$serverKey = env('MIDTRANS_SERVER_KEY');
        Config::$isProduction = env('MIDTRANS_IS_PRODUCTION', false);
        Config::$isSanitized = true;
        Config::$is3ds = true;

        Config::$curlOptions = [
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
        ];
    }

    // Menampilkan Halaman Upgrade (Sesuai UI Figma Anda)
    public function upgradePage()
    {
        return Inertia::render('Upgrade', [
            'midtransClientKey' => env('MIDTRANS_CLIENT_KEY')
        ]);
    }

    // Membuat Token Transaksi saat tombol Pro ditekan
public function checkout(Request $request)
    {
        $user = $request->user();
        $grossAmount = 49000;
        $orderId = 'PRO-' . $user->id . '-' . time();

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email' => $user->email,
            ],
            'item_details' => [
                [
                    'id' => 'GUBAH-PRO-01',
                    'price' => $grossAmount,
                    'quantity' => 1,
                    'name' => 'Upgrade GuBah Pro'
                ]
            ]
        ];

       // 1. Ambil Kunci dari .env
        $serverKey = trim(env('MIDTRANS_SERVER_KEY', ''));
        $isProduction = env('MIDTRANS_IS_PRODUCTION', false);

        // 2. RADAR DETEKSI KESALAHAN KUNCI (Super Ketat)
        if (empty($serverKey)) {
            return response()->json(['error' => 'Server Key masih KOSONG! Laravel belum membaca file .env.'], 500);
        }
        
        // Cek apakah tipenya Client Key (Sering tertukar)
        if (str_contains(strtolower($serverKey), 'client')) {
            return response()->json(['error' => 'SALAH KUNCI: Anda memasukkan Client Key ke kolom Server Key. Silakan ambil Server Key di Midtrans.'], 500);
        }

        // Cek apakah kuncinya dari mode Production (asli), padahal kita nembak URL Sandbox
        if (!str_starts_with($serverKey, 'SB-Mid-server-')) {
            return response()->json(['error' => 'KUNCI TIDAK COCOK: Kunci Sandbox WAJIB diawali dengan "SB-Mid-server-". Kunci Anda terbaca sebagai: ' . substr($serverKey, 0, 14) . '...'], 500);
        }

        // 3. Rakit Otorisasi Manual
        $authString = base64_encode($serverKey . ':');

        $url = $isProduction 
            ? 'https://app.midtrans.com/snap/v1/transactions' 
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        try {
            // 4. Tembak Midtrans dengan Header Manual yang Super Bersih
            $response = Http::withoutVerifying()
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Basic ' . $authString, // Otorisasi Anti-Gagal
                ])
                ->post($url, $params);

            if ($response->successful()) {
                return response()->json(['snap_token' => $response->json('token')]);
            } else {
                return response()->json(['error' => 'Midtrans Menolak: ' . $response->body()], 500);
            }

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // Endpoint Webhook untuk menerima notifikasi sukses dari Midtrans
    public function webhook(Request $request)
    {
        $notif = $request->all();
        
        $orderId = $notif['order_id'] ?? '';
        $statusCode = $notif['status_code'] ?? '';
        $grossAmount = $notif['gross_amount'] ?? '';
        $signatureKey = $notif['signature_key'] ?? '';
        $transactionStatus = $notif['transaction_status'] ?? '';
        
        $serverKey = env('MIDTRANS_SERVER_KEY');
        
        // PROTEKSI KRITIKAL: Validasi Signature (Mencegah Hacker Memalsukan Pembayaran)
        $mySignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        
        if ($mySignature !== $signatureKey) {
            \Illuminate\Support\Facades\Log::warning("Akses Webhook Ditolak: Signature Palsu (Order: {$orderId})");
            return response()->json(['error' => 'Invalid Signature'], 403);
        }

        // Jika asli, proses statusnya
        if ($transactionStatus == 'settlement' || $transactionStatus == 'capture') {
            $parts = explode('-', $orderId);
            if (isset($parts[1])) {
                $userId = $parts[1];
                \App\Models\User::where('id', $userId)->update(['role' => 'premium']);
                \Illuminate\Support\Facades\Log::info("User ID {$userId} resmi menjadi PRO.");
            }
        }
        return response()->json(['status' => 'success']);
    }

    // Fallback jika pembayaran selesai dan user kembali ke web
    public function finish(Request $request)
    {
        $user = $request->user();
        
        // Memaksa update role ke database tanpa peduli aturan $fillable
        $user->role = 'premium';
        $user->save();

        return redirect()->route('dashboard')->with('success', 'Selamat! Akun Anda kini menjadi GuBah PRO.');
    }
}