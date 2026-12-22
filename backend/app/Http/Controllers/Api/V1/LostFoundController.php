<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LostFoundIndexRequest;
use App\Http\Requests\Api\StoreLostFoundClaimRequest;
use App\Http\Requests\Api\StoreLostFoundItemRequest;
use App\Models\LostFoundClaim;
use App\Models\LostFoundItem;
use App\Models\User;
use App\Services\LostFoundWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

final class LostFoundController extends Controller
{
    public function categories(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => [
            'types' => LostFoundItem::TYPES,
            'categories' => LostFoundItem::CATEGORIES,
        ]]);
    }

    public function index(LostFoundIndexRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $items = LostFoundItem::query()->publiclyAvailable()
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('item_type', $type))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['q'] ?? null, function ($query, string $term): void {
                $like = '%'.$term.'%';
                $query->where(fn ($search) => $search->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like)->orWhere('location_description', 'like', $like));
            })
            ->orderByDesc('created_at')->paginate($filters['per_page'] ?? 20);

        return response()->json([
            'success' => true,
            'data' => $items->getCollection()->map(fn (LostFoundItem $item) => $this->publicSummary($item))->values(),
            'meta' => [
                'current_page' => $items->currentPage(), 'per_page' => $items->perPage(),
                'total' => $items->total(), 'last_page' => $items->lastPage(),
            ],
        ]);
    }

    public function show(string $publicId): JsonResponse
    {
        $item = LostFoundItem::query()->publiclyAvailable()->where('public_id', $publicId)->firstOrFail();
        return response()->json(['success' => true, 'data' => $this->publicSummary($item)]);
    }

    public function myItems(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', 'in:submitted,published,rejected,resolved,archived'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ], ['status.in' => 'Filter status tidak tersedia.', 'per_page.max' => 'Jumlah per halaman paling banyak 50.']);
        $items = LostFoundItem::query()->withPhotoVisibility()->where('reporter_user_id', $request->user()->id)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('created_at')->paginate($filters['per_page'] ?? 20);

        return response()->json(['success' => true,
            'data' => $items->getCollection()->map(fn (LostFoundItem $item) => $this->ownedItem($item))->values(),
            'meta' => ['current_page' => $items->currentPage(), 'per_page' => $items->perPage(),
                'total' => $items->total(), 'last_page' => $items->lastPage()]]);
    }

    public function storeItem(StoreLostFoundItemRequest $request, LostFoundWorkflow $workflow): JsonResponse
    {
        $item = app(\App\Services\LostFoundMedia::class)->submit($workflow, $request->user(), $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Laporan barang berhasil diajukan dan menunggu moderasi Admin.',
            'data' => $this->ownedItem($item),
        ], 201);
    }

    public function showMyItem(Request $request, string $publicId): JsonResponse
    {
        $item = $this->ownedItemQuery($request->user())->where('public_id', $publicId)->firstOrFail();
        $item->load(['histories' => fn ($query) => $query->orderBy('changed_at')]);

        return response()->json(['success' => true, 'data' => $this->ownedItem($item) + [
            ...($item->item_media ? [
                'photo_status' => $item->ownerPhotoStatus(),
                'characteristics' => $item->item_media['fields'] ?? (object) [],
            ] : []),
            'description' => $item->description,
            'rejection_reason' => $item->status === 'rejected' ? $item->rejection_reason : null,
            'resolution_note' => $item->status === 'resolved' ? $item->resolution_note : null,
            'has_approved_claim' => $item->claims()->whereIn('status', ['approved', 'returned'])->exists(),
            'timeline' => $item->histories->map(fn ($history) => [
                'status' => $history->to_status,
                'status_label' => LostFoundItem::STATUSES[$history->to_status] ?? 'Status diperbarui',
                'at' => $history->changed_at,
            ])->values(),
        ]]);
    }

    public function myItemPhoto(Request $request, string $publicId)
    {
        $item = $this->ownedItemQuery($request->user())->where('public_id', $publicId)->firstOrFail();
        abort_unless($item->photo_path, 404);
        return $this->privateImage($item->photo_path, $item->photo_mime_type);
    }

    public function myClaims(Request $request): JsonResponse
    {
        $data = $request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:50'], 'page' => ['nullable', 'integer', 'min:1']],
            ['per_page.max' => 'Jumlah per halaman paling banyak 50.']);
        $claims = LostFoundClaim::query()->with('item:id,public_id,item_type,category,title,location_description,incident_date,status')
            ->where('claimant_user_id', $request->user()->id)->orderByDesc('created_at')->paginate($data['per_page'] ?? 20);

        return response()->json(['success' => true,
            'data' => $claims->getCollection()->map(fn (LostFoundClaim $claim) => $this->claimSummary($claim))->values(),
            'meta' => ['current_page' => $claims->currentPage(), 'per_page' => $claims->perPage(),
                'total' => $claims->total(), 'last_page' => $claims->lastPage()]]);
    }

    public function storeClaim(StoreLostFoundClaimRequest $request, string $publicId, LostFoundWorkflow $workflow): JsonResponse
    {
        $item = LostFoundItem::query()->where('public_id', $publicId)->firstOrFail();
        $file = $request->file('evidence_photo');
        $path = $file?->store('lost-found/claim-evidence', 'local');
        if ($file && ! $path) {
            throw ValidationException::withMessages(['evidence_photo' => 'Foto bukti gagal disimpan. Silakan coba kembali.']);
        }

        try {
            $claim = $workflow->submitClaim($item, $request->user(), $request->validated(), $path, $file?->getMimeType());
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return response()->json(['success' => true,
            'message' => 'Klaim berhasil diajukan dan menunggu tinjauan Admin.',
            'data' => $this->claimSummary($claim->load('item'))], 201);
    }

    public function showMyClaim(Request $request, string $publicId): JsonResponse
    {
        $claim = LostFoundClaim::query()->with(['item', 'histories' => fn ($query) => $query->orderBy('changed_at')])
            ->where('claimant_user_id', $request->user()->id)->where('public_id', $publicId)->firstOrFail();

        return response()->json(['success' => true, 'data' => $this->claimSummary($claim) + [
            'evidence_description' => $claim->evidence_description,
            'evidence_url' => $claim->evidence_photo_path ? route('api.v1.lost-found.my-claims.evidence', $claim->public_id, false) : null,
            'rejection_reason' => $claim->status === 'rejected' ? $claim->rejection_reason : null,
            'timeline' => $claim->histories->map(fn ($history) => [
                'status' => $history->to_status,
                'status_label' => LostFoundClaim::STATUSES[$history->to_status] ?? 'Status diperbarui',
                'at' => $history->changed_at,
            ])->values(),
        ]]);
    }

    public function myClaimEvidence(Request $request, string $publicId)
    {
        $claim = LostFoundClaim::query()->where('claimant_user_id', $request->user()->id)
            ->where('public_id', $publicId)->firstOrFail();
        abort_unless($claim->evidence_photo_path, 404);
        return $this->privateImage($claim->evidence_photo_path, $claim->evidence_photo_mime_type);
    }

    private function ownedItemQuery(User $user)
    {
        return LostFoundItem::query()->where('reporter_user_id', $user->id);
    }

    private function publicSummary(LostFoundItem $item): array
    {
        return [
            ...($item->item_media ? [
                'characteristics' => $item->item_media['fields'] ?? (object) [],
                'images' => array_column($item->gallery(), 'id'),
            ] : []),
            'id' => $item->public_id,
            'type' => $item->item_type,
            'type_label' => LostFoundItem::TYPES[$item->item_type] ?? $item->item_type,
            'category' => $item->category,
            'category_label' => LostFoundItem::CATEGORIES[$item->category] ?? $item->category,
            'title' => $item->title,
            'description' => $item->description,
            'location' => $item->location_description,
            'incident_date' => $item->incident_date?->format('Y-m-d'),
            'created_at' => $item->created_at,
        ];
    }

    private function ownedItem(LostFoundItem $item): array
    {
        return [
            ...($item->item_media ? ['images' => array_column($item->visibleGallery(), 'id')] : []),
            'id' => $item->public_id,
            'type' => $item->item_type,
            'type_label' => LostFoundItem::TYPES[$item->item_type] ?? $item->item_type,
            'category' => $item->category,
            'category_label' => LostFoundItem::CATEGORIES[$item->category] ?? $item->category,
            'title' => $item->title,
            'location' => $item->location_description,
            'incident_date' => $item->incident_date?->format('Y-m-d'),
            'status' => $item->status,
            'status_label' => LostFoundItem::STATUSES[$item->status] ?? 'Status diperbarui',
            'photo_url' => $item->photo_path ? route('api.v1.lost-found.my-items.photo', $item->public_id, false) : null,
            'created_at' => $item->created_at,
        ];
    }

    private function claimSummary(LostFoundClaim $claim): array
    {
        return [
            'id' => $claim->public_id,
            'item' => $claim->item ? $this->publicSummary($claim->item) + ['status' => $claim->item->status] : null,
            'status' => $claim->status,
            'status_label' => LostFoundClaim::STATUSES[$claim->status] ?? 'Status diperbarui',
            'created_at' => $claim->created_at,
            'reviewed_at' => $claim->reviewed_at,
        ];
    }

    private function privateImage(string $path, ?string $mime)
    {
        abort_unless(Storage::disk('local')->exists($path), 404);
        $stream = Storage::disk('local')->readStream($path);
        abort_unless(is_resource($stream), 404);

        return response()->stream(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, [
            'Content-Type' => $mime ?: 'application/octet-stream',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
