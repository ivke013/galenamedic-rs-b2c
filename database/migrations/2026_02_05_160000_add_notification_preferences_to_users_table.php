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
            $table->boolean('notify_on_login')->default(true)->after('jmbg');
            $table->boolean('notify_on_failed_login')->default(true)->after('notify_on_login');
            $table->boolean('notify_on_password_change')->default(true)->after('notify_on_failed_login');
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
                ['notify_on_login', 'notify_on_failed_login', 'notify_on_password_change'],
                fn ($c) => Schema::hasColumn('users', $c)
            );
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
