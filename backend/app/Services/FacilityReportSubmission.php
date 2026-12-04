<?php

namespace App\Services;

use App\Models\FacilityReport;
use App\Models\ReportCategory;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class FacilityReportSubmission
{
    public function ensureActiveCategory(int $categoryId, bool $lock = false): void
    {
        $query = ReportCategory::query()->whereKey($categoryId)->where('is_active', true);
        if ($lock) {
            $query->lockForUpdate();
        }

        if ($query->first(['id']) === null) {
            throw ValidationException::withMessages(['report_category_id' => 'Kategori laporan ini tidak aktif.']);
        }
    }

    /**
     * Persist the report, initial history, and any API attachment metadata in one transaction.
     * For Student Web, the authenticated account lock orders same-owner submissions. The
     * verified form UUID also uses the facility report table's own unique public ID index.
     */
    public function submit(User $reporter, array $data, ?array $attachment = null, ?string $portalSubmissionId = null): FacilityReport
    {
        return DB::transaction(function () use ($reporter, $data, $attachment, $portalSubmissionId): FacilityReport {
            if ($portalSubmissionId !== null) {
                $current = User::query()->lockForUpdate()->findOrFail($reporter->id);
                throw_unless($current->role === 'student' && $current->is_active, AuthorizationException::class);

                $existing = $current->facilityReports()->where('public_id', $portalSubmissionId)->first();
                if ($existing !== null) {
                    return $existing;
                }

                $this->ensureActiveCategory((int) $data['report_category_id'], lock: true);
            }

            $status = ReportWorkflow::INITIAL_STATUS;
            $report = FacilityReport::create([
                'public_id' => $portalSubmissionId ?? (string) Str::uuid(),
                'reporter_user_id' => $reporter->id,
                'building_id' => $data['building_id'] ?? null,
                'floor_id' => $data['floor_id'] ?? null,
                'room_id' => $data['room_id'] ?? null,
                'node_id' => $data['node_id'] ?? null,
                'report_category_id' => $data['report_category_id'],
                'location_detail' => $data['location_detail'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'],
                'status' => $status,
            ]);
            $report->statusHistories()->create([
                'actor_user_id' => $reporter->id, 'from_status' => null, 'to_status' => $status,
                'note' => null, 'changed_at' => now('UTC'),
            ]);
            if ($attachment !== null) {
                $report->attachments()->create($attachment);
            }

            return $report;
        });
    }
}
