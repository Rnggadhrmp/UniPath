<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Building, FacilityReport, ReportCategory, ReportStatusHistory};
use App\Services\ReportWorkflow;
use App\Services\InAppNotifications;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FacilityReportController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:160',
            'status' => ['nullable', Rule::in(array_keys(ReportWorkflow::LABELS))],
            'category' => 'nullable|integer|exists:report_categories,id',
            'building' => 'nullable|integer|exists:buildings,id', 'date' => 'nullable|date_format:Y-m-d']);
        $reports = FacilityReport::with(['category', 'building', 'room.floor.building', 'attachments'])
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($search) =>
                $search->whereLike('title', '%'.$term.'%')->orWhereLike('description', '%'.$term.'%')))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['category'] ?? null, fn ($q, $id) => $q->where('report_category_id', $id))
            ->when($filters['building'] ?? null, fn ($q, $id) => $q->where(fn ($location) =>
                $location->where('building_id', $id)->orWhereHas('room.floor', fn ($f) => $f->where('building_id', $id))))
            ->when($filters['date'] ?? null, function ($q, $date): void {
                $start = CarbonImmutable::createFromFormat('!Y-m-d', $date, 'Asia/Jakarta')->utc();
                $end = $start->addDay();
                $q->where('created_at', '>=', $start)->where('created_at', '<', $end);
            })
            ->latest()->paginate(20)->withQueryString();
        return view('admin.reports.index', ['reports' => $reports, 'filters' => $filters,
            'categories' => ReportCategory::where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'buildings' => Building::whereRaw('UPPER(code) NOT LIKE ?', ['SIM-%'])->orderBy('name')->pluck('name', 'id'),
            'labels' => ReportWorkflow::LABELS]);
    }

    public function show(FacilityReport $report)
    {
        $report->load(['reporter:id,name,role', 'category', 'building', 'floor', 'room.floor.building',
            'attachments', 'statusHistories.actor:id,name']);
        return view('admin.reports.show', ['report' => $report, 'labels' => ReportWorkflow::LABELS,
            'next' => match ($report->status) {
                'pending_verification' => ['verified' => 'Tandai telah ditinjau', 'rejected' => 'Tolak laporan'],
                'verified' => ['in_repair' => 'Mulai tindak lanjut'],
                'in_repair' => ['completed' => 'Tandai selesai'],
                default => [],
            }]);
    }

    /**
     * The Admin route authorizes the actor. Validate the requested status, then lock the report
     * and persist its permitted transition, history, and in-app notification atomically.
     */
    public function transition(Request $request, FacilityReport $report)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(ReportWorkflow::LABELS))],
            'note' => 'nullable|string|max:2000',
            'reason' => 'required_if:status,rejected|nullable|string|min:5|max:2000',
            'resolution_note' => 'required_if:status,completed|nullable|string|min:5|max:2000',
        ], ['required_if' => 'Catatan wajib diisi untuk status ini.', 'min' => 'Catatan minimal 5 karakter.']);
        DB::transaction(function () use ($request, $report, $data): void {
            $locked = FacilityReport::lockForUpdate()->findOrFail($report->id);
            if (!ReportWorkflow::canTransition($locked->status, $data['status'])) {
                throw ValidationException::withMessages(['status' => 'Perubahan status tidak sesuai urutan tindak lanjut. Muat ulang laporan.']);
            }
            $from = $locked->status;
            $locked->status = $data['status'];
            if ($data['status'] === 'rejected') $locked->rejection_reason = $data['reason'];
            if ($data['status'] === 'completed') {
                $locked->resolution_note = $data['resolution_note'];
                $locked->resolved_at = now('UTC');
            }
            if ($data['status'] === 'verified') $locked->verified_by_user_id = $request->user('admin')->id;
            $locked->save();
            $history = ReportStatusHistory::create(['facility_report_id' => $locked->id, 'actor_user_id' => $request->user('admin')->id,
                'from_status' => $from, 'to_status' => $locked->status,
                'note' => $data['reason'] ?? $data['resolution_note'] ?? $data['note'] ?? null, 'changed_at' => now('UTC')]);
            InAppNotifications::record($locked->reporter_user_id, 'report', (string) ($locked->public_id ?? $locked->id), $history->id, $locked->status);
        });
        return to_route('admin.reports.show', $report)->with('status', 'Status laporan diperbarui.');
    }

    public function attachment(FacilityReport $report, int $attachment)
    {
        $file = $report->attachments()->whereKey($attachment)->firstOrFail();
        abort_unless(Storage::disk('local')->exists($file->storage_path), 404);
        $stream = Storage::disk('local')->readStream($file->storage_path);
        abort_unless(is_resource($stream), 404);
        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, ['Content-Type' => $file->mime_type, 'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
