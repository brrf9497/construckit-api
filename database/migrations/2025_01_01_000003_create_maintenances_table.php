<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->string('type', 16);
            $table->date('maintenance_date');
            $table->decimal('hour_meter', 12, 2);
            $table->unsignedBigInteger('cost_clp');
            $table->text('description');
            $table->timestamps();
            $table->index(['equipment_id', 'maintenance_date']);
            $table->index(['type', 'equipment_id', 'hour_meter']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                ALTER TABLE maintenances
                ADD CONSTRAINT chk_maintenances_hour_meter CHECK (hour_meter >= 0),
                ADD CONSTRAINT chk_maintenances_type CHECK (type IN ('preventive', 'corrective'))
            SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenances');
    }
};
