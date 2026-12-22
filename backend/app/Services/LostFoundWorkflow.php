<?php

namespace App\Services;

use App\Models\LostFoundClaim;
use App\Models\LostFoundItem;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class LostFoundWorkflow
{
    private const ITEM_TRANSITIONS = [
        'submitted' => ['published', 'rejected', 'archived'],
        'published' => ['archived'],
        'resolved' => ['archived'],
        'rejected' => [],
        'archived' => [],
    ];

    public static function canTransitionItem(string $from, string $to): bool
    {
        return in_array($to, self::ITEM_TRANSITIONS[$from] ?? [], true);
    }

    /** @return array<string, string> */
    public static function moderationTargets(string $status): array
    {
        return array_intersect_key(LostFoundItem::STATUSES, array_flip(self::ITEM_TRANSITIONS[$status] ?? []));
    }

    /**
     * Persist an item and its initial history atomically. The optional portal UUID comes from
     * a verified token for the route's report type. Locking the account serializes same-owner
     * submissions on InnoDB, and the unique item UUID independently prevents a second insertion.
     */
    public function submitItem(User $reporter, array $data, ?string $photoPath, ?string $photoMime, ?string $portalSubmissionId = null, array $media = []): LostFoundItem
    {
        return DB::transaction(function () use ($reporter, $data, $photoPath, $photoMime, $portalSubmissionId, $media): LostFoundItem {
            $current = User::query()->lockForUpdate()->findOrFail($reporter->id);
            if ($portalSubmissionId !== null) {
                throw_unless($current->role === 'student' && $current->is_active, AuthorizationException::class);

                // The first consistent read follows the account lock. Avoid locking the item here:
                // claim and moderation workflows acquire the item before the acting account.
                $existing = $current->lostFoundItems()->where('public_id', $portalSubmissionId)
                    ->where('item_type', $data['type'])->first();
                if ($existing !== null) {
                    return $existing;
                }
            } else {
                $this->assertActiveReporter($current);
            }

            $item = LostFoundItem::create([
                'public_id' => $portalSubmissionId ?? (string) Str::uuid(),
                'reporter_user_id' => $current->id,
                'item_type' => $data['type'],
                'category' => $data['category'],
                'title' => trim($data['title']),
                'description' => trim($data['description']),
                'location_description' => trim($data['location_description']),
                'incident_date' => $data['incident_date'],
                'status' => 'submitted',
                'photo_path' => $photoPath,
                'photo_mime_type' => $photoMime,
            ]);
            if ($media) {
                $item->item_media = $media;
                $item->save();
            }
            $item->histories()->create([
                'actor_user_id' => $current->id,
                'from_status' => null,
                'to_status' => 'submitted',
                'changed_at' => now('UTC'),
            ]);

            return $item;
        });
    }

    public function submitClaim(LostFoundItem $item, User $claimant, array $data, ?string $photoPath, ?string $photoMime): LostFoundClaim
    {
        return DB::transaction(function () use ($item, $claimant, $data, $photoPath, $photoMime): LostFoundClaim {
            $lockedItem = LostFoundItem::query()->lockForUpdate()->findOrFail($item->id);
            $current = User::query()->lockForUpdate()->findOrFail($claimant->id);
            $this->assertActiveReporter($current);

            if ($lockedItem->item_type !== 'found' || $lockedItem->status !== 'published'
                || $lockedItem->reporter_user_id === $current->id
                || $lockedItem->claims()->where('status', 'approved')->exists()) {
                throw ValidationException::withMessages(['item' => 'Barang temuan ini tidak dapat menerima klaim.']);
            }

            if ($lockedItem->claims()->where('claimant_user_id', $current->id)->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['item' => 'Anda sudah memiliki klaim yang menunggu tinjauan untuk barang ini.']);
            }

            $claim = $lockedItem->claims()->create([
                'public_id' => (string) Str::uuid(),
                'claimant_user_id' => $current->id,
                'evidence_description' => trim($data['evidence_description']),
                'evidence_photo_path' => $photoPath,
                'evidence_photo_mime_type' => $photoMime,
                'status' => 'pending',
            ]);
            $history = $claim->histories()->create([
                'actor_user_id' => $current->id,
                'from_status' => null,
                'to_status' => 'pending',
                'changed_at' => now('UTC'),
            ]);

            InAppNotifications::record(
                $lockedItem->reporter_user_id,
                'lf_claim_owner',
                $lockedItem->public_id,
                $history->id,
                'claim_pending',
            );

            return $claim;
        });
    }

    public function managePhotos(LostFoundItem $item, User $admin, array $approved, ?string $main, string $revision): void
    {
        DB::transaction(function () use ($item, $admin, $approved, $main, $revision) {
            $locked = LostFoundItem::lockForUpdate()->findOrFail($item->id);
            $actor = User::lockForUpdate()->findOrFail($admin->id);
            $this->assertAdmin($actor);
            if ($locked->status !== 'published' || $locked->claims()->where('status', 'approved')->exists()) {
                throw ValidationException::withMessages(['approved_images' => 'Laporan tidak lagi tersedia untuk publik.']);
            }
            $this->applyPhotos($locked, $actor, $approved, $main, $revision);
            $locked->save();
        });
    }

    private function applyPhotos(LostFoundItem $item, User $actor, array $approved, ?string $main, ?string $revision): void
    {
        $ids = array_column($item->gallery(false), 'id');
        if (($ids || $revision) && ! hash_equals($item->photoRevision(), (string) $revision)) {
            throw ValidationException::withMessages(['approved_images' => 'Foto sudah berubah. Muat ulang dan periksa kembali.']);
        }
        if (array_diff($approved, $ids) || ($main && ! in_array($main, $approved, true))) {
            throw ValidationException::withMessages(['approved_images' => 'Pilih foto utama dari foto yang dicentang.']);
        }
        if (! $ids) {
            return;
        }
        $media = $item->item_media;
        $before = array_column($item->gallery(), 'id');
        $now = now('UTC')->toIso8601String();
        foreach ($media['images'] as $i => $image) {
            if (in_array($image['id'], $approved, true)) {
                $media['images'][$i] += ['approved_at' => $now, 'approved_by' => $actor->id];
            } else {
                unset($media['images'][$i]['approved_by'], $media['images'][$i]['approved_at']);
            }
        }
        $media['main'] = $main ?? (array_values(array_intersect($ids, $approved))[0] ?? null);
        $item->item_media = $media;
        $after = array_column($item->gallery(), 'id');
        if ($before !== $after || $item->status === 'submitted') {
            $media['photo_history'][] = ['actor' => $actor->id, 'at' => $now, 'before' => $before, 'after' => $after];
            $item->item_media = $media;
        }
    }

    public function moderateItem(LostFoundItem $item, User $admin, string $target, ?string $reason, array $approved = [], ?string $main = null, ?string $revision = null): LostFoundItem
    {
        return DB::transaction(function () use ($item, $admin, $target, $reason, $approved, $main, $revision): LostFoundItem {
            $locked = LostFoundItem::query()->lockForUpdate()->findOrFail($item->id);
            $actor = User::query()->lockForUpdate()->findOrFail($admin->id);
            $this->assertAdmin($actor);

            if (! self::canTransitionItem($locked->status, $target)) {
                throw ValidationException::withMessages(['status' => 'Perubahan status barang tidak sesuai alur. Muat ulang halaman.']);
            }
            if ($target === 'archived' && $locked->claims()->whereIn('status', ['pending', 'approved'])->exists()) {
                throw ValidationException::withMessages(['status' => 'Selesaikan atau tinjau klaim yang masih aktif sebelum mengarsipkan barang.']);
            }

            $from = $locked->status;
            if ($target === 'published') {
                $this->applyPhotos($locked, $actor, $approved, $main, $revision);
            }
            $locked->status = $target;
            if (in_array($target, ['published', 'rejected'], true)) {
                $locked->reviewed_by_user_id = $actor->id;
                $locked->reviewed_at = now('UTC');
            }
            $locked->rejection_reason = $target === 'rejected' ? trim((string) $reason) : null;
            $locked->save();

            $history = $locked->histories()->create([
                'actor_user_id' => $actor->id,
                'from_status' => $from,
                'to_status' => $target,
                'note' => $target === 'rejected' ? trim((string) $reason) : ($target === 'archived' ? trim((string) $reason) : null),
                'changed_at' => now('UTC'),
            ]);
            InAppNotifications::record($locked->reporter_user_id, 'lost_found_item', $locked->public_id, $history->id, $target);

            return $locked;
        });
    }

    public function decideClaim(LostFoundClaim $claim, User $admin, string $target, ?string $reason): LostFoundClaim
    {
        return DB::transaction(function () use ($claim, $admin, $target, $reason): LostFoundClaim {
            $itemId = $claim->lost_found_item_id;
            $item = LostFoundItem::query()->lockForUpdate()->findOrFail($itemId);
            $locked = LostFoundClaim::query()->lockForUpdate()->findOrFail($claim->id);
            $actor = User::query()->lockForUpdate()->findOrFail($admin->id);
            $this->assertAdmin($actor);

            if ($locked->status !== 'pending' || ! in_array($target, ['approved', 'rejected'], true)) {
                throw ValidationException::withMessages(['status' => 'Klaim sudah berubah atau tidak dapat diputuskan. Muat ulang halaman.']);
            }
            if ($target === 'approved') {
                if ($item->item_type !== 'found' || $item->status !== 'published'
                    || $item->reporter_user_id === $locked->claimant_user_id
                    || $item->claims()->where('status', 'approved')->where('id', '!=', $locked->id)->exists()) {
                    throw ValidationException::withMessages(['status' => 'Barang sudah tidak tersedia untuk persetujuan klaim.']);
                }
            }

            $from = $locked->status;
            $locked->status = $target;
            $locked->reviewed_by_user_id = $actor->id;
            $locked->reviewed_at = now('UTC');
            $locked->rejection_reason = $target === 'rejected' ? trim((string) $reason) : null;
            $locked->save();
            $history = $locked->histories()->create([
                'actor_user_id' => $actor->id,
                'from_status' => $from,
                'to_status' => $target,
                'note' => $target === 'rejected' ? trim((string) $reason) : null,
                'changed_at' => now('UTC'),
            ]);

            InAppNotifications::record($locked->claimant_user_id, 'lost_found_claim', $locked->public_id, $history->id, $target);
            if ($target === 'approved') {
                InAppNotifications::record($item->reporter_user_id, 'lf_claim_owner', $item->public_id, $history->id, 'claim_approved');
            }

            return $locked;
        });
    }

    public function confirmReturn(LostFoundItem $item, User $admin, bool $confirmed, string $note): LostFoundItem
    {
        return DB::transaction(function () use ($item, $admin, $confirmed, $note): LostFoundItem {
            $locked = LostFoundItem::query()->lockForUpdate()->findOrFail($item->id);
            $actor = User::query()->lockForUpdate()->findOrFail($admin->id);
            $this->assertAdmin($actor);
            if (! $confirmed) {
                throw ValidationException::withMessages(['handover_confirmed' => 'Konfirmasi bahwa serah terima fisik benar-benar telah dilakukan.']);
            }
            if ($locked->status !== 'published') {
                throw ValidationException::withMessages(['item' => 'Barang tidak lagi berada pada status yang dapat diselesaikan.']);
            }
            $approved = $locked->claims()->where('status', 'approved')->lockForUpdate()->get();
            if ($approved->count() !== 1) {
                throw ValidationException::withMessages(['item' => 'Satu klaim harus disetujui sebelum serah terima dapat dikonfirmasi.']);
            }

            $from = $locked->status;
            $locked->status = 'resolved';
            $locked->resolved_at = now('UTC');
            $locked->resolution_note = trim($note);
            $locked->save();
            $history = $locked->histories()->create([
                'actor_user_id' => $actor->id,
                'from_status' => $from,
                'to_status' => 'resolved',
                'note' => trim($note),
                'changed_at' => now('UTC'),
            ]);

            $claim = $approved->sole();
            $fromClaim = $claim->status;
            $claim->status = 'returned';
            $claim->save();
            $claimHistory = $claim->histories()->create([
                'actor_user_id' => $actor->id,
                'from_status' => $fromClaim,
                'to_status' => 'returned',
                'note' => trim($note),
                'changed_at' => now('UTC'),
            ]);
            InAppNotifications::record($locked->reporter_user_id, 'lost_found_item', $locked->public_id, $history->id, 'resolved');
            InAppNotifications::record($claim->claimant_user_id, 'lost_found_claim', $claim->public_id, $claimHistory->id, 'returned');

            return $locked;
        });
    }

    private function assertActiveReporter(User $user): void
    {
        if (! $user->is_active || ! in_array($user->role, ['student', 'lecturer'], true)) {
            abort(403, 'Akun aktif mahasiswa atau dosen diperlukan.');
        }
    }

    private function assertAdmin(User $user): void
    {
        if (! $user->is_active || $user->role !== 'admin') {
            abort(403, 'Akses Admin diperlukan.');
        }
    }
}
