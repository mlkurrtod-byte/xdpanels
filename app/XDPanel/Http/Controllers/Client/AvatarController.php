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
            'avatar.required' => 'Pilih gambar terlebih dahulu.',
            'avatar.max' => 'Ukuran gambar maksimal 2 MB.',
            'avatar.mimes' => 'Format harus JPG, PNG, atau WebP.',
            'avatar.dimensions' => 'Ukuran gambar minimal 64×64 dan maksimal 6000×6000 piksel.',
            'avatar.file' => 'Upload gagal, coba lagi.',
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
