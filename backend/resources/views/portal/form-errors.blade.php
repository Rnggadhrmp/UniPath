<div class="portal-report-error" role="alert" tabindex="-1" aria-labelledby="form-kendala" data-portal-form-error>
    <p id="form-kendala"><strong>{{ $heading }}</strong></p>
    @if ($error)
        <p>{{ $error }}</p>
    @endif
    @foreach ($generalErrors as $message)
        <p>{{ $message }}</p>
    @endforeach
    @if ($issues->hasAny(array_keys($fields)))
        <ul>
            @foreach (array_keys($fields) as $name)
                @if ($issues->has($name))
                    <li><a href="#{{ $prefix }}{{ $name }}">{{ $issues->first($name) }}</a></li>
                @endif
            @endforeach
        </ul>
    @endif
</div>
