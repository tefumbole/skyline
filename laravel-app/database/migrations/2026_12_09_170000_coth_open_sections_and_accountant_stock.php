<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CothOpenSectionsAndAccountantStock extends Migration
{
    public function up()
    {
        if (Schema::hasTable('coth_sections')) {
            DB::table('coth_sections')->whereIn('code', array('outer', 'pool'))->update(array('is_active' => 0));
            if (Schema::hasTable('coth_tables')) {
                $sectionIds = DB::table('coth_sections')->whereIn('code', array('outer', 'pool'))->pluck('id');
                if (count($sectionIds)) {
                    DB::table('coth_tables')->whereIn('coth_section_id', $sectionIds)->update(array('is_active' => 0));
                }
            }
        }

        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('role_has_permissions')) {
            return;
        }
        $role = Role::where('name', 'Accountant')->where('guard_name', 'web')->first();
        if (! $role) {
            return;
        }
        $names = array(
            'purchases-add',
            'purchases-edit',
            'purchases-delete',
            'products-index',
            'products-edit',
        );
        foreach ($names as $name) {
            $permission = Permission::firstOrCreate(array('name' => $name, 'guard_name' => 'web'));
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
