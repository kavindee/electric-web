<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_ledger_entry_id')
                ->constrained('customer_ledger_entries')
                ->restrictOnDelete();
            $table->foreignId('pos_sale_id')
                ->constrained('pos_sales')
                ->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamps();

            $table->index(['customer_ledger_entry_id']);
            $table->index(['pos_sale_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_payment_allocations');
    }
};