<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddCompletedStatusToReservations extends Migration
{
    public function up()
    {
        DB::statement("ALTER TABLE reservations MODIFY status ENUM('pending', 'approved', 'rejected', 'completed') DEFAULT 'pending'");
    }

    public function down()
    {
        DB::statement("ALTER TABLE reservations MODIFY status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending'");
    }
}
