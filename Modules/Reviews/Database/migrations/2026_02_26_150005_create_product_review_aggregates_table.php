<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_review_aggregates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('reviews_count')->default(0);
            $table->decimal('avg_rating', 5, 2)->default(0);
            $table->unsignedInteger('rating_1_count')->default(0);
            $table->unsignedInteger('rating_2_count')->default(0);
            $table->unsignedInteger('rating_3_count')->default(0);
            $table->unsignedInteger('rating_4_count')->default(0);
            $table->unsignedInteger('rating_5_count')->default(0);
            $table->timestamp('last_calculated_at')->nullable();
            $table->timestamps();

            $table->unique(['store_id', 'product_id']);
            $table->index('store_id');
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_review_aggregates');
    }
};
