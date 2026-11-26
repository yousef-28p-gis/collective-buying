<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PhaseFPageController extends Controller
{
    public function general()
    {
        return view('dashboards.index', [
            'title' => 'لوحة الإدارة العامة',
            'type' => 'general',
            'endpoint' => '/dashboard/general',
        ]);
    }

    public function accounting()
    {
        return view('dashboards.index', [
            'title' => 'لوحة المحاسب',
            'type' => 'accounting',
            'endpoint' => '/dashboard/accounting',
        ]);
    }

    public function compliance()
    {
        return view('dashboards.index', [
            'title' => 'لوحة الامتثال والتدقيق',
            'type' => 'compliance',
            'endpoint' => '/dashboard/compliance',
        ]);
    }

    public function supplier()
    {
        return view('dashboards.index', [
            'title' => 'لوحة المورد',
            'type' => 'supplier',
            'endpoint' => '/dashboard/supplier',
        ]);
    }

    public function member()
    {
        return view('dashboards.index', [
            'title' => 'لوحة العضو',
            'type' => 'member',
            'endpoint' => '/dashboard/member',
        ]);
    }

    public function management()
    {
        return view('dashboards.management');
    }

    public function reports()
    {
        return view('dashboards.reports');
    }
}
