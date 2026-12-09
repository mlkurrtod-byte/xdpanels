<?php

namespace Pterodactyl\XDPanel\Http\Controllers\Remote;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Models\Node;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\XDPanel\Services\DomainService;

/**
 * XD Panel: endpoint untuk agen sinkron Caddy di node (scripts/xdpanel-domains/).
 * Prefix /api/remote/xd, auth = token daemon node (sama seperti Wings).
 */
class DomainSyncController extends Controller
{
    public function __construct(private DomainService $service)
    {
    }

    /** Daftar domain terverifikasi yang harus dilayani node ini. */
    public function index(Request $request): JsonResponse
    {
        /** @var Node $node */
        $node = $request->attributes->get('node');

        return new JsonResponse(['data' => $this->service->routesForNode($node)]);
    }

    /** Agen melaporkan domain yang sertifikat SSL-nya sudah terbit. */
    public function status(Request $request): JsonResponse
    {
        $data = $request->validate([
            'active' => 'present|array|max:5000',
            'active.*' => 'string|max:253',
        ]);

        /** @var Node $node */
        $node = $request->attributes->get('node');

        return new JsonResponse(['active' => $this->service->reportSsl($node, $data['active'])]);
    }
}
