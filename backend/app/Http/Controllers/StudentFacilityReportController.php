<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

final class StudentFacilityReportController
{
    public function index(Request $request): Response
    {
        $reports = $request->user('student')->facilityReports()
            ->with('category:id,name')
            ->latest('created_at')
            ->orderByDesc('id')
            ->simplePaginate(8, ['public_id', 'report_category_id', 'title', 'status', 'created_at']);

        return response()->view('portal.reports.index', compact('reports'));
    }

    public function show(Request $request, string $publicId): Response
    {
        $report = Str::isUuid($publicId)
            ? $request->user('student')->facilityReports()
                ->with('category:id,name')
                ->where('public_id', $publicId)
                ->first(['room_id', 'public_id', 'report_category_id', 'title', 'status', 'description', 'location_detail', 'created_at', 'updated_at'])
            : null;

        if ($report === null) {
            return response()->view('portal.reports.not-found', [], 404);
        }

        return response()->view('portal.reports.show', compact('report'));
    }
}
