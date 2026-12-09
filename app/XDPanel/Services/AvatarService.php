<?php

namespace Pterodactyl\XDPanel\Services;

use Pterodactyl\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Pterodactyl\Exceptions\DisplayException;

/**
 * Foto profil per user. Disimpan di disk "local" (storage/app/xdpanel/avatars/{uuid}.webp),
 * tidak butuh kolom database: ada/tidaknya file = punya/tidak punya foto.
 *
 * Setiap upload di-decode lalu di-encode ulang dengan GD (dipotong persegi 256px, WebP), sehingga
 * file yang bukan gambar asli ditolak dan metadata (EXIF, lokasi) ikut terbuang.
 */
class AvatarService
{
    public const SIZE = 256;
    public const MAX_KILOBYTES = 2048;
    public const MIMES = ['jpg', 'jpeg', 'png', 'webp'];

    private const DIRECTORY = 'xdpanel/avatars';

    public function disk(): Filesystem
    {
        return Storage::disk('local');
    }

    public function path(User $user): string
    {
        return self::DIRECTORY . '/' . $user->uuid . '.webp';
    }

    public function exists(User $user): bool
    {
        return $this->disk()->exists($this->path($user));
    }

    /** URL foto profil (dengan versi untuk cache-busting) atau null bila user belum upload. */
    public function url(User $user): ?string
    {
        if (!$this->exists($user)) {
            return null;
        }

        return route('xd.avatar', ['user' => $user->uuid]) . '?v=' . $this->disk()->lastModified($this->path($user));
    }

    /**
     * @throws DisplayException
     */
    public function store(User $user, UploadedFile $file): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($source === false) {
            throw new DisplayException('The file could not be read as an image.');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);

        $target = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagefill($target, 0, 0, imagecolorallocatealpha($target, 0, 0, 0, 127));
        imagecopyresampled(
            $target,
            $source,
            0,
            0,
            (int) (($width - $side) / 2),
            (int) (($height - $side) / 2),
            self::SIZE,
            self::SIZE,
            $side,
            $side
        );

        ob_start();
        imagewebp($target, null, 85);
        $contents = (string) ob_get_clean();
        imagedestroy($source);
        imagedestroy($target);

        if ($contents === '') {
            throw new DisplayException('The image could not be processed.');
        }

        $this->disk()->put($this->path($user), $contents);

        return (string) $this->url($user);
    }

    public function delete(User $user): void
    {
        $this->disk()->delete($this->path($user));
    }
}
