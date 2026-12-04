<p class="campus-meta">
    <span class="campus-item-type @if ($item->item_type === 'found') campus-item-found @endif">
        {{ \App\Models\LostFoundItem::TYPES[$item->item_type] ?? 'Laporan barang' }}
    </span>
    <span>{{ \App\Models\LostFoundItem::CATEGORIES[$item->category] ?? 'Lainnya' }}</span>
</p>
