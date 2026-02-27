<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('folder_id')->nullable()->constrained('cms_media_folders')->nullOnDelete();
            $table->foreignId('store_id')->nullable()->constrained()->nullOnDelete();
            $table->string('path');
            $table->string('filename');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size')->default(0);
            $table->string('alt')->nullable();
            $table->string('title')->nullable();
            $table->json('tags')->nullable();
            $table->timestamps();

            $table->index(['folder_id', 'mime_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_media');
    }
};
