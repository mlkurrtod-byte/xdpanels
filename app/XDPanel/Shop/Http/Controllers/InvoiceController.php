<?php

namespace Pterodactyl\XDPanel\Shop\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\User;
use Pterodactyl\XDPanel\Shop\Models\Order;
use Pterodactyl\XDPanel\Shop\Services\CekPayClient;
use Pterodactyl\XDPanel\Shop\Services\OrderService;
use Pterodactyl\XDPanel\Shop\Enums\OrderStatus;
use Pterodactyl\Exceptions\DisplayException;

class InvoiceController extends Controller
{
    public function __construct(private OrderService $orders)
    {
    }

    public function show(Order $order): View|RedirectResponse
    {
        $order->load('plan');
        if ($order->status === OrderStatus::COMPLETED) {
            return redirect()->route('xd.shop.complete', $order);
        }

        $methods = [];
        try {
            $methods = CekPayClient::make()->paymentMethods();
        } catch (DisplayException) {
            $methods = [];
        }

        return view('xdpanel.shop.invoice', [
            'order' => $order,
            'methods' => $methods,
        ]);
    }

    public function pay(Request $request, Order $order): RedirectResponse
    {
        $request->validate([
            'payment_method_id' => 'required|string|max:64',
            'payment_method_label' => 'nullable|string|max:128',
        ]);

        try {
            $this->orders->attachPayment(
                $order,
                $request->input('payment_method_id'),
                $request->input('payment_method_label')
            );

            return redirect()->route('xd.shop.invoice', $order)->with('status', 'payment_created');
        } catch (DisplayException $e) {
            return back()->withErrors(['pay' => $e->getMessage()]);
        }
    }

    public function status(Order $order): JsonResponse
    {
        if ($order->cekpay_transaction_id) {
            $order = $this->orders->syncPaymentStatus($order);
        }

        return response()->json([
            'status' => $order->status,
            'label' => OrderStatus::label($order->status),
            'cekpay_status' => $order->payment_payload['status'] ?? null,
            'expected_amount' => $order->expected_amount,
            'server_id' => $order->server_id,
        ]);
    }

    public function complete(Order $order): RedirectResponse|View
    {
        $order->load(['plan', 'user']);
        if ($order->status !== OrderStatus::COMPLETED) {
            return redirect()->route('xd.shop.invoice', $order);
        }

        if (!Auth::check() && $order->user_id) {
            $user = User::query()->find($order->user_id);
            if ($user) {
                Auth::login($user);
                request()->session()->regenerate();
            }
        }

        return view('xdpanel.shop.complete', ['order' => $order]);
    }
}