<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ignored_duplicate_groups', function (Blueprint $table) {
            $table->id();
            $table->string('normalized_name_hash', 64)->index();
            $table->string('normalized_name', 500)->nullable();
            $table->unsignedBigInteger('ignored_by')->nullable();
            $table->timestamps();

            $table->unique('normalized_name_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ignored_duplicate_groups');
    }
};
