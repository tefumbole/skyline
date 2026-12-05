<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class RolePermissionMenu
{
    public static function sections()
    {
        return [
            self::section('Dashboard', [
                ['Dashboard', 'dashboard'],
            ]),
            self::section('Sale', [
                ['Sale List', 'sales-index'],
                ['POS', 'sales-pos'],
                ['Add Sale', 'sales-add'],
                ['Import Sale By CSV', 'sales-import'],
                ['Gift Card List', 'gift_card'],
                ['Coupon List', 'coupon'],
                ['Delivery List', 'delivery-list'],
                ['Delivery Sign Pending', 'delivery-pending'],
                ['Signed Delivery', 'delivery-signed'],
            ]),
            self::section('Tables', [
                ['Tables', 'tables'],
            ]),
            self::section('Orders', [
                ['Restaurant', 'kitchen-orders'],
                ['Bar', 'bar-orders'],
                ['Online orders', 'orders-online-index'],
                ['Awaiting', 'orders-awaiting-index'],
                ['Accepted', 'orders-accepted-index'],
                ['Ready for Delivery', 'orders-ready-index'],
                ['On Hold', 'orders-hold-index'],
                ['Delivered', 'orders-delivered-index'],
                ['Waiter', 'waiter-orders'],
                ['Log', 'order-logs'],
            ]),
            self::section('Ready for Delivery', [
                ['Ready for Delivery', 'orders-ready-desk'],
            ]),
            self::section('Call Center', [
                ['Call Center', 'call-center'],
            ]),
            self::section('Quotation', [
                ['Quotation List', 'quotes-index'],
                ['Add Quotation', 'quotes-add'],
            ]),
            self::section('Online Order', [
                ['Order List', 'orders-index'],
                ['Donation List', 'donations-index'],
                ['Service List', 'services-index'],
                ['Online Booking List', 'online-booking-index'],
            ]),
            self::section('Payments', [
                ['Awaiting Payment', 'payments-awaiting'],
                ['Collected', 'payments-collected'],
                ['Payments', 'payments-list'],
                ['Payout', 'payments-payout-tab'],
                ['Request for Payment', 'payments-request'],
            ]),
            self::section('Rental Module', [
                ['Booking Create', 'booking_create'],
                ['Booking List', 'booking-list'],
                ['Booking Request', 'booking-request'],
                ['Booked Products', 'booking-products'],
                ['Booking Reminder', 'booking-reminder'],
                ['Awaiting Signature', 'booking_awaiting_signature'],
                ['Pending Review', 'booking_pending_review'],
                ['Signed Contracts', 'booking_signed_contracts'],
                ['Booking Calendar', 'booking_report'],
                ['Rental Module', 'booking_module'],
            ]),
            self::section('Product', [
                ['Product List', 'products-index'],
                ['Add Product', 'products-add'],
                ['Category', 'category'],
                ['Print Barcode', 'print_barcode'],
                ['Adjustment List', 'adjustment'],
                ['Stock Count', 'stock_count'],
            ]),
            self::section('Announcements', [
                ['Announcements', 'announcements_module'],
                ['Compose', 'announcements.compose'],
                ['All Announcements', 'announcements-all'],
                ['Scheduled', 'announcements-scheduled'],
                ['Reminders', 'announcements-reminders'],
                ['Templates', 'announcements.templates'],
                ['Categories', 'announcements.categories'],
                ['Create SMS', 'create_sms'],
                ['SMS Setting', 'sms_setting'],
                ['Settings', 'announcements.settings'],
            ]),
            self::section('Letters', [
                ['Letter Module', 'letter_module'],
                ['Letter Categories', 'letter_category'],
                ['Letter Listing', 'letter_index'],
                ['Create Letter', 'letter_create'],
                ['Edit', 'letter_edit'],
                ['Delete', 'letter_delete'],
                ['Rejected Letters', 'letter_rejected'],
                ['Awaiting Approve', 'letter_approve_index'],
                ['Approve', 'letter_approve'],
                ['Letter Templates', 'letter_template'],
            ]),
            self::section('COTH Reservations', [
                ['COTH Reservations', 'coth-reservations'],
            ]),
            self::section('Help', [
                ['Help', 'help'],
            ]),
            self::section('Task Manager', [
                ['Task Dashboard', 'tasks-dashboard'],
                ['All Tasks', 'tasks-all'],
                ['Scheduled', 'tasks-scheduled'],
                ['Reminders', 'tasks-reminders'],
                ['Pending Acceptances', 'tasks-pending'],
                ['Create Task', 'tasks.create'],
                ['Task Settings', 'tasks.settings'],
                ['Task Manager', 'tasks_module'],
            ]),
            self::section('TimeSheets (Employee)', [
                ['Create Activity', 'timesheets-activity'],
                ['Fill Time Sheet', 'timesheets-fill'],
                ['Working Week', 'timesheets-week'],
                ['TimeSheets', 'timesheets_module'],
            ]),
            self::section('TimeSheet Admin', [
                ['Reports', 'timesheets-admin-report'],
                ['Overtime Report', 'timesheets-admin-overtime'],
                ['Manage All', 'timesheets-admin-manage'],
                ['Categories', 'timesheets-admin-categories'],
            ]),
            self::section('Purchase', [
                ['Purchase List', 'purchases-index'],
                ['Add Purchase', 'purchases-add'],
                ['Edit Purchase', 'purchases-edit'],
                ['Delete Purchase', 'purchases-delete'],
                ['Import Purchase By CSV', 'purchases-import'],
            ]),
            self::section('Shops', [
                ['Shop List', 'shops-index'],
                ['Add Shop', 'shops-add'],
                ['Edit Shop', 'shops-edit'],
                ['Delete Shop', 'shops-delete'],
            ]),
            self::section('Transfer', [
                ['Transfer List', 'transfers-index'],
                ['Add Transfer', 'transfers-add'],
                ['Import Transfer', 'transfers-import'],
            ]),
            self::section('Return', [
                ['Sale', 'returns-index'],
                ['Purchase', 'purchase-return-index'],
            ]),
            self::section('Permissions', [
                ['Awaiting Approval', 'permissions-awaiting'],
                ['Approved Permissions', 'permissions-approved'],
                ['Denied Permissions', 'permissions-denied'],
                ['Permissions Listings', 'permissions-list'],
            ]),
            self::section('Fixed Assets', [
                ['Assets Dashboard', 'asset-dashboard'],
                ['Assets Region', 'region-index'],
                ['Assets Station', 'station-index'],
                ['Assets Donor', 'donor-index'],
                ['Assets Type', 'asset-type-index'],
                ['Add Assets', 'asset-add'],
                ['Assets List', 'asset-index'],
                ['Repair Activity', 'asset-repair'],
                ['Asset Activity', 'asset-activity'],
                ['Asset Expense', 'asset-expense-index'],
                ['Dispose Assets', 'asset-disppose'],
                ['Transfer Assets', 'asset-transfer'],
                ['Asset Sales', 'asset-sale'],
                ['Assets Report', 'fixed_assets_report'],
                ['Fixed Assets', 'fixed_assets'],
            ]),
            self::section('Events', [
                ['Events Dashboard', 'events-dashboard'],
                ['All Events', 'events-all'],
                ['Event Calendar', 'events-calendar'],
                ['Create Event', 'events.create'],
                ['Event Workforce', 'events.manage_workforce'],
                ['Event Timesheets', 'events-timesheets'],
                ['Labour Payments', 'events-payments'],
                ['Event Reminders', 'events-reminders'],
                ['Contract Templates', 'event_contracts.view'],
                ['Event Settings', 'events.settings'],
                ['Events', 'events_module'],
            ]),
            self::section('HRM', [
                ['Department', 'department'],
                ['Employee', 'employees-index'],
                ['Attendance', 'attendance'],
                ['Payroll', 'payroll'],
                ['Holiday', 'holiday'],
                ['HRM Setting', 'hrm_setting'],
                ['HRM', 'hrm'],
            ]),
            self::section('Job Board', [
                ['Applicants', 'jobs-applicants'],
                ['Job Postings', 'jobs-postings'],
                ['Add Job', 'jobs.create'],
                ['All Applications', 'jobs-applications'],
                ['Awaiting Approval', 'jobs-awaiting'],
                ['Selected', 'jobs-selected'],
                ['Rejected', 'jobs-rejected'],
            ]),
            self::section('Accounting', [
                ['Account', 'account-index'],
                ['Money Transfer', 'money-transfer'],
                ['Balance Sheet', 'balance-sheet'],
                ['Account Statement', 'account-statement'],
            ]),
            self::section('About Us Leaders', [
                ['About Us Leaders', 'leaders'],
            ]),
            self::section('People', [
                ['Customer List', 'customers-index'],
                ['Add Customer', 'customers-add'],
                ['User List', 'users-index'],
                ['Add User', 'users-add'],
                ['Biller List', 'billers-index'],
                ['Supplier List', 'suppliers-index'],
            ]),
            self::section('Gallery', [
                ['Gallery', 'gallery'],
            ]),
            self::section('Menu', [
                ['Menu', 'menu-photos'],
            ]),
            self::section('Reports', [
                ['Summary Report', 'profit-loss'],
                ['Best Seller', 'best-seller'],
                ['Daily Sale', 'daily-sale'],
                ['Monthly Sale', 'monthly-sale'],
                ['Daily Purchase', 'daily-purchase'],
                ['Monthly Purchase', 'monthly-purchase'],
                ['Product Report', 'product-report'],
                ['Payment Report', 'payment-report'],
                ['Purchase Report', 'purchase-report'],
                ['Sale Report', 'sale-report'],
                ['Warehouse Report', 'warehouse-report'],
                ['Warehouse Stock Chart', 'warehouse-stock-report'],
                ['Product Quantity Alert', 'product-qty-alert'],
                ['User Report', 'user-report'],
                ['Customer Report', 'customer-report'],
                ['Supplier Report', 'supplier-report'],
                ['Due Report', 'due-report'],
            ]),
            self::section('Contracts', [
                ['Dashboard', 'contracts-dashboard'],
                ['Contract List', 'contracts-list'],
                ['Awaiting Client Signature', 'contracts-client-sign'],
                ['Awaiting Admin Signature', 'contracts-admin-sign'],
                ['Signed', 'contracts-signed'],
                ['Create Contract', 'contracts.create'],
                ['Templates', 'contracts.templates'],
                ['Clause Library', 'contracts.clauses'],
                ['Reports', 'contracts.report'],
                ['Settings', 'contracts.settings'],
                ['Contracts', 'contracts_module'],
            ]),
            self::section('Site Content', [
                ['Site Content', 'site-content'],
            ]),
            self::section('MAI Voice', [
                ['MAI Voice', 'mai-voice'],
            ]),
            self::section('WhatsApp Hub', [
                ['Command Center', 'whatsapp-command'],
                ['Conversations', 'whatsapp-conversations'],
                ['Leads', 'whatsapp-leads'],
                ['Groups', 'whatsapp-groups'],
                ['Rentals', 'whatsapp-rentals'],
                ['Attendance', 'whatsapp-attendance'],
                ['Calls', 'whatsapp-calls'],
                ['AI Assistant', 'whatsapp-assistant'],
                ['AI brief', 'whatsapp-brief'],
                ['People I know', 'whatsapp-people'],
                ['Settings', 'whatsapp-settings'],
                ['WhatsApp Hub', 'whatsapp_module'],
            ]),
            self::section('Digital Invitations', [
                ['Categories', 'online_invitation_category'],
                ['Templates', 'online_invitation_template'],
                ['Events', 'online_invitation_event'],
                ['All Invitations', 'invitations-all'],
                ['Awaiting Sending', 'invitations-awaiting'],
                ['Sent', 'invitations-sent'],
                ['Used', 'invitations-used'],
                ['Failed', 'invitations-failed'],
                ['Attending', 'invitations-attending'],
                ['Request Links', 'invitations-request-links'],
                ['Reminders', 'invitations-reminders'],
                ['Queued Messages', 'invitations-queued'],
                ['Create Invitation', 'invitations-create'],
            ]),
            self::section('Guest Reviews', [
                ['Guest Reviews', 'guest-reviews'],
            ]),
            self::section('Settings', [
                ['Send Notification', 'send_notification'],
                ['Warehouse', 'warehouse'],
                ['Customer Group', 'customer_group'],
                ['Brand', 'brand'],
                ['Unit', 'unit'],
                ['Currency', 'currency'],
                ['Tax', 'tax'],
                ['General Setting', 'general_setting'],
                ['Activity Logs', 'activity-logs'],
                ['.env Settings', 'env-setting'],
                ['Mail Setting', 'mail_setting'],
                ['POS Setting', 'pos_setting'],
                ['Reward Point Setting', 'reward_point_setting'],
                ['Backup Database', 'backup_database'],
                ['Empty Database', 'empty_database'],
            ]),
            self::section('Expenses', [
                ['Expenses', 'expenses-index'],
                ['Create expense', 'expenses-add'],
                ['Edit expense', 'expenses-edit'],
                ['Categories & budgets', 'expense_categories'],
            ]),
        ];
    }

    public static function names()
    {
        $names = [];
        foreach (self::sections() as $section) {
            foreach ($section['items'] as $item) {
                $names[$item['name']] = true;
            }
        }

        return array_keys($names);
    }

    public static function apply(Role $role, Request $request)
    {
        self::ensureGuard($role);
        $sections = self::sections();
        $heads = array_map('strval', (array) $request->input('section_all', []));
        $wanted = [];
        foreach ($sections as $index => $section) {
            $wholeMenu = in_array((string) $index, $heads, true);
            foreach ($section['items'] as $item) {
                if ($wholeMenu || $request->has($item['name'])) {
                    $wanted[$item['name']] = true;
                }
            }
        }
        $wanted = self::expand($wanted);
        self::write($role, $wanted);
        self::linkUsers($role);
        self::forget();
    }

    /**
     * Opening a list also allows add, edit, delete, and the import that adds rows.
     * The list permission is the gate. A narrower item, such as POS, does not open the rest.
     */
    public static function actionGrants()
    {
        return [
            'purchases-index' => ['purchases-add', 'purchases-edit', 'purchases-delete', 'purchases-import'],
            'sales-index' => ['sales-add', 'sales-edit', 'sales-delete', 'sales-import'],
            'products-index' => ['products-add', 'products-edit', 'products-delete'],
            'expenses-index' => ['expenses-add', 'expenses-edit', 'expenses-delete'],
            'quotes-index' => ['quotes-add', 'quotes-edit', 'quotes-delete'],
            'transfers-index' => ['transfers-add', 'transfers-edit', 'transfers-delete', 'transfers-import'],
            'returns-index' => ['returns-add', 'returns-edit', 'returns-delete'],
            'purchase-return-index' => ['purchase-return-add', 'purchase-return-edit', 'purchase-return-delete'],
            'orders-index' => ['orders-add', 'orders-edit', 'orders-delete'],
            'shops-index' => ['shops-add', 'shops-edit', 'shops-delete'],
            'donations-index' => ['donations-add', 'donations-edit', 'donations-delete'],
            'services-index' => ['services-add', 'services-edit', 'services-delete'],
            'payments-index' => ['payments-add', 'payments-edit', 'payments-delete'],
            'employees-index' => ['employees-add', 'employees-edit', 'employees-delete'],
            'users-index' => ['users-add', 'users-edit', 'users-delete'],
            'customers-index' => ['customers-add', 'customers-edit', 'customers-delete'],
            'billers-index' => ['billers-add', 'billers-edit', 'billers-delete'],
            'suppliers-index' => ['suppliers-add', 'suppliers-edit', 'suppliers-delete'],
            'asset-index' => ['asset-add', 'asset-edit', 'asset-delete'],
            'donor-index' => ['donor-add', 'donor-edit', 'donor-delete'],
            'station-index' => ['station-add', 'station-edit', 'station-delete'],
            'region-index' => ['region-add', 'region-edit', 'region-delete'],
            'asset-type-index' => ['asset-type-add', 'asset-type-edit', 'asset-type-delete'],
            'activity-index' => ['activity-add', 'activity-edit', 'activity-delete'],
            'asset-expense-index' => ['asset-expense-add', 'asset-expense-edit', 'asset-expense-delete'],
            'announcement_index' => ['announcement_add', 'announcement_edit', 'announcement_delete'],
            'booking_index' => ['booking_create', 'booking_edit', 'booking_delete'],
            'letter_index' => ['letter_create', 'letter_edit', 'letter_delete'],
        ];
    }

    public static function expand(array $wanted)
    {
        foreach (self::actionGrants() as $gate => $actions) {
            if (empty($wanted[$gate])) {
                continue;
            }
            foreach ($actions as $name) {
                $wanted[$name] = true;
            }
        }

        return $wanted;
    }

    /**
     * Roles that already have a list receive the matching add, edit, and delete actions.
     */
    public static function grantHeldActions()
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('roles')
            || ! \Illuminate\Support\Facades\Schema::hasTable('permissions')
            || ! \Illuminate\Support\Facades\Schema::hasTable('role_has_permissions')) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $roles = DB::table('roles')->pluck('id');
        foreach ($roles as $roleId) {
            $held = DB::table('role_has_permissions')
                ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                ->where('role_has_permissions.role_id', $roleId)
                ->pluck('permissions.name')
                ->all();
            $wanted = [];
            foreach ($held as $name) {
                $wanted[$name] = true;
            }
            $expanded = self::expand($wanted);
            foreach ($expanded as $name => $on) {
                if (isset($wanted[$name])) {
                    continue;
                }
                $permissionId = DB::table('permissions')->where('name', $name)->where('guard_name', 'web')->value('id');
                if (! $permissionId) {
                    $permissionId = DB::table('permissions')->insertGetId([
                        'name' => $name,
                        'guard_name' => 'web',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
                $exists = DB::table('role_has_permissions')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permissionId)
                    ->exists();
                if ($exists) {
                    continue;
                }
                DB::table('role_has_permissions')->insert([
                    'permission_id' => $permissionId,
                    'role_id' => $roleId,
                ]);
            }
        }
        self::forget();
    }

    /**
     * A new role must use the web guard or the menu ticks never attach.
     */
    public static function ensureGuard(Role $role)
    {
        if ((string) $role->guard_name === 'web') {
            return;
        }
        $role->guard_name = 'web';
        $role->save();
    }

    /**
     * Write the ticked menus straight into role_has_permissions.
     * A failed permission lookup must not report success and leave the role empty.
     */
    protected static function write(Role $role, array $wanted)
    {
        $now = date('Y-m-d H:i:s');
        $catalog = self::names();
        foreach (array_keys($wanted) as $name) {
            $catalog[] = $name;
        }
        $catalog = array_values(array_unique($catalog));
        $ids = [];
        foreach ($catalog as $name) {
            $id = DB::table('permissions')->where('name', $name)->where('guard_name', 'web')->value('id');
            if (! $id) {
                $id = DB::table('permissions')->insertGetId([
                    'name' => $name,
                    'guard_name' => 'web',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $ids[$name] = (int) $id;
        }
        DB::table('role_has_permissions')
            ->where('role_id', $role->id)
            ->whereIn('permission_id', array_values($ids))
            ->delete();
        $rows = [];
        foreach ($wanted as $name => $on) {
            if (empty($ids[$name])) {
                continue;
            }
            $rows[] = [
                'permission_id' => $ids[$name],
                'role_id' => $role->id,
            ];
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('role_has_permissions')->insert($chunk);
        }
    }

    protected static function forget()
    {
        try {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (\Throwable $e) {
        }
    }

    /**
     * Every person on this role receives the role's permissions.
     */
    public static function linkUsers(Role $role)
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('users') || ! \Illuminate\Support\Facades\Schema::hasTable('model_has_roles')) {
            return;
        }
        $ids = \Illuminate\Support\Facades\DB::table('users')->where('role_id', $role->id)->pluck('id');
        foreach ($ids as $id) {
            $linked = \Illuminate\Support\Facades\DB::table('model_has_roles')
                ->where('role_id', $role->id)
                ->where('model_id', $id)
                ->where('model_type', \App\User::class)
                ->exists();
            if ($linked) {
                continue;
            }
            \Illuminate\Support\Facades\DB::table('model_has_roles')->insert([
                'role_id' => $role->id,
                'model_type' => \App\User::class,
                'model_id' => $id,
            ]);
        }
    }

    protected static function section($title, array $pairs)
    {
        $items = [];
        foreach ($pairs as $pair) {
            $items[] = ['label' => $pair[0], 'name' => $pair[1]];
        }

        return ['title' => $title, 'items' => $items];
    }
}
