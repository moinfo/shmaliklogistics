<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compliance_items', function (Blueprint $table) {
            // What has to be paid next; shown on the payment request.
            $table->decimal('amount_due', 15, 2)->nullable()->after('expiry_date');
            $table->string('amount_currency', 10)->nullable()->after('amount_due');
        });
    }

    public function down(): void
    {
        Schema::table('compliance_items', function (Blueprint $table) {
            $table->dropColumn(['amount_due', 'amount_currency']);
        });
    }
};
