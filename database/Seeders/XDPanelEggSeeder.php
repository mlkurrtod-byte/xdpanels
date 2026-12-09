<?php

namespace Database\Seeders;

use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Nest;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Pterodactyl\Services\Nests\NestCreationService;
use Pterodactyl\Services\Eggs\Sharing\EggImporterService;
use Pterodactyl\Services\Eggs\Sharing\EggUpdateImporterService;

/**
 * XD Panel: membuat nest "XD Panel Apps" berisi egg NodeJS, Bun, Python, Golang, Lavalink,
 * dan menambahkan egg Minecraft Purpur & Fabric ke nest "Minecraft".
 *
 * Terpisah dari NestSeeder/EggSeeder bawaan Pterodactyl agar upgrade upstream tidak konflik.
 * Aman dijalankan berulang: egg yang sudah ada akan di-update, bukan diduplikasi.
 *
 *   php artisan db:seed --class="Database\Seeders\XDPanelEggSeeder" --force
 */
class XDPanelEggSeeder extends Seeder
{
    public const NEST_NAME = 'XD Panel Apps';
    public const NEST_AUTHOR = 'eggs@xdpanel.local';

    public function __construct(
        private NestCreationService $nestCreationService,
        private EggImporterService $importerService,
        private EggUpdateImporterService $updateImporterService,
    ) {
    }

    public function run(): void
    {
        $nest = Nest::query()
            ->where('author', self::NEST_AUTHOR)
            ->where('name', self::NEST_NAME)
            ->first();

        if (!$nest) {
            $nest = $this->nestCreationService->handle([
                'name' => self::NEST_NAME,
                'description' => 'General purpose runtimes for bots, APIs and web apps (Node.js, Bun, Python, Go, Lavalink).',
            ], self::NEST_AUTHOR);
        }

        $this->importDirectory($nest, database_path('Seeders/xdpanel-eggs'));

        // Egg Minecraft tambahan (Purpur, Fabric) masuk ke nest "Minecraft" bawaan.
        $minecraft = Nest::query()->where('name', 'Minecraft')->orderBy('id')->first()
            ?? $this->nestCreationService->handle([
                'name' => 'Minecraft',
                'description' => 'Minecraft - the classic game from Mojang.',
            ], self::NEST_AUTHOR);

        $this->importDirectory($minecraft, database_path('Seeders/xdpanel-eggs/minecraft'));
    }

    private function importDirectory(Nest $nest, string $directory): void
    {
        foreach (glob($directory . '/*.json') as $path) {
            $decoded = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            $file = new UploadedFile($path, basename($path), 'application/json', null, true);

            $egg = $nest->eggs()
                ->where('author', $decoded['author'])
                ->where('name', $decoded['name'])
                ->first();

            if ($egg instanceof Egg) {
                $this->updateImporterService->handle($egg, $file);
                $this->command?->info('Updated ' . $decoded['name']);
            } else {
                $this->importerService->handle($file, $nest->id);
                $this->command?->comment('Created ' . $decoded['name']);
            }
        }
    }
}
