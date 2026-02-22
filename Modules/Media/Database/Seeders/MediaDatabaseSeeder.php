<?php

namespace Modules\Media\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Media\App\Services\MediaService;

class MediaDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Creates default folders for category images (hero, gallery).
     */
    public function run(): void
    {
        /** @var MediaService $mediaService */
        $mediaService = app(MediaService::class);

        $parent = $mediaService->getOrCreateFolderByName('Kategorije');
        $mediaService->getOrCreateFolderByName('Hero', $parent->id);
        $mediaService->getOrCreateFolderByName('Galerija', $parent->id);
        $mediaService->getOrCreateFolderByName('Slika', $parent->id);
        $mediaService->getOrCreateFolderByName('OG', $parent->id);
    }
}
