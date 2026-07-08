<?php

namespace Modules\Catalog\App\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Catalog\App\Services\ProductDescriptionHtmlUrlService;

class NormalizeDescriptionImageUrlsCommand extends Command
{
    protected $signature = 'catalog:normalize-description-image-urls
                            {--dry-run : Show how many rows would change without saving}';

    protected $description = 'Convert absolute /storage/ image URLs in product and category descriptions to relative paths';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $updated = 0;

        if (Schema::hasTable('products')) {
            $updated += $this->normalizeTable('products', ['description', 'short_description'], $dryRun);
        }

        if (Schema::hasTable('category_store')) {
            $updated += $this->normalizeTable('category_store', ['description_above', 'description_below'], $dryRun);
        }

        if ($dryRun) {
            $this->info("Dry run: {$updated} row(s) would be updated. Run without --dry-run to apply.");
        } else {
            $this->info("Updated {$updated} row(s).");
        }

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $columns
     */
    protected function normalizeTable(string $table, array $columns, bool $dryRun): int
    {
        $count = 0;
        $query = DB::table($table)->select(array_merge(['id'], $columns));

        $query->orderBy('id')->chunkById(100, function ($rows) use ($table, $columns, $dryRun, &$count) {
            foreach ($rows as $row) {
                $changes = [];
                foreach ($columns as $column) {
                    $original = $row->{$column} ?? null;
                    if (! is_string($original) || $original === '') {
                        continue;
                    }
                    $normalized = ProductDescriptionHtmlUrlService::normalizeForStorage($original);
                    if ($normalized !== $original) {
                        $changes[$column] = $normalized;
                    }
                }

                if ($changes === []) {
                    continue;
                }

                $count++;
                if (! $dryRun) {
                    DB::table($table)->where('id', $row->id)->update($changes);
                }
            }
        });

        $this->line("{$table}: {$count} row(s)".($dryRun ? ' (dry run)' : ' updated'));

        return $count;
    }
}
