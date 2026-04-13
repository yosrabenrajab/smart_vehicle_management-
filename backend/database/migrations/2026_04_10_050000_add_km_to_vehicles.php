<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddKmToVehicles extends Migration
{
    public function up()
    {
        DB::statement('ALTER TABLE vehicles ADD km INT DEFAULT 0 AFTER annee');
        DB::statement('ALTER TABLE vehicles ADD last_maintenance_km INT DEFAULT 0 AFTER km');
        DB::statement('ALTER TABLE vehicles ADD next_maintenance_km INT DEFAULT 10000 AFTER last_maintenance_km');
    }

    public function down()
    {
        DB::statement('ALTER TABLE vehicles DROP COLUMN km');
        DB::statement('ALTER TABLE vehicles DROP COLUMN last_maintenance_km');
        DB::statement('ALTER TABLE vehicles DROP COLUMN next_maintenance_km');
    }
}
