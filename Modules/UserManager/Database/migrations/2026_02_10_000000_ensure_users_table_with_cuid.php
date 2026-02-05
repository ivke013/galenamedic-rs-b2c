<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('first_name')->nullable();
                $table->string('last_name')->nullable();
                $table->string('email')->unique();
                $table->string('backup_email', 255)->nullable();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->timestamp('activity_log_read_at')->nullable();
                $table->string('address')->nullable();
                $table->string('city')->nullable();
                $table->string('zip_code')->nullable();
                $table->string('country')->nullable();
                $table->string('contact_1')->nullable();
                $table->string('contact_2')->nullable();
                $table->string('website')->nullable();
                $table->string('jmbg', 13)->nullable();
                $table->string('avatar')->nullable();
                $table->boolean('notify_on_login')->default(true);
                $table->boolean('notify_on_failed_login')->default(true);
                $table->boolean('notify_on_password_change')->default(true);
                $table->string('visibility_name', 20)->nullable();
                $table->boolean('hide_email')->default(false);
                $table->boolean('analytics_cookies_consent')->default(false);
                $table->timestamp('two_factor_confirmed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
