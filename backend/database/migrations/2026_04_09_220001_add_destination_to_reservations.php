<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddDestinationToReservations extends Migration
{
    public function up()
    {
        // Add destination column using raw SQL
        DB::statement('ALTER TABLE reservations ADD destination VARCHAR(255) NULL AFTER mission');

        // Modify km_debut to have default value using raw SQL
        DB::statement('ALTER TABLE reservations MODIFY km_debut INT NULL');

        // Modify date_fin to be nullable
        DB::statement('ALTER TABLE reservations MODIFY date_fin DATETIME NULL');
    }

    public function down()
    {
        DB::statement('ALTER TABLE reservations DROP COLUMN destination');
        DB::statement('ALTER TABLE reservations MODIFY km_debut INT NOT NULL');
        DB::statement('ALTER TABLE reservations MODIFY date_fin DATETIME NOT NULL');
    }
}
