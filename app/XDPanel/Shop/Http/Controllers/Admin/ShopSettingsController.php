<?php

namespace Pterodactyl\XDPanel\Shop\Http\Controllers\Admin;

use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Pterodactyl\Http\Controllers\Controller;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Location;
use Pterodactyl\XDPanel\Shop\Models\ShopSettings;
use Pterodactyl\XDPanel\Shop\Services\CekPayClient;
use Pterodactyl\Exceptions\DisplayException;

class ShopSettingsController extends Controller
{
    public function edit(AlertsMessageBag $alert): View
    {
        $settings = ShopSettings::instance();

        return view('admin.xdpanel.shop.settings', [
            'settings' => $settings,
            'webhookUrl' => url('/api/webhooks/cekpay'),
            'nodes' => Node::query()->orderBy('name')->get(),
            'locations' => Location::query()->orderBy('short')->get(),
            'eggs' => Egg::query()->with('nest')->orderBy('name')->get(),
        ]);
    }

    public function update(AlertsMessageBag $alert): RedirectResponse
    {
        $settings = ShopSettings::instance();

        $settings->fill([
            'shop_enabled' => request()->boolean('shop_enabled'),
            'cekpay_base_url' => request()->input('cekpay_base_url', $settings->cekpay_base_url),
            'default_egg_id' => request()->input('default_egg_id') ?: null,
            'default_location_id' => request()->input('default_location_id') ?: null,
            'default_node_id' => request()->input('default_node_id') ?: null,
        ]);

        $keyUpdated = false;
        foreach (['cekpay_api_key', 'ptero_application_api_key', 'ptero_client_api_key', 'cekpay_webhook_secret'] as $key) {
            $val = request()->input($key);
            if (!is_string($val)) {
                continue;
            }
            $val = trim($val);
            if ($val === '') {
                continue;
            }
            $settings->putSecret($key, $val);
            if ($key === 'cekpay_api_key') {
                $keyUpdated = true;
            }
        }

        $settings->save();
        ShopSettings::flushCache();

        $msg = 'Shop settings saved.';
        if ($keyUpdated) {
            $msg .= ' CekPay API key diperbarui.';
        }
        $alert->success($msg)->flash();

        return redirect()->route('admin.xd.shop.settings');
    }

    public function testCekPay(AlertsMessageBag $alert): RedirectResponse
    {
        try {
            $count = count(CekPayClient::make()->paymentMethods());
            $alert->success("CekPay OK — {$count} metode pembayaran siap.")->flash();
        } catch (DisplayException $e) {
            $alert->danger($e->getMessage())->flash();
        }

        return redirect()->route('admin.xd.shop.settings');
    }
}