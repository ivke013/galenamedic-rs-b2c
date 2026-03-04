<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_memo_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credit_memo_id')->constrained('credit_memos')->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('price')->default(0);
            $table->unsignedBigInteger('vat_amount')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->timestamps();

            $table->index('credit_memo_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_memo_items');
    }
};
