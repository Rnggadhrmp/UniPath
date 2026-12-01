<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\{FacilityReport, Floor, NavigationNode, ReportAttachment, ReportCategory, Room};
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class FacilityReportController extends Controller
{
    public function categories(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ReportCategory::where('is_active', true)
            ->orderBy('name')->get(['id', 'code', 'name'])]);
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['status' => 'nullable|in:pending_verification,verified,in_repair,completed,rejected', 'per_page' => 'nullable|integer|min:1|max:50']);
        $reports = FacilityReport::with(['category', 'building', 'floor', 'room.floor.building'])
            ->where('reporter_user_id', $request->user()->id)
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest()->paginate($filters['per_page'] ?? 20)->through(fn ($report) => $this->summary($report));

        return response()->json(['success' => true, 'data' => $reports->items(), 'meta' => [
            'current_page' => $reports->currentPage(), 'per_page' => $reports->perPage(),
            'total' => $reports->total(), 'last_page' => $reports->lastPage(),
        ]]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => 'required|string|min:5|max:160', 'description' => 'required|string|min:10|max:5000',
            'report_category_id' => 'required|integer|exists:report_categories,id',
            'building_id' => 'nullable|integer|exists:buildings,id',
            'floor_id' => 'nullable|integer|exists:floors,id', 'room_id' => 'nullable|integer|exists:rooms,id',
            'node_id' => 'nullable|integer|exists:navigation_nodes,id',
            'location_detail' => 'nullable|string|max:255',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:min_width=1,min_height=1,max_width=4096,max_height=4096',
        ], ['required' => 'Lengkapi informasi laporan.', 'exists' => 'Lokasi atau kategori tidak ditemukan.',
            'image' => 'Lampiran harus berupa gambar.', 'mimes' => 'Gunakan JPG, PNG, atau WebP.',
            'max' => 'Ukuran foto maksimal 5 MB.', 'dimensions' => 'Dimensi foto maksimal 4.096 × 4.096 piksel.']);

        [$buildingId, $floorId] = $this->validateLocation($data);
        if (! ReportCategory::whereKey($data['report_category_id'])->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['report_category_id' => 'Kategori laporan ini tidak aktif.']);
        }

        $path = $request->file('photo')?->store('campus-reports/'.now()->format('Y/m'), 'local');
        if ($request->hasFile('photo') && !$path) {
            throw ValidationException::withMessages(['photo' => 'Foto gagal disimpan. Silakan coba kembali.']);
        }

        try {
            $report = DB::transaction(function () use ($request, $data, $path): FacilityReport {
                $report = FacilityReport::create([
                    'public_id' => (string) Str::uuid(), 'reporter_user_id' => $request->user()->id,
                    'building_id' => $buildingId, 'floor_id' => $floorId,
                    'room_id' => $data['room_id'] ?? null, 'node_id' => $data['node_id'] ?? null,
                    'report_category_id' => $data['report_category_id'], 'location_detail' => $data['location_detail'] ?? null,
                    'title' => $data['title'], 'description' => $data['description'], 'status' => 'pending_verification',
                ]);
                $report->statusHistories()->create(['actor_user_id' => $request->user()->id,
                    'from_status' => null, 'to_status' => 'pending_verification', 'note' => null, 'changed_at' => now('UTC')]);
                if ($path) {
                    $file = $request->file('photo');
                    $report->attachments()->create(['uploaded_by_user_id' => $request->user()->id,
                        'attachment_type' => 'initial', 'storage_path' => $path,
                        'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                        'mime_type' => $file->getMimeType(), 'size_bytes' => $file->getSize()]);
                }
                return $report;
            });
        } catch (Throwable $exception) {
            if ($path) Storage::disk('local')->delete($path);
            throw $exception;
        }
        return response()->json(['success' => true, 'message' => 'Laporan berhasil diajukan.',
            'data' => $this->summary($report->load(['category', 'building', 'floor', 'room.floor.building']))], 201);
    }

    public function show(Request $request, string $report): JsonResponse
    {
        $item = FacilityReport::with(['category', 'building', 'floor', 'room.floor.building',
            'attachments', 'statusHistories.actor'])->where('reporter_user_id', $request->user()->id)
            ->where(fn ($q) => $q->where('public_id', $report)->orWhere('id', ctype_digit($report) ? $report : 0))->firstOrFail();
        return response()->json(['success' => true, 'data' => $this->summary($item) + [
            'description' => $item->description,
            'rejection_reason' => $item->status === 'rejected' ? $item->rejection_reason : null,
            'resolution_note' => $item->status === 'completed' ? $item->resolution_note : null,
            'timeline' => $item->statusHistories->sortBy('changed_at')->map(fn ($row) => [
                'status' => $row->to_status, 'note' => $row->note, 'at' => $row->changed_at,
            ])->values(),
            'attachments' => $item->attachments->map(fn ($attachment) => [
                'id' => $attachment->id, 'url' => route('api.v1.reports.attachments.show', [$item->public_id, $attachment->id], false),
            ])->values(),
        ]]);
    }

    public function attachment(Request $request, string $report, ReportAttachment $attachment)
    {
        $item = FacilityReport::where('reporter_user_id', $request->user()->id)
            ->where(fn ($q) => $q->where('public_id', $report)->orWhere('id', ctype_digit($report) ? $report : 0))->firstOrFail();
        abort_unless($attachment->facility_report_id === $item->id, 404);
        abort_unless(Storage::disk('local')->exists($attachment->storage_path), 404);
        $stream = Storage::disk('local')->readStream($attachment->storage_path);
        abort_unless(is_resource($stream), 404);
        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, ['Content-Type' => $attachment->mime_type, 'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function summary(FacilityReport $report): array
    {
        $room = $report->room;
        return ['id' => $report->public_id, 'title' => $report->title, 'category' => $report->category?->name,
            'status' => $report->status, 'location' => [
                'building' => $room?->floor?->building?->name ?? $report->building?->name,
                'floor' => $room?->floor?->label ?? $report->floor?->label,
                'room' => $room?->name, 'detail' => $report->location_detail,
            ], 'created_at' => $report->created_at];
    }

    private function validateLocation(array $data): array
    {
        $room = isset($data['room_id']) ? Room::with('floor')->find($data['room_id']) : null;
        $floorId = $data['floor_id'] ?? $room?->floor_id;
        $buildingId = $data['building_id'] ?? null;
        if ($floorId) {
            $floor = Floor::findOrFail($floorId);
            if ($buildingId && $floor->building_id != $buildingId) throw ValidationException::withMessages(['floor_id' => 'Lantai tidak sesuai dengan gedung.']);
            $buildingId ??= $floor->building_id;
        }
        if ($room && $floorId && $room->floor_id != $floorId) throw ValidationException::withMessages(['room_id' => 'Ruangan tidak berada di lantai yang dipilih.']);
        if ($room && $buildingId && $room->floor->building_id != $buildingId) throw ValidationException::withMessages(['room_id' => 'Ruangan tidak berada di gedung yang dipilih.']);
        if (isset($data['node_id'])) {
            $node = NavigationNode::findOrFail($data['node_id']);
            if ($floorId && $node->floor_id != $floorId) throw ValidationException::withMessages(['node_id' => 'Titik lokasi tidak berada di lantai yang dipilih.']);
            if ($room && $node->room_id && $node->room_id != $room->id) throw ValidationException::withMessages(['node_id' => 'Titik navigasi tidak terkait dengan ruangan yang dipilih.']);
        }
        if (!$room && !isset($data['node_id']) && blank($data['location_detail'] ?? null)) {
            throw ValidationException::withMessages(['location_detail' => 'Pilih lokasi atau jelaskan lokasi secara manual.']);
        }
        return [$buildingId, $floorId];
    }
}
