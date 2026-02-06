<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedTinyInteger('status')->default(1)->after('email_verified_at');
            });
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('status_new')->default(1)->after('status');
        });

        DB::table('users')->update([
            'status_new' => DB::raw("CASE 
                WHEN status = 'active' OR status IS NULL THEN 1 
                WHEN status = 'disabled' THEN 2 
                WHEN status = 'banned' THEN 3 
                ELSE 1 
            END"),
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('status_new', 'status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('status_old', 20)->default('active')->after('status');
        });

        DB::table('users')->update([
            'status_old' => DB::raw("CASE 
                WHEN status = 1 THEN 'active' 
                WHEN status = 2 THEN 'disabled' 
                WHEN status = 3 THEN 'banned' 
                ELSE 'active' 
            END"),
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('status_old', 'status');
        });
    }
};
