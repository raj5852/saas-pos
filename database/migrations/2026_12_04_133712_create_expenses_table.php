<?php

use App\Models\Account;
use App\Models\ExpenseCategory;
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
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('expense_name');
            $table->decimal('expense_amount');
            $table->date('expense_date');
            $table->foreignIdFor(ExpenseCategory::class)->constrained()->cascadeOnUpdate();
            $table->foreignIdFor(Account::class)->constrained()->cascadeOnDelete();
            $table->text('expense_note')->nullable();

            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
