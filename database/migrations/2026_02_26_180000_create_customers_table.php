<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email');
            $table->string('phone')->nullable();
            $table->json('first_name')->nullable();
            $table->json('last_name')->nullable();
            $table->string('company')->nullable();
            $table->string('tax_id')->nullable();
            $table->json('billing_address')->nullable();
            $table->json('shipping_address')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 50)->default('active');
            $table->timestamps();

            $table->index(['store_id', 'email']);
            $table->unique('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
