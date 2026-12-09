<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AccountantProductPrices extends Migration
{
    public function up()
    {
        if (Schema::hasTable('suppliers')) {
            $exists = DB::table('suppliers')->whereRaw('LOWER(name) = ?', array('general supplier'))->exists();
            if (! $exists) {
                $row = array(
                    'name' => 'General Supplier',
                    'company_name' => 'General Supplier',
                    'email' => 'supplier@skylinehotel.org',
                    'phone_number' => '237694677541',
                    'address' => 'Skyline Hotel',
                    'city' => 'Bamenda',
                    'country' => 'Cameroon',
                    'is_active' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                );
                if (Schema::hasColumn('suppliers', 'cloud_tenant_id')) {
                    $row['cloud_tenant_id'] = 1;
                }
                DB::table('suppliers')->insert($row);
            }
        }

        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('role_has_permissions')) {
            return;
        }
        $role = Role::where('name', 'Accountant')->where('guard_name', 'web')->first();
        if (! $role) {
            return;
        }
        $permission = Permission::firstOrCreate(array('name' => 'products-index', 'guard_name' => 'web'));
        $linked = DB::table('role_has_permissions')
            ->where('role_id', $role->id)
            ->where('permission_id', $permission->id)
            ->exists();
        if (! $linked) {
            DB::table('role_has_permissions')->insert(array(
                'permission_id' => $permission->id,
                'role_id' => $role->id,
            ));
        }
        try {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (\Throwable $e) {
        }
    }

    public function down()
    {
    }
}
