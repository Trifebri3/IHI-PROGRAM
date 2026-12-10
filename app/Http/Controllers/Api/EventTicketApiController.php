<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventTicketDeliveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventTicketApiController extends Controller
{
    /**
     * Real-time ketersediaan kuota & harga tiket event (mencegah overbooking).
     */
    public function availability($eventId)
    {
        $event = Event::findOrFail($eventId);
        $registeredCount = $event->activeRegistrationsCount();
        $remaining = max(0, (int) $event->quota - $registeredCount);

        return response()->json([
            'status' => 'success',
            'data' => [
                'event_id' => $event->id,
                'slug' => $event->slug,
                'title' => $event->title,
                'event_status' => $event->status ?? 'published',
                'registration_type' => $event->registration_type,
                'quota' => (int) $event->quota,
                'registered_count' => $registeredCount,
                'remaining_quota' => $remaining,
                'is_sold_out' => $remaining <= 0,
                'ticket_price' => (int) ($event->ticket_price ?? 0),
                'ticket_tiers' => $event->ticket_tiers ?? [],
                'updated_at' => now()->toIso8601String(),
            ],
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * Sinkronisasi & kunci kuota tiket secara atomik sebelum checkout/pembayaran.
     */
    public function syncAvailability(Request $request, $eventId)
    {
        $requestedQty = max(1, (int) $request->input('quantity', 1));

        $result = DB::transaction(function () use ($eventId, $requestedQty) {
            $event = Event::where('id', $eventId)->lockForUpdate()->firstOrFail();
            $registeredCount = EventRegistration::where('event_id', $event->id)
                ->where('payment_status', '!=', 'cancelled')
                ->count();
            $remaining = max(0, (int) $event->quota - $registeredCount);

            return [
                'event_id' => $event->id,
                'available' => ($event->status ?? 'published') === 'published' && $remaining >= $requestedQty,
                'remaining_quota' => $remaining,
                'requested_quantity' => $requestedQty,
                'ticket_price' => (int) ($event->ticket_price ?? 0),
                'synced_at' => now()->toIso8601String(),
            ];
        });

        return response()->json([
            'status' => $result['available'] ? 'success' : 'error',
            'data' => $result,
        ], $result['available'] ? 200 : 409);
    }

    /**
     * Webhook / callback Payment Gateway untuk konfirmasi pembayaran & kirim E-Tiket (Email + WA).
     */
    public function paymentWebhook(Request $request)
    {
        $validated = $request->validate([
            'ticket_number' => 'required|string',
            'payment_reference' => 'nullable|string|max:100',
            'status' => 'required|in:paid,cancelled',
        ]);

        $registration = DB::transaction(function () use ($validated) {
            $reg = EventRegistration::where('ticket_number', $validated['ticket_number'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($validated['status'] === 'paid' && $reg->payment_status !== 'paid') {
                $reg->update([
                    'payment_status' => 'paid',
                    'payment_reference' => $validated['payment_reference'] ?? $reg->payment_reference,
                    'paid_at' => now(),
                ]);
            } elseif ($validated['status'] === 'cancelled') {
                $reg->update([
                    'payment_status' => 'cancelled',
                ]);
            }

            return $reg->fresh(['event', 'user']);
        });

        $delivery = ['email_sent' => false, 'wa_sent' => false];
        if ($registration->payment_status === 'paid') {
            $delivery = EventTicketDeliveryService::dispatchTicketNotifications($registration);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'ticket_number' => $registration->ticket_number,
                'payment_status' => $registration->payment_status,
                'delivery' => $delivery,
            ],
        ]);
    }
}
