<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $updates = [
            'admin-default' => 'admin/admin-default',
            'admin-skeleton' => 'admin/admin-skeleton',
            'admin-asd' => 'admin/admin-asd',
            'storefront-clasic' => 'storefront/storefront-clasic',
            'storefront-skeleton' => 'storefront/storefront-skeleton',
            'test-1' => 'storefront/test-1',
            'test-2' => 'storefront/test-2',
        ];

        foreach ($updates as $name => $newPath) {
            DB::table('themes')
                ->where('name', $name)
                ->update(['path' => $newPath]);
        }

        // Any other admin themes (path = name, not yet updated)
        $adminThemes = DB::table('themes')->where('type', 'admin')->whereColumn('path', 'name')->pluck('name');
        foreach ($adminThemes as $name) {
            if (!isset($updates[$name])) {
                DB::table('themes')->where('name', $name)->update(['path' => 'admin/' . $name]);
            }
        }

        // Any other storefront themes
        $storefrontThemes = DB::table('themes')->where('type', 'storefront')->whereColumn('path', 'name')->pluck('name');
        foreach ($storefrontThemes as $name) {
            if (!isset($updates[$name])) {
                DB::table('themes')->where('name', $name)->update(['path' => 'storefront/' . $name]);
            }
        }
    }

    public function down(): void
    {
        $reverts = [
            'admin/admin-default' => 'admin-default',
            'admin/admin-skeleton' => 'admin-skeleton',
            'admin/admin-asd' => 'admin-asd',
            'storefront/storefront-clasic' => 'storefront-clasic',
            'storefront/storefront-skeleton' => 'storefront-skeleton',
            'storefront/test-1' => 'test-1',
            'storefront/test-2' => 'test-2',
        ];

        foreach ($reverts as $oldPath => $name) {
            DB::table('themes')
                ->where('name', $name)
                ->update(['path' => $name]);
        }
    }
};
