{{ \App\Models\LostFoundItem::TYPES[$item->item_type] ?? 'Laporan barang' }}
<span aria-hidden="true">·</span>
{{ \App\Models\LostFoundItem::CATEGORIES[$item->category] ?? 'Lainnya' }}
