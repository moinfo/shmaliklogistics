<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            // USD cost of one truck-day idle at the border (driver allowance, parking,
            // financing, lost earnings — Toll & Border report section 5.3). Null until
            // management sets the real figure; until then delay cost stays an estimate.
            $table->decimal('border_idle_day_cost', 12, 2)->nullable()->after('company_tin');
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn('border_idle_day_cost');
        });
    }
};
