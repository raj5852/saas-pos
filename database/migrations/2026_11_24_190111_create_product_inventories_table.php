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
        Schema::create('product_inventories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->unique()->constrained()->cascadeOnDelete();

            $table->integer('purchased');
            $table->string('purchased_in_text');

            $table->integer('sold');
            $table->string('sold_in_text');

            $table->integer('damaged');
            $table->string('damaged_in_text');

            $table->integer('returned');
            $table->string('returned_in_text');

            $table->integer('available_stock');
            $table->string('available_stock_in_text');

            $table->decimal('sale_value', 12, 2);
            $table->decimal('purchase_value', 12, 2);

            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_inventories');
    }
};
