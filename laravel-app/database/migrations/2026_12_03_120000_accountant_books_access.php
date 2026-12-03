<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AccountantBooksAccess extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('role_has_permissions')) {
            return;
        }

        $role = Role::where('name', 'Accountant')->where('guard_name', 'web')->first();
        if (! $role) {
            $role = Role::create(['name' => 'Accountant', 'guard_name' => 'web']);
        }
        $now = date('Y-m-d H:i:s');
        $roleRow = ['is_active' => 1, 'updated_at' => $now];
        if (Schema::hasColumn('roles', 'description')) {
            $roleRow['description'] = 'Books for the hotel: payroll, assets, expenses, sales list, purchases, reports, accounting, and timesheets. Cannot send a payout.';
        }
        DB::table('roles')->where('id', $role->id)->update($roleRow);

        $names = [
            'dashboard',
            'hrm', 'department', 'employees-index', 'attendance', 'payroll', 'holiday',
            'fixed_assets', 'fixed_assets_report', 'asset-dashboard', 'region-index', 'station-index',
            'donor-index', 'asset-type-index', 'asset-add', 'asset-index', 'asset-repair', 'asset-activity',
            'activity-index', 'asset-expense-index', 'asset-disppose', 'asset-transfer', 'asset-sale',
            'expenses-index', 'expenses-add', 'expenses-edit', 'expense_categories',
            'sales-index', 'purchases-index', 'returns-index', 'purchase-return-index',
            'customers-index', 'suppliers-index',
            'account-index', 'money-transfer', 'balance-sheet', 'account-statement',
            'profit-loss', 'best-seller', 'daily-sale', 'monthly-sale', 'average-report',
            'daily-purchase', 'monthly-purchase', 'product-report', 'payment-report',
            'purchase-report', 'sale-report', 'warehouse-report', 'warehouse-stock-report',
            'product-qty-alert', 'user-report', 'customer-report', 'supplier-report', 'due-report',
            'timesheets_module', 'timesheets.employee', 'timesheets.view', 'timesheets.admin', 'timesheets.manage',
            'timesheets-activity', 'timesheets-fill', 'timesheets-week',
            'timesheets-admin-report', 'timesheets-admin-overtime', 'timesheets-admin-manage', 'timesheets-admin-categories',
        ];

        foreach ($names as $name) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            $exists = DB::table('role_has_permissions')
                ->where('role_id', $role->id)
                ->where('permission_id', $permission->id)
                ->exists();
            if (! $exists) {
                DB::table('role_has_permissions')->insert([
                    'permission_id' => $permission->id,
                    'role_id' => $role->id,
                ]);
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
