<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CheckCategoryStoreDuplicates extends Command
{
    protected $signature = 'catalog:check-category-store-duplicates
                            {--fix : Remove duplicates (keeps row with lowest id)}';

    protected $description = 'Check for duplicate (category_id, store_id) rows in category_store table';

    public function handle(): int
    {
        if (!Schema::hasTable('category_store')) {
            $this->warn('Table category_store does not exist.');
            return 0;
        }

        $duplicates = DB::table('category_store')
            ->select('category_id', 'store_id', DB::raw('COUNT(*) as cnt'), DB::raw('GROUP_CONCAT(id) as ids'))
            ->groupBy('category_id', 'store_id')
            ->having('cnt', '>', 1)
            ->get();

        if ($duplicates->isEmpty()) {
            $this->info('No duplicate (category_id, store_id) rows found.');
            return 0;
        }

        $this->warn('Found ' . $duplicates->count() . ' duplicate pair(s):');
        $this->table(
            ['category_id', 'store_id', 'count', 'ids'],
            $duplicates->map(fn ($d) => [$d->category_id, $d->store_id, $d->cnt, $d->ids])->toArray()
        );

        if ($this->option('fix')) {
            if (!$this->confirm('Remove duplicates? (keeps row with lowest id)')) {
                return 0;
            }
            foreach ($duplicates as $dup) {
                $keepId = DB::table('category_store')
                    ->where('category_id', $dup->category_id)
                    ->where('store_id', $dup->store_id)
                    ->min('id');
                $deleted = DB::table('category_store')
                    ->where('category_id', $dup->category_id)
                    ->where('store_id', $dup->store_id)
                    ->where('id', '!=', $keepId)
                    ->delete();
                $this->line("  Removed {$deleted} duplicate(s) for category_id={$dup->category_id}, store_id={$dup->store_id}");
            }
            $this->info('Done. Run migration to add unique constraint: php artisan migrate');
        } else {
            $this->line('');
            $this->info('Run with --fix to remove duplicates.');
        }

        return 0;
    }
}
