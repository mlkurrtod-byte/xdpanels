<?php

namespace Pterodactyl\XDPanel\Shop\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Contracts\View\View;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\XDPanel\Models\Plan;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\XDPanel\Shop\Services\OrderService;
use Pterodactyl\Exceptions\DisplayException;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orders,
        private AlertsMessageBag $alert,
    ) {
    }

    public function show(Plan $plan): View|RedirectResponse
    {
        if (!$plan->is_active) {
            abort(404);
        }

        try {
            $this->orders->assertShopOpen();
        } catch (DisplayException $e) {
            $this->alert->warning($e->getMessage())->flash();

            return redirect()->route('xd.plans');
        }

        return view('xdpanel.shop.order', [
            'plan' => $plan,
            'user' => auth()->user(),
        ]);
    }

    public function store(Request $request, Plan $plan): RedirectResponse
    {
        try {
            $order = $this->orders->createDraft($plan, $request->only([
                'username', 'password', 'password_confirmation', 'email', 'server_name',
            ]), auth()->user());

            return redirect()->route('xd.shop.invoice', $order);
        } catch (DisplayException $e) {
            return back()->withInput()->withErrors(['order' => $e->getMessage()]);
        }
    }
}