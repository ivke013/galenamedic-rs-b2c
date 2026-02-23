<?php

namespace Modules\Media\App\Console;

use Illuminate\Console\Command;
use Modules\Media\App\Services\MediaService;

/**
 * Seed default Media folders (hero, gallery, category image).
 * Alternative to: php artisan db:seed --class="Modules\Media\Database\Seeders\MediaDatabaseSeeder"
 */
class SeedMediaFoldersCommand extends Command
{
    protected $signature = 'media:seed-folders';

    protected $description = 'Create default Media folders (Hero slike kategorija, Galerija slika kategorija, Slika kategorije)';

    public function handle(MediaService $mediaService): int
    {
        $parent = $mediaService->getOrCreateFolderByName('Kategorije');
        $this->line("  <info>✓</info> Kategorije (ID: {$parent->id})");

        $brandsFolder = $mediaService->getOrCreateFolderByName('Brendovi');
        $this->line("  <info>✓</info> Brendovi (ID: {$brandsFolder->id})");

        foreach (['Hero', 'Galerija', 'Slika', 'OG'] as $name) {
            $folder = $mediaService->getOrCreateFolderByName($name, $parent->id);
            $this->line("  <info>✓</info>   └ {$name} (ID: {$folder->id})");
        }

        $this->info('Media folders created.');

        return 0;
    }
}
