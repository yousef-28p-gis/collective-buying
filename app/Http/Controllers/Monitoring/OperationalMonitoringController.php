<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use App\Services\Monitoring\OperationalMonitoringService;

class OperationalMonitoringController extends Controller
{
    public function __construct(
        private OperationalMonitoringService $monitor
    ) {}

    public function index()
    {
        $report = $this->monitor->run();

        $this->monitor->saveReport($report);

        return response()->json($report);
    }
}
