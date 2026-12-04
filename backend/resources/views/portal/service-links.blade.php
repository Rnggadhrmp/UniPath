<ul class="portal-service-links">
    @foreach ($links as $link)
        <li>
            <a href="{{ route($link[1]) }}">
                <div>
                    <strong>{{ $link[0] }}</strong>
                    @if (isset($link[2]))
                        <p>{{ $link[2] }}</p>
                    @endif
                </div>
                <span class="portal-service-arrow" aria-hidden="true">↗</span>
            </a>
        </li>
    @endforeach
</ul>
