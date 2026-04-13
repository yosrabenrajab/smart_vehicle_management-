<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddGpsFieldsToReservations extends Migration
{
    public function up()
    {
        DB::statement('ALTER TABLE reservations ADD start_lat DECIMAL(10, 8) NULL AFTER destination');
        DB::statement('ALTER TABLE reservations ADD start_lng DECIMAL(11, 8) NULL AFTER start_lat');
        DB::statement('ALTER TABLE reservations ADD end_lat DECIMAL(10, 8) NULL AFTER start_lng');
        DB::statement('ALTER TABLE reservations ADD end_lng DECIMAL(11, 8) NULL AFTER end_lat');
        DB::statement('ALTER TABLE reservations ADD estimated_distance DECIMAL(10, 2) NULL AFTER end_lng');
        DB::statement('ALTER TABLE reservations ADD estimated_duration INT NULL AFTER estimated_distance');
    }

    public function down()
    {
        DB::statement('ALTER TABLE reservations DROP COLUMN start_lat');
        DB::statement('ALTER TABLE reservations DROP COLUMN start_lng');
        DB::statement('ALTER TABLE reservations DROP COLUMN end_lat');
        DB::statement('ALTER TABLE reservations DROP COLUMN end_lng');
        DB::statement('ALTER TABLE reservations DROP COLUMN estimated_distance');
        DB::statement('ALTER TABLE reservations DROP COLUMN estimated_duration');
    }
}
