<?php

use Illuminate\Database\Migrations\Migration;

class GrantMenuActionPermissions extends Migration
{
    public function up()
    {
        \App\Support\RolePermissionMenu::grantHeldActions();
    }

    public function down()
    {
    }
}
