<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class CareClientService
{
    public static function submitTicket(array $payload): array
    {
        $careUrl = rtrim((string) env('CARE_URL', 'https://care.instituthijauindonesia.or.id'), '/');
        $careKey = (string) env('CARE_CLIENT_KEY', 'ihi-care-integration-key');

        try {
            $resp = Http::timeout(6)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-CARE-CLIENT-KEY' => $careKey,
                ])
                ->post($careUrl . '/api/v1/tickets', $payload);

            if ($resp->successful()) {
                return $resp->json();
            }

            return [
                'success' => false,
                'message' => $resp->json('message') ?? 'Gagal mengirim tiket ke CARE.',
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Layanan CARE sedang tidak terjangkau: ' . $e->getMessage(),
            ];
        }
    }
}
