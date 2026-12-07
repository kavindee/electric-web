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
        Schema::create('account_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignId('settled_to_account_id')->constrained('accounts')->restrictOnDelete();
            $table->decimal('total_amount', 12, 2);
            $table->date('from_date');
            $table->date('to_date');
            $table->foreignId('settled_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('settled_at');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_settlements');
    }
};
