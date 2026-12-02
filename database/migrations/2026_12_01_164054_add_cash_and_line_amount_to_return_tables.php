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
        Schema::table('return_lists', function (Blueprint $table) {
            $table->decimal('cash_refunded', 12, 2)->default(0)->after('total');
            $table->decimal('wallet_amount', 12, 2)->default(0)->after('cash_refunded');
        });

        Schema::table('return_list_products', function (Blueprint $table) {
            $table->foreignId('order_detail_id')->after('return_list_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2)->after('total_in_text');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('return_list_products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_detail_id');
            $table->dropColumn('amount');
        });

        Schema::table('return_lists', function (Blueprint $table) {
            $table->dropColumn(['cash_refunded', 'wallet_amount']);
        });
    }
};
