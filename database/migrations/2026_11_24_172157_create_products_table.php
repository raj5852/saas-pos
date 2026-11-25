<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Unit;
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
        Schema::create('products', function (Blueprint $table) {
            $table->id();

            $table->string('product_name');
            $table->string('product_code')->nullable();
            $table->foreignIdFor(Category::class);
            $table->foreignIdFor(Brand::class)->nullable();
            $table->foreignIdFor(Unit::class);
            $table->foreignId('sub_unit')->nullable();
            $table->decimal('sale_price', 12, 2);
            $table->decimal('purchase_cost', 12, 2);
            $table->decimal('sub_unit_sale_price', 12, 2)->nullable();
            $table->text('product_details')->nullable();
            $table->string('product_image')->nullable();

            $table->string('main_unit_name')->nullable();
            $table->string('sub_unit_name')->nullable();
            $table->string('unit_operator')->nullable();
            $table->unsignedInteger('related_by_value')->nullable();

            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
