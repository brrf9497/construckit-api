<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->string('internal_code', 50)->unique();
            $table->string('type', 80);
            $table->string('license_plate', 20)->nullable();
            $table->string('brand', 100);
            $table->string('model', 100);
            $table->decimal('current_hour_meter', 12, 2);
            $table->string('status', 24);
            $table->timestamps();
            $table->softDeletes();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                ALTER TABLE equipment
                ADD CONSTRAINT chk_equipment_current_hour_meter CHECK (current_hour_meter >= 0),
                ADD CONSTRAINT chk_equipment_status CHECK (status IN ('operational', 'in_maintenance', 'out_of_service'))
            SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};
