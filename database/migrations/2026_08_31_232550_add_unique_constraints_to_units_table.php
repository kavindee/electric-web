<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->unique('short_code', 'units_short_code_unique');
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropUnique('units_short_code_unique');
            // units_name_unique was created outside this migration's
            // tracked run (during the earlier failed attempt), so
            // rolling this back won't drop it. Drop manually if ever needed:
            // $table->dropUnique('units_name_unique');
        });
    }
};