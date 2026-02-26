<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->unsignedBigInteger('order_id');
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('email');
            $table->string('token_hash', 64);
            $table->dateTime('deliverable_at');
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('expires_at');
            $table->dateTime('used_at')->nullable();
            $table->unsignedTinyInteger('resend_count')->default(0);
            $table->timestamps();

            $table->unique(['order_id', 'product_id']);
            $table->index('store_id');
            $table->index('order_id');
            $table->index('token_hash');
            $table->index(['sent_at', 'deliverable_at']);
            $table->index('expires_at');
            $table->index('used_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_invitations');
    }
};
