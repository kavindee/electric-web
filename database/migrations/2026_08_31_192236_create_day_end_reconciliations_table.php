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
        Schema::create('day_end_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cashier_id')->constrained('users')->restrictOnDelete();
            $table->date('business_date');
            $table->decimal('opening_float', 12, 2);
            $table->decimal('expected_cash', 12, 2);
            $table->decimal('actual_counted_cash', 12, 2);
            $table->decimal('variance', 12, 2);
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('day_end_reconciliations');
    }
};
