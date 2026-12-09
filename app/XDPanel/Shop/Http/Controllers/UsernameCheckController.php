<?php

namespace Pterodactyl\XDPanel\Shop\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\User;
use Pterodactyl\XDPanel\Shop\Services\OrderService;

class UsernameCheckController extends Controller
{
    public function __invoke(Request $request, OrderService $orders): JsonResponse
    {
        $username = strtolower(trim((string) $request->query('username', '')));

        $available = $username !== ''
            && preg_match('/^[a-z0-9_]{2,32}$/', $username)
            && !User::query()->where('username', $username)->exists();

        return response()->json([
            'username' => $username,
            'available' => $available,
            'suggestions' => $available ? [] : $orders->suggestUsernames($username),
        ]);
    }
}