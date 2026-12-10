<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FonnteWhatsAppService
{
    /**
     * Normalisasi nomor HP Indonesia menjadi format 628xxx untuk Fonnte.
     */
    public static function normalizePhone(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (empty($digits)) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return strlen($digits) >= 9 ? $digits : null;
    }

    /**
     * Kirim pesan WhatsApp via API Fonnte.
     */
    public static function sendMessage(?string $targetPhone, string $message): array
    {
        $normalized = self::normalizePhone($targetPhone);
        $token = (string) config('services.fonnte.token');
        $endpoint = (string) config('services.fonnte.endpoint', 'https://api.fonnte.com/send');

        if (!$normalized) {
            return ['success' => false, 'reason' => 'invalid_phone'];
        }

        if (empty($token)) {
            Log::warning('Fonnte token belum dikonfigurasi.');
            return ['success' => false, 'reason' => 'missing_token'];
        }

        try {
            $response = Http::timeout(8)
                ->withHeaders([
                    'Authorization' => $token,
                ])
                ->asForm()
                ->post($endpoint, [
                    'target' => $normalized,
                    'message' => $message,
                    'countryCode' => '62',
                ]);

            $json = $response->json();
            $ok = $response->successful() && (($json['status'] ?? false) !== false);

            Log::info('Fonnte WhatsApp dispatch', [
                'target' => $normalized,
                'http_status' => $response->status(),
                'ok' => $ok,
                'response' => $json,
            ]);

            return [
                'success' => $ok,
                'status' => $response->status(),
                'response' => $json,
            ];
        } catch (\Throwable $e) {
            Log::error('Fonnte WhatsApp error: ' . $e->getMessage(), [
                'target' => $normalized,
            ]);

            return [
                'success' => false,
                'reason' => $e->getMessage(),
            ];
        }
    }
}
