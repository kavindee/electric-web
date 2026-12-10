<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->boolean('barcode_enabled')->default(true);
        });

        // Shops that don't use barcodes save items without one. The unique
        // index stays: the database allows any number of NULL values in it.
        Schema::table('items', function (Blueprint $table) {
            $table->string('barcode')->nullable()->change();
        });
    }

    public function down(): void
    {
        // items.barcode stays nullable: items saved without one would block the change back.
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn('barcode_enabled');
        });
    }
};
