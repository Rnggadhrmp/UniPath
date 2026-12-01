<nav aria-label="Jejak navigasi">
    <ol class="admin-breadcrumb">
        @foreach ($crumbs as [$label, $url])
            <li><a class="admin-link" href="{{ $url }}">{{ $label }}</a></li>
            <li aria-hidden="true">/</li>
        @endforeach
        <li aria-current="page">{{ $current }}</li>
    </ol>
</nav>
