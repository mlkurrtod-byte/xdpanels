<?php

namespace Pterodactyl\XDPanel\Shop\Http\Controllers\Client;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\XDPanel\Models\Plan;
use Pterodactyl\XDPanel\Shop\Services\OrderService;
use Pterodactyl\Exceptions\DisplayException;

class ShopClientController extends Controller
{
    public function plans(): JsonResponse
    {
        $plans = Plan::query()->active()->get()->map(fn (Plan $p) => [
            'slug' => $p->slug,
            'name' => $p->name,
            'price' => $p->price,
            'formatted_price' => $p->formattedPrice(),
            'period' => $p->periodLabel(),
            'featured' => $p->featured,
        ]);

        return response()->json(['data' => $plans]);
    }

    public function store(Request $request, string $planSlug, OrderService $orders): JsonResponse|RedirectResponse
    {
        $plan = Plan::query()->where('slug', $planSlug)->where('is_active', true)->firstOrFail();

        try {
            $order = $orders->createDraft($plan, $request->only(['server_name']), $request->user());
            $url = route('xd.shop.invoice', $order);

            if ($request->expectsJson()) {
                return response()->json(['invoice_url' => $url, 'uuid' => $order->uuid]);
            }

            return redirect($url);
        } catch (DisplayException $e) {
            if ($request->expectsJson()) {
                return response()->json(['error' => $e->getMessage()], 422);
            }

            return back()->withErrors(['order' => $e->getMessage()]);
        }
    }
}