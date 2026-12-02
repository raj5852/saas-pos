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
        Schema::table('return_list_products', function (Blueprint $table) {
            $table->json('purchase_detail_allocations')->nullable()->after('amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('return_list_products', function (Blueprint $table) {
            $table->dropColumn('purchase_detail_allocations');
        });
    }
};
