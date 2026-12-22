<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ConfirmLostFoundReturnRequest;
use App\Http\Requests\Admin\DecideLostFoundClaimRequest;
use App\Http\Requests\Admin\ModerateLostFoundItemRequest;
use App\Models\LostFoundClaim;
use App\Models\LostFoundItem;
use App\Services\LostFoundWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

final class LostFoundController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', Rule::in(array_keys(LostFoundItem::TYPES))],
            'category' => ['nullable', Rule::in(array_keys(LostFoundItem::CATEGORIES))],
            'status' => ['nullable', Rule::in(array_keys(LostFoundItem::STATUSES))],
        ], [
            '*.in' => 'Filter yang dipilih tidak tersedia.',
            'q.max' => 'Pencarian maksimal 120 karakter.',
        ]);

        $items = LostFoundItem::query()->with('reporter:id,name')->withCount('claims')
            ->when($filters['q'] ?? null, function ($query, string $term): void {
                $like = '%'.$term.'%';
                $query->where(fn ($search) => $search->where('title', 'like', $like)
                    ->orWhere('location_description', 'like', $like)
                    ->orWhereHas('reporter', fn ($reporter) => $reporter->where('name', 'like', $like)));
            })
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('item_type', $type))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.lost-found.index', compact('items', 'filters'));
    }

    public function show(LostFoundItem $item)
    {
        $item->load([
            'reporter:id,name,role', 'reviewer:id,name',
            'histories' => fn ($query) => $query->with('actor:id,name')->orderBy('changed_at'),
            'claims' => fn ($query) => $query->with([
                'claimant:id,name,role', 'reviewer:id,name',
                'histories' => fn ($history) => $history->with('actor:id,name')->orderBy('changed_at'),
            ])->orderByDesc('created_at'),
        ]);

        $approvedClaims = $item->claims->where('status', 'approved');
        return view('admin.lost-found.show', [
            'item' => $item,
            'approvedClaimCount' => $approvedClaims->count(),
            'moderationTargets' => LostFoundWorkflow::moderationTargets($item->status),
        ]);
    }

    public function itemPhoto(LostFoundItem $item)
    {
        abort_unless($item->photo_path, 404);
        return $this->privateImage($item->photo_path, $item->photo_mime_type);
    }

    public function claimEvidence(LostFoundClaim $claim)
    {
        abort_unless($claim->evidence_photo_path, 404);
        return $this->privateImage($claim->evidence_photo_path, $claim->evidence_photo_mime_type);
    }

    public function photos(ModerateLostFoundItemRequest $request, LostFoundItem $item, LostFoundWorkflow $workflow)
    {
        $data = $request->validated();
        $workflow->managePhotos($item, $request->user('admin'), $data['approved_images'] ?? [], $data['main_image'] ?? null, $data['photo_revision']);

        return to_route('admin.lost-found.show', $item)->with('status', 'Pilihan foto publik disimpan.');
    }

    public function moderate(ModerateLostFoundItemRequest $request, LostFoundItem $item, LostFoundWorkflow $workflow)
    {
        $data = $request->validated();
        $workflow->moderateItem($item, $request->user('admin'), $data['status'], $data['reason'] ?? null, $data['approved_images'] ?? [], $data['main_image'] ?? null, $data['photo_revision'] ?? null);
        return to_route('admin.lost-found.show', $item)->with('status', 'Status laporan barang diperbarui.');
    }

    public function decideClaim(DecideLostFoundClaimRequest $request, LostFoundClaim $claim, LostFoundWorkflow $workflow)
    {
        $data = $request->validated();
        $workflow->decideClaim($claim, $request->user('admin'), $data['status'], $data['reason'] ?? null);
        return to_route('admin.lost-found.show', $claim->item)->with('status', 'Keputusan klaim tersimpan.');
    }

    public function confirmReturn(ConfirmLostFoundReturnRequest $request, LostFoundItem $item, LostFoundWorkflow $workflow)
    {
        $data = $request->validated();
        $workflow->confirmReturn($item, $request->user('admin'), (bool) $data['handover_confirmed'], $data['note']);
        return to_route('admin.lost-found.show', $item)->with('status', 'Serah terima fisik dikonfirmasi dan laporan diselesaikan.');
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
