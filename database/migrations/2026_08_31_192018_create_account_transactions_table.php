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
        Schema::create('account_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->string('direction');
            $table->decimal('amount', 12, 2);
            $table->boolean('is_settled');
            $table->foreignId('settlement_id')->nullable()->constrained('account_settlements')->restrictOnDelete();
            $table->nullableMorphs('transactionable', 'acct_trans_transactionable_index');
            $table->string('description')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_transactions');
    }
};
