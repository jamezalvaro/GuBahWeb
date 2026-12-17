<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(private readonly MidtransService $midtrans) {}

    public function upgradePage(): Response
    {
        $isProduction = (bool) config('services.midtrans.is_production');

        return Inertia::render('Upgrade', [
            'midtransClientKey' => (string) config('services.midtrans.client_key'),
            'snapJsUrl' => $isProduction
                ? 'https://app.midtrans.com/snap/snap.js'
                : 'https://app.sandbox.midtrans.com/snap/snap.js',
            'proPrice' => (int) config('services.midtrans.pro_price'),
        ]);
    }

    public function checkout(Request $request): JsonResponse
    {
        $user = $request->user();
        $grossAmount = (int) config('services.midtrans.pro_price');
        $orderId = 'PRO-' . $user->id . '-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(4));

        $transaction = Transaction::create([
            'order_id' => $orderId,
            'user_id' => $user->id,
            'nominal' => $grossAmount,
            'status' => 'pending',
        ]);

        try {
            $snapToken = $this->midtrans->createSnapToken($transaction, $user);

            return response()->json([
                'snap_token' => $snapToken,
                'order_id' => $orderId,
            ]);
        } catch (Throwable $e) {
            $transaction->update(['status' => 'failed']);
            Log::error('Checkout pembayaran gagal', ['order_id' => $orderId, 'message' => $e->getMessage()]);

            return response()->json([
                'error' => 'Gagal memulai transaksi pembayaran. Silakan coba lagi beberapa saat.',
            ], 503);
        }
    }

    public function webhook(Request $request): JsonResponse
    {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signatureKey = (string) $request->input('signature_key', '');
        $transactionStatus = (string) $request->input('transaction_status', '');

        if (! $this->midtrans->isValidSignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            Log::warning('Akses Webhook ditolak: signature tidak valid', ['order_id' => $orderId]);
            return response()->json(['error' => 'Invalid Signature'], 403);
        }

        $transaction = Transaction::with('user')->where('order_id', $orderId)->first();

        if (! $transaction) {
            return response()->json(['error' => 'Transaksi tidak ditemukan'], 404);
        }

        $this->midtrans->syncTransactionStatus(
            $transaction,
            $transactionStatus,
            $request->input('fraud_status'),
            $request->input('payment_type')
        );

        return response()->json(['status' => 'ok']);
    }

    public function finish(Request $request): RedirectResponse
    {
        $orderId = (string) $request->query('order_id', '');

        if ($orderId === '') {
            return redirect()->route('upgrade')->with('error', 'Data transaksi tidak valid.');
        }

        $transaction = Transaction::with('user')
            ->where('order_id', $orderId)
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $transaction) {
            return redirect()->route('upgrade')->with('error', 'Transaksi tidak ditemukan.');
        }

        if ($transaction->status === 'paid') {
            return redirect()->route('dashboard')->with('success', 'Selamat! Akun Anda kini menjadi GuBah PRO.');
        }

        $remoteStatus = $this->midtrans->fetchTransactionStatus($orderId);

        if ($remoteStatus && $this->midtrans->syncTransactionStatus(
            $transaction,
            (string) ($remoteStatus['transaction_status'] ?? ''),
            $remoteStatus['fraud_status'] ?? null,
            $remoteStatus['payment_type'] ?? null
        )) {
            return redirect()->route('dashboard')->with('success', 'Selamat! Akun Anda kini menjadi GuBah PRO.');
        }

        return redirect()->route('upgrade')->with('error', 'Pembayaran belum terkonfirmasi lunas.');
    }
}