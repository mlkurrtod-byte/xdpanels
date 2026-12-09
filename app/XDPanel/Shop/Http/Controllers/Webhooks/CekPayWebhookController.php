<?php

namespace Pterodactyl\XDPanel\Shop\Http\Controllers\Webhooks;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\XDPanel\Shop\Models\Order;
use Pterodactyl\XDPanel\Shop\Services\OrderService;
use Illuminate\Support\Facades\Log;

class CekPayWebhookController extends Controller
{
    public function __invoke(Request $request, OrderService $orders): Response
    {
        $payload = $request->all();
        $type = (string) ($payload['event'] ?? $payload['type'] ?? '');
        $data = $payload['data'] ?? $payload;
        $reference = $data['reference_id'] ?? $data['transaction']['reference_id'] ?? null;
        $status = strtoupper((string) ($data['status'] ?? $data['transaction']['status'] ?? ''));

        if (!$reference) {
            Log::warning('CekPay webhook without reference_id', ['payload' => $payload]);

            return response('', 400);
        }

        $order = Order::query()->where('uuid', $reference)->first();
        if (!$order) {
            return response('', 404);
        }

        if (!$order->cekpay_transaction_id && !empty($data['id'])) {
            $order->cekpay_transaction_id = (string) $data['id'];
            $order->save();
        }

        // Selalu verifikasi ke gateway — jangan provision dari webhook tanpa status PAID terkonfirmasi.
        $orders->syncPaymentStatus($order->fresh());

        return response('', 200);
    }
}