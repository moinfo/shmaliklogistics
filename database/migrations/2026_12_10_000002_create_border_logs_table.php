<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('border_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->nullable()->constrained('trips')->nullOnDelete();
            $table->foreignId('permit_id')->nullable()->constrained('permits')->nullOnDelete();
            $table->foreignId('toll_schedule_id')->nullable()->constrained('toll_schedules')->nullOnDelete();
            $table->string('vehicle_plate', 20);
            $table->string('border_name', 100)->default('Tunduma / Nakonde');
            $table->string('officer_name', 100)->nullable();
            $table->dateTime('arrived_at');
            $table->dateTime('permit_received_at')->nullable();
            $table->decimal('official_amount', 12, 2)->default(0);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->decimal('overcharge_amount', 12, 2)->default(0);
            $table->string('currency', 10)->default('USD');
            $table->boolean('returned_to_border')->default(false);
            $table->text('return_reason')->nullable();
            $table->decimal('delay_days', 6, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['vehicle_plate', 'arrived_at']);
            $table->index('arrived_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('border_logs');
    }
};
