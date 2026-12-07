<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_ledger_entry_id')
                ->constrained('supplier_ledger_entries')
                ->restrictOnDelete();
            $table->foreignId('goods_received_note_id')
                ->constrained('goods_received_notes')
                ->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamps();

            $table->index(['supplier_ledger_entry_id']);
            $table->index(['goods_received_note_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_payment_allocations');
    }
};