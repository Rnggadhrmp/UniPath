<?php

namespace App\Http\Requests;

final class FacilityReportText
{
    /** The web form requires a manual location. The API also supports structured locations. */
    public static function rules(bool $manualLocationRequired = false): array
    {
        return [
            'title' => 'required|string|min:5|max:160',
            'description' => 'required|string|min:10|max:5000',
            'report_category_id' => 'required|integer|exists:report_categories,id',
            'location_detail' => ($manualLocationRequired ? 'required' : 'nullable').'|string|max:255',
        ];
    }
}
