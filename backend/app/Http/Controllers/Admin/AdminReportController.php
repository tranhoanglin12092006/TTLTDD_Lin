<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SettingAuditReportController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminReportController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        return app(SettingAuditReportController::class)->reports($request);
    }
}
