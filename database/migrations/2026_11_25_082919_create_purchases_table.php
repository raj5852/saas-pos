<?php

use App\Models\Supplier;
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
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignIdFor(Supplier::class)->constrained()->cascadeOnDelete();
            $table->integer('bill_no');
            $table->decimal('payable', 12, 2);
            $table->decimal('paid', 12, 2);
            $table->decimal('due', 12, 2);
            $table->boolean('is_opening')->default(false);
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
        Schema::dropIfExists('purchases');
    }
};
