<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_loads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->dateTime('loaded_at');
            $table->decimal('liters', 12, 3);
            $table->unsignedBigInteger('amount_clp');
            $table->decimal('hour_meter', 12, 2);
            $table->timestamps();
            $table->index(['equipment_id', 'loaded_at']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                ALTER TABLE fuel_loads
                ADD CONSTRAINT chk_fuel_loads_liters CHECK (liters > 0),
                ADD CONSTRAINT chk_fuel_loads_hour_meter CHECK (hour_meter >= 0)
            SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_loads');
    }
};
