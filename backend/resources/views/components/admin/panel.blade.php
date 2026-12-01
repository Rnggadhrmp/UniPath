@props(['title', 'headingId', 'subsection' => false])

<section {{ $attributes->class('admin-panel admin-content-panel') }} aria-labelledby="{{ $headingId }}">
    @isset($media)
        <div class="admin-panel-media">{{ $media }}</div>
    @endisset
    <header class="admin-panel-header">
        <div class="admin-panel-intro">
            @if ($subsection)
                <h3 id="{{ $headingId }}">{{ $title }}</h3>
            @else
                <h2 id="{{ $headingId }}">{{ $title }}</h2>
            @endif
            @isset($meta)
                <div class="admin-panel-meta">{{ $meta }}</div>
            @endisset
        </div>
        @isset($trailing)
            <div class="admin-panel-trailing">{{ $trailing }}</div>
        @endisset
    </header>
    {{ $slot }}
</section>
