<?php

namespace Pterodactyl\XDPanel\Http\Controllers\Client;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Pterodactyl\Models\User;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\XDPanel\Services\AvatarService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Upload/hapus foto profil milik user yang login, dan menyajikan foto profil.
 * User hanya bisa mengubah fotonya sendiri (selalu memakai $request->user()).
 */
class AvatarController extends Controller
{
    public function __construct(private AvatarService $avatars)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => [
                'required',
                'file',
                'max:' . AvatarService::MAX_KILOBYTES,
                'mimes:' . implode(',', AvatarService::MIMES),
                'dimensions:min_width=64,min_height=64,max_width=6000,max_height=6000',
            ],
        ], [
            'avatar.required' => 'Please choose an image first.',
            'avatar.max' => 'The image may not be larger than 2 MB.',
            'avatar.mimes' => 'The image must be a JPG, PNG or WebP file.',
            'avatar.dimensions' => 'The image must be between 64×64 and 6000×6000 pixels.',
            'avatar.file' => 'Upload failed, please try again.',
        ]);

        $url = $this->avatars->store($request->user(), $request->file('avatar'));

        return new JsonResponse(['avatar_url' => $url]);
    }

    public function delete(Request $request): Response
    {
        $this->avatars->delete($request->user());

        return response()->noContent();
    }

    /** Disajikan untuk user yang sudah login (dipakai di navbar, subuser, log aktivitas, admin). */
    public function show(User $user): StreamedResponse
    {
        abort_unless($this->avatars->exists($user), 404);

        return $this->avatars->disk()->response($this->avatars->path($user), null, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
