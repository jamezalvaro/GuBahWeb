<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MidtransService
{
    public function createSnapToken(Transaction $transaction, User $user): string
    {
        $url = $this->snapBaseUrl() . '/snap/v1/transactions';

        $response = $this->client()->post($url, [
            'transaction_details' => [
                'order_id' => $transaction->order_id,
                'gross_amount' => (int) $transaction->nominal,
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email' => $user->email,
            ],
            'item_details' => [
                [
                    'id' => 'GUBAH-PRO-MONTHLY',
                    'price' => (int) $transaction->nominal,
                    'quantity' => 1,
                    'name' => 'Langganan GuBah Pro (30 Hari)',
                ],
            ],
        ]);

        if (! $response->successful() || ! $response->json('token')) {
            Log::error('Midtrans Snap gagal membuat token', [
                'order_id' => $transaction->order_id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new RuntimeException('Layanan pembayaran sedang sibuk. Silakan coba beberapa saat lagi.');
        }

        return (string) $response->json('token');
    }

    public function fetchTransactionStatus(string $orderId): ?array
    {
        $url = $this->apiBaseUrl() . "/v2/{$orderId}/status";
        $response = $this->client()->get($url);

        if (! $response->successful()) {
            Log::warning('Gagal cek status Midtrans', [
                'order_id' => $orderId,
                'status' => $response->status(),
            ]);
            return null;
        }

        return $response->json();
    }

    public function isValidSignature(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        $serverKey = (string) config('services.midtrans.server_key');
        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($expected, $signatureKey);
    }

    public function syncTransactionStatus(Transaction $transaction, string $midtransStatus, ?string $fraudStatus = null, ?string $paymentType = null): bool
    {
        $isPaid = $midtransStatus === 'settlement'
            || ($midtransStatus === 'capture' && ($fraudStatus === null || $fraudStatus === 'accept'));

        if ($isPaid) {
            // Hindari perpanjangan ganda jika webhook dan finish terpanggil bersamaan
            if ($transaction->status === 'paid') {
                return true;
            }

            DB::transaction(function () use ($transaction, $paymentType): void {
                $transaction->update([
                    'status' => 'paid',
                    'payment_type' => $paymentType ?? $transaction->payment_type,
                    'paid_at' => now(),
                ]);

                $user = $transaction->user;
                if ($user && $user->role !== 'admin') {
                    $baseDate = ($user->premium_until && $user->premium_until->isFuture())
                        ? $user->premium_until
                        : now();

                    $user->forceFill([
                        'role' => 'premium',
                        'premium_until' => $baseDate->copy()->addDays(30),
                    ])->save();
                }
            });

            return true;
        }

        if ($midtransStatus === 'expire') {
            $transaction->update(['status' => 'expired', 'payment_type' => $paymentType]);
        } elseif (in_array($midtransStatus, ['cancel', 'deny'], true)) {
            $transaction->update(['status' => 'failed', 'payment_type' => $paymentType]);
        }

        return false;
    }

    private function client(): PendingRequest
    {
        $serverKey = trim((string) config('services.midtrans.server_key'));

        if ($serverKey === '') {
            throw new RuntimeException('Konfigurasi layanan pembayaran belum lengkap.');
        }

        $request = Http::timeout(15)->withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Basic ' . base64_encode($serverKey . ':'),
        ]);

        if (app()->isLocal()) {
            $request = $request->withoutVerifying();
        }

        return $request;
    }

    private function snapBaseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }

    private function apiBaseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }
}