<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $permissions = [
            ['finance.view', 'View financial data', 'finance'],
            ['finance.approve', 'Approve financial operations', 'finance'],
            ['finance.reverse', 'Reverse journal entries', 'finance'],
            ['finance.period.manage', 'Open and close financial periods', 'finance'],
            ['finance.payables.manage', 'Manage supplier payables', 'finance'],
            ['finance.commissions.manage', 'Manage platform commissions', 'finance'],
            ['finance.refunds.manage', 'Manage refunds', 'finance'],
            ['finance.reconciliation.manage', 'Manage financial reconciliation', 'finance'],
        ];

        foreach ($permissions as [$name, $display, $module]) {
            DB::table('permissions')->updateOrInsert(
                ['name' => $name],
                [
                    'display_name' => $display,
                    'module' => $module,
                    'description' => $display,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // منح الصلاحيات المالية الحساسة لـ super_admin فقط.
        $roleId = DB::table('roles')->where('name', 'super_admin')->value('id');

        if ($roleId) {
            $permissionIds = DB::table('permissions')
                ->whereIn('name', array_column($permissions, 0))
                ->pluck('id');

            foreach ($permissionIds as $permissionId) {
                DB::table('permission_role')->updateOrInsert([
                    'permission_id' => $permissionId,
                    'role_id' => $roleId,
                ], []);
            }
        }
    }

    public function down(): void
    {
        $names = [
            'finance.view', 'finance.approve', 'finance.reverse',
            'finance.period.manage', 'finance.payables.manage',
            'finance.commissions.manage', 'finance.refunds.manage',
            'finance.reconciliation.manage',
        ];

        $ids = DB::table('permissions')->whereIn('name', $names)->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('name', $names)->delete();
    }
};
