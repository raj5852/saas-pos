<?php

use App\Models\Customer;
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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Customer::class)->constrained()->cascadeOnDelete();
            $table->integer('invoice_no');
            $table->date('date');
            $table->decimal('discount', 12, 2)->nullable();
            $table->boolean('is_flat_discount')->nullable();
            $table->decimal('discount_amount', 12, 2)->nullable();
            $table->decimal('receivable', 12, 2);
            $table->decimal('paid', 12, 2);
            $table->decimal('product_returned', 12, 2)->default(0);
            $table->decimal('due', 12, 2);
            $table->decimal('purchase_cost', 12, 2);
            $table->decimal('profit', 12, 2);
            $table->boolean('is_paid');
            $table->string('uuid');

            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
