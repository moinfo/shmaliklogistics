<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('category', 20);
            $table->string('authority', 100)->nullable();
            $table->string('reference_number', 100)->nullable();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            // Vehicle document this item renews: a date column name, or "extra:{type id}".
            $table->string('vehicle_document', 40)->nullable();
            $table->string('asset_name', 150)->nullable();
            $table->date('expiry_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('expiry_date');
        });

        Schema::create('compliance_renewals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compliance_item_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 15, 2)->nullable();
            $table->string('currency', 10)->default('TZS');
            $table->date('paid_date')->nullable();
            $table->string('receipt_number', 100)->nullable();
            $table->date('issue_date')->nullable();
            $table->date('expiry_date');
            $table->string('receipt_path', 500)->nullable();
            $table->string('receipt_name', 255)->nullable();
            $table->string('certificate_path', 500)->nullable();
            $table->string('certificate_name', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_renewals');
        Schema::dropIfExists('compliance_items');
    }
};
