<?php

namespace App\Http\Controllers;

use App\Models\LostFoundItem;
use App\Services\LostFoundMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class LostFoundPhotoController
{
    public function show(Request $request, string $publicId, string $photo)
    {
        $item = LostFoundItem::publiclyAvailable()->where('public_id', $publicId)->firstOrFail();

        return $this->image($item, $photo, true, $request->boolean('thumb'));
    }

    public function review(Request $request, LostFoundItem $item, string $photo)
    {
        $this->admin($request);

        return $this->image($item, $photo, false, $request->boolean('thumb'));
    }

    private function admin(Request $request): int
    {
        $admin = $request->user('admin');
        abort_unless($admin && $admin->is_active && $admin->role === 'admin', 403);

        return $admin->id;
    }

    private function image(LostFoundItem $item, string $photo, bool $public, bool $thumb)
    {
        $image = collect($item->gallery($public))->firstWhere('id', $photo);
        abort_unless($image, 404);
        $path = LostFoundMedia::paths($image)[(int) $thumb];
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, 'barang.'.$image['ext'], [
            'Content-Type' => 'image/'.$image['ext'],
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    public function remove(Request $request, LostFoundItem $item, string $photo)
    {
        $actor = $this->admin($request);
        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:300']])['reason'];
        DB::transaction(function () use ($item, $photo, $actor, $reason) {
            $locked = LostFoundItem::lockForUpdate()->findOrFail($item->id);
            $media = $locked->item_media;
            foreach ($media['images'] ?? [] as $i => $image) {
                if ($image['id'] === $photo && ! isset($image['removed_at'])) {
                    $media['images'][$i] += [
                        'removed_at' => now()->toIso8601String(), 'removed_by' => $actor, 'reason' => $reason,
                    ];
                    $locked->item_media = $media;
                    $locked->save();
                    DB::afterCommit(fn () => Storage::disk('local')->delete(LostFoundMedia::paths($image)));

                    return;
                }
            }
            abort(404);
        });

        return to_route('admin.lost-found.show', $item)->with('status', 'Foto dihapus dan alasan dicatat.');
    }
}
