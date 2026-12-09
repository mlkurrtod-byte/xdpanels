<?php

namespace Database\Seeders;

use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Nest;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Services\Nests\NestCreationService;
use Pterodactyl\Services\Eggs\Sharing\EggImporterService;
use Pterodactyl\Services\Eggs\Sharing\EggUpdateImporterService;

/**
 * XD Panel: satu nest per runtime (NodeJS, Python, Bun, Golang, Lavalink, Minecraft, Web Hosting).
 * Isinya dibuat oleh database/Seeders/xdpanel-eggs/build.php: satu folder per nest
 * (`_nest.json` = nama & deskripsi, `egg-*.json` = egg).
 *
 * Aman dijalankan berulang:
 * - egg yang sudah ada di-update, bukan diduplikasi;
 * - egg XD yang masih ada di nest lain (mis. nest lama "XD Panel Apps") dipindah ke nest barunya,
 *   termasuk server yang memakai egg itu (kolom servers.nest_id ikut diperbarui);
 * - nest lama "XD Panel Apps" dihapus kalau sudah kosong.
 *
 * Terpisah dari NestSeeder/EggSeeder bawaan Pterodactyl agar upgrade upstream tidak konflik.
 *
 *   php artisan db:seed --class="Database\Seeders\XDPanelEggSeeder" --force
 */
class XDPanelEggSeeder extends Seeder
{
    public const NEST_AUTHOR = 'eggs@xdpanel.local';
    public const LEGACY_NEST_NAME = 'XD Panel Apps';

    public function __construct(
        private NestCreationService $nestCreationService,
        private EggImporterService $importerService,
        private EggUpdateImporterService $updateImporterService,
    ) {
    }

    public function run(): void
    {
        foreach (glob(database_path('Seeders/xdpanel-eggs/*/_nest.json')) ?: [] as $nestFile) {
            $meta = json_decode(file_get_contents($nestFile), true, 512, JSON_THROW_ON_ERROR);
            $nest = $this->findOrCreateNest($meta['name'], $meta['description']);
            $this->importDirectory($nest, dirname($nestFile));
        }

        $this->removeLegacyNest();
    }

    private function findOrCreateNest(string $name, string $description): Nest
    {
        $nest = Nest::query()->where('author', self::NEST_AUTHOR)->where('name', $name)->first();

        if ($nest) {
            if ($nest->description !== $description) {
                $nest->update(['description' => $description]);
            }

            return $nest;
        }

        $this->command?->comment("Created nest {$name}");

        return $this->nestCreationService->handle(['name' => $name, 'description' => $description], self::NEST_AUTHOR);
    }

    private function importDirectory(Nest $nest, string $directory): void
    {
        foreach (glob($directory . '/egg-*.json') ?: [] as $path) {
            $decoded = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            $file = new UploadedFile($path, basename($path), 'application/json', null, true);

            // Cari egg XD dengan nama ini di nest mana pun (bisa masih di nest lama).
            $egg = Egg::query()
                ->where('author', $decoded['author'])
                ->where('name', $decoded['name'])
                ->whereHas('nest', fn ($q) => $q->where('author', self::NEST_AUTHOR))
                ->first();

            if ($egg instanceof Egg) {
                if ($egg->nest_id !== $nest->id) {
                    $this->moveEgg($egg, $nest);
                }
                $this->updateImporterService->handle($egg, $file);
                $this->command?->info("Updated {$nest->name} / {$decoded['name']}");
            } else {
                $this->importerService->handle($file, $nest->id);
                $this->command?->comment("Created {$nest->name} / {$decoded['name']}");
            }
        }
    }

    /** Pindahkan egg (dan server yang memakainya) ke nest lain. */
    private function moveEgg(Egg $egg, Nest $nest): void
    {
        DB::transaction(function () use ($egg, $nest) {
            $servers = DB::table('servers')->where('egg_id', $egg->id)->update(['nest_id' => $nest->id]);
            $egg->forceFill(['nest_id' => $nest->id])->save();
            $this->command?->warn("Moved egg {$egg->name} to nest {$nest->name} ({$servers} server(s) updated)");
        });
    }

    private function removeLegacyNest(): void
    {
        $legacy = Nest::query()->where('author', self::NEST_AUTHOR)->where('name', self::LEGACY_NEST_NAME)->first();
        if (!$legacy) {
            return;
        }

        if ($legacy->eggs()->count() === 0 && DB::table('servers')->where('nest_id', $legacy->id)->count() === 0) {
            $legacy->delete();
            $this->command?->warn('Removed empty legacy nest ' . self::LEGACY_NEST_NAME);
        } else {
            $this->command?->warn('Legacy nest ' . self::LEGACY_NEST_NAME . ' still has eggs or servers, kept.');
        }
    }
}
