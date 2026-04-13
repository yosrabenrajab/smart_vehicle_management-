<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddReservationIdToGpsLocations extends Migration
{
    public function up()
    {
        DB::statement('ALTER TABLE gps_locations ADD reservation_id BIGINT UNSIGNED NULL AFTER vehicle_id');
        DB::statement('ALTER TABLE gps_locations ADD timestamp DATETIME NULL AFTER longitude');
        DB::statement('ALTER TABLE gps_locations ADD CONSTRAINT fk_gps_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE gps_locations MODIFY vehicle_id BIGINT UNSIGNED NULL');
    }

    public function down()
    {
        DB::statement('ALTER TABLE gps_locations DROP FOREIGN KEY fk_gps_reservation');
        DB::statement('ALTER TABLE gps_locations DROP COLUMN reservation_id');
        DB::statement('ALTER TABLE gps_locations DROP COLUMN timestamp');
    }
}
