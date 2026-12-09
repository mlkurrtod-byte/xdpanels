<?php

namespace Pterodactyl\XDPanel\Shop\Http\Controllers\Admin;

use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Pterodactyl\Http\Controllers\Controller;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\XDPanel\Shop\Models\Order;
use Pterodactyl\XDPanel\Shop\Services\OrderService;
use Pterodactyl\XDPanel\Shop\Enums\OrderStatus;

class OrderAdminController extends Controller
{
    public function index(): View
    {
        $status = request()->query('status');
        $query = Order::query()->with('plan')->orderByDesc('id');
        if ($status) {
            $query->where('status', $status);
        }

        return view('admin.xdpanel.shop.orders', [
            'orders' => $query->paginate(25),
            'filter' => $status ?: 'all',
        ]);
    }

    public function retry(Order $order, OrderService $orders, AlertsMessageBag $alert): RedirectResponse
    {
        if ($order->status === OrderStatus::FAILED || $order->status === OrderStatus::PAID) {
            $order->status = OrderStatus::PAID;
            $order->paid_at = $order->paid_at ?? now();
            $order->save();
            $orders->queueProvision($order);
            $alert->success('Provisioning queued.')->flash();
        }

        return back();
    }
}