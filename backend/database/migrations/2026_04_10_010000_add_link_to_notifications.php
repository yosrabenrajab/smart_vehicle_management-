<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddLinkToNotifications extends Migration
{
    public function up()
    {
        DB::statement('ALTER TABLE notifications ADD link VARCHAR(255) NULL AFTER message');
    }

    public function down()
    {
        DB::statement('ALTER TABLE notifications DROP COLUMN link');
    }
}
