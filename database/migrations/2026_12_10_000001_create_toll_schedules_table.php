<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('toll_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('route_from', 100)->default('Nakonde');
            $table->string('route_to', 100);
            $table->decimal('official_toll', 12, 2);
            $table->string('currency', 10)->default('USD');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['route_from', 'route_to']);
        });

        // Official toll schedule from the Toll & Border management report (13 Nov 2026).
        // Nakonde -> destination, USD per trip. Used as the approved-amount reference
        // so any permit/toll paid above these figures shows as an overcharge.
        $now = now();
        DB::table('toll_schedules')->insert(array_map(fn ($row) => [
            'route_from'    => 'Nakonde',
            'route_to'      => $row[0],
            'official_toll' => $row[1],
            'currency'      => 'USD',
            'is_active'     => true,
            'created_at'    => $now,
            'updated_at'    => $now,
        ], [
            ['Kasumbalesa', 361],
            ['Mokambo', 361],
            ['Sakania', 331],
            ['Lusaka', 331],
            ['Ndola', 304],
            ['Serenje', 201],
            ['Kashiba', 247],
            ['Kapiri', 286],
            ['Kabwe', 286],
            ['Solwezi', 400],
            ['Kitwe', 325],
            ['Chingola', 339],
            ['Mufulira', 321],
            ['Kasama', 186],
            ['Mbala', 121],
            ['Chinsali', 78],
            ['Isoka', 37],
        ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('toll_schedules');
    }
};
