<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class IdentitySeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'member' => 'عضو',
            'supplier' => 'مورد',
            'operator' => 'موظف تشغيل',
            'accountant' => 'محاسب',
            'auditor' => 'مدقق',
            'compliance_officer' => 'مسؤول امتثال',
            'support' => 'خدمة العملاء',
            'manager' => 'مدير',
            'super_admin' => 'مدير النظام الأعلى',
        ];

        foreach ($roles as $name => $displayName) {
            Role::firstOrCreate(
                ['name' => $name],
                [
                    'display_name' => $displayName,
                    'is_system' => true,
                ]
            );
        }

        $permissions = [
            ['users.view', 'عرض المستخدمين', 'identity'],
            ['users.create', 'إنشاء المستخدمين', 'identity'],
            ['users.update', 'تعديل المستخدمين', 'identity'],
            ['users.suspend', 'تعليق الحسابات', 'identity'],

            ['roles.view', 'عرض الأدوار', 'identity'],
            ['roles.manage', 'إدارة الأدوار', 'identity'],
            ['permissions.manage', 'إدارة الصلاحيات', 'identity'],

            ['audit.view', 'عرض سجل التدقيق', 'security'],

            ['orders.view', 'عرض الطلبات', 'orders'],
            ['orders.manage', 'إدارة الطلبات', 'orders'],

            ['payments.view', 'عرض المدفوعات', 'payments'],
            ['payments.manage', 'إدارة المدفوعات', 'payments'],

            ['accounting.view', 'عرض الحسابات', 'accounting'],
            ['accounting.manage', 'إدارة الحسابات', 'accounting'],

            ['compliance.view', 'عرض الامتثال', 'compliance'],
            ['compliance.manage', 'إدارة الامتثال', 'compliance'],
        ];

        foreach ($permissions as [$name, $displayName, $module]) {
            Permission::firstOrCreate(
                ['name' => $name],
                [
                    'display_name' => $displayName,
                    'module' => $module,
                ]
            );
        }

        // Default member permissions only.
        $member = Role::where('name', 'member')->firstOrFail();

        $memberPermissions = Permission::whereIn('name', [
            'orders.view',
        ])->pluck('id')->all();

        $member->permissions()->syncWithoutDetaching(
            $memberPermissions
        );
    }
}
