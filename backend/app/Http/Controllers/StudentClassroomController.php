<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClassroomAvailabilityFilters;
use App\Models\Building;
use App\Services\ClassroomFinder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class StudentClassroomController extends Controller
{
    public function __invoke(Request $request, ClassroomFinder $finder): Response
    {
        $input = Arr::only($request->query(), array_keys(ClassroomAvailabilityFilters::RULES));
        $values = array_filter($input, 'is_scalar');
        $buildings = collect();
        $result = null;
        $validationErrors = null;
        $status = 200;

        try {
            $buildings = Building::query()->publicNavigationReady()->orderBy('name')->orderBy('id')->get(['id', 'name']);

            if ($input !== []) {
                $rules = ClassroomAvailabilityFilters::RULES;
                $rules['building_id'] = ['bail', ...explode('|', $rules['building_id']), Rule::in($buildings->modelKeys())];
                $validator = Validator::make($input, $rules, [
                    'building_id.in' => 'Pilih gedung dari daftar lokasi publik.',
                ] + ClassroomAvailabilityFilters::MESSAGES);

                if ($validator->fails()) {
                    $validationErrors = $validator->errors();
                    $status = 422;
                } else {
                    $result = $finder->search($validator->validated());
                }
            }
        } catch (QueryException $exception) {
            report($exception);
            $status = 503;
        }

        return response()->view('portal.classrooms.index', compact(
            'buildings', 'values', 'result', 'validationErrors', 'status',
        ), $status);
    }
}
