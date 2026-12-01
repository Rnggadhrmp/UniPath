@props(['title', 'description' => null])

<header {{ $attributes->class('admin-heading') }}>
    <h1>{{ $title }}</h1>
    @if ($description)
        <p>{{ $description }}</p>
    @endif
    {{ $slot }}
</header>
