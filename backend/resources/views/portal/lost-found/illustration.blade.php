@php($label = \App\Models\LostFoundItem::CATEGORIES[$category] ?? 'Lainnya')
<span class="lf-scene" aria-hidden="true">
    <i></i>
    <img src="{{ asset('branding/lost-found/'.strtolower($label).'.svg') }}" alt="">
    @isset($secondary)
        <img src="{{ asset('branding/lost-found/'.$secondary.'.svg') }}" alt="">
    @endisset
</span>
