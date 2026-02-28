<?php

namespace Tests;

trait WithStore
{
    protected function createDefaultStore(): void
    {
        \Modules\Store\App\Models\Store::firstOrCreate(
            ['domain' => 'localhost'],
            [
                'name' => 'Default',
                'code' => 'DEFAULT',
                'is_active' => true,
                'is_default' => true,
                'locale' => 'en',
                'timezone' => 'UTC',
            ]
        );
    }
}
