<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class MakeVehicleIdNullable extends Migration
{
    public function up()
    {
        // Make vehicle_id nullable using raw SQL
        DB::statement('ALTER TABLE reservations MODIFY vehicle_id BIGINT UNSIGNED NULL');

        // Drop foreign key constraint temporarily and recreate it
        DB::statement('ALTER TABLE reservations DROP FOREIGN KEY reservations_vehicle_id_foreign');
        DB::statement('ALTER TABLE reservations ADD CONSTRAINT reservations_vehicle_id_foreign FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE');
    }

    public function down()
    {
        DB::statement('ALTER TABLE reservations MODIFY vehicle_id BIGINT UNSIGNED NOT NULL');
    }
}
