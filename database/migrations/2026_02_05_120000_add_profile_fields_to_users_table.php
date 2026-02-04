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
            $table->string('address')->nullable()->after('email_verified_at');
            $table->string('city')->nullable()->after('address');
            $table->string('zip_code')->nullable()->after('city');
            $table->string('contact_1')->nullable()->after('zip_code');
            $table->string('contact_2')->nullable()->after('contact_1');
            $table->string('website')->nullable()->after('contact_2');
            $table->string('jmbg', 13)->nullable()->after('website');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'address',
                'city',
                'zip_code',
                'contact_1',
                'contact_2',
                'website',
                'jmbg',
            ]);
        });
    }
};
