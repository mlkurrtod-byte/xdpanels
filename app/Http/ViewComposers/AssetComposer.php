<?php

namespace Pterodactyl\Http\ViewComposers;

use Illuminate\View\View;
use Pterodactyl\Services\Helpers\AssetHashService;

class AssetComposer
{
    /**
     * AssetComposer constructor.
     */
    public function __construct(private AssetHashService $assetHashService)
    {
    }

    /**
     * Provide access to the asset service in the views.
     */
    public function compose(View $view): void
    {
        $view->with('asset', $this->assetHashService);
        $view->with('siteConfiguration', [
            'name' => config('xdpanel.name') ?? config('app.name') ?? 'Pterodactyl',
            'locale' => config('app.locale') ?? 'en',
            // XD Panel branding (lihat config/xdpanel.php)
            'brand' => [
                'name' => config('xdpanel.name'),
                'tagline' => config('xdpanel.tagline'),
                'logo' => config('xdpanel.logo'),
                'logoMark' => config('xdpanel.logo_mark'),
            ],
            'recaptcha' => [
                'enabled' => config('recaptcha.enabled', false),
                'siteKey' => config('recaptcha.website_key') ?? '',
            ],
        ]);
    }
}
