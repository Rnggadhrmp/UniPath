<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClassroomAvailabilityFilters;
use App\Services\ClassroomFinder;
use Illuminate\Http\Request;

class ClassroomAvailabilityController
{
    public function __invoke(Request $request, ClassroomFinder $finder)
    {
        $admin = $request->routeIs('admin.schedules.preview');
        $result = null;
        if (! $admin || $request->hasAny(['date', 'start_time', 'end_time'])) {
            $input = $request->validate(ClassroomAvailabilityFilters::RULES, ClassroomAvailabilityFilters::MESSAGES);
            $result = $finder->search($input);
        }

        return $admin ? view('admin.schedules.preview', compact('result')) : response()->json($result);
    }
}
