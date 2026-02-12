<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('visibility_name', 20)->nullable()->after('notify_on_password_change');
            $table->boolean('hide_email')->default(false)->after('visibility_name');
            $table->boolean('analytics_cookies_consent')->default(false)->after('hide_email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }
        Schema::table('users', function (Blueprint $table) {
            $cols = array_filter(
                ['visibility_name', 'hide_email', 'analytics_cookies_consent'],
                fn ($c) => Schema::hasColumn('users', $c)
            );
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
