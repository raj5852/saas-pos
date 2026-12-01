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
        if (Schema::hasColumn('order_details', 'purchase_detail_allocations')) {
            return;
        }

        Schema::table('order_details', function (Blueprint $table) {
            $table->json('purchase_detail_allocations')->nullable()->after('net_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('order_details', 'purchase_detail_allocations')) {
            return;
        }

        Schema::table('order_details', function (Blueprint $table) {
            $table->dropColumn('purchase_detail_allocations');
        });
    }
};
