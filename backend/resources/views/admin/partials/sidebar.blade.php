@php
    $admin = auth('admin')->user();
    $adminName = $admin?->name ?: $admin?->login_id;
    $initials = collect(preg_split('/\s+/u', trim($adminName ?? ''), -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp

<div class="admin-sidebar-content">
    <div class="admin-profile">
        <a href="{{ route('admin.dashboard') }}" class="admin-rail-brand">@include('admin.partials.wordmark')</a>
        <div class="admin-profile-account">
            <span class="admin-avatar" aria-hidden="true">{{ $initials ?: 'U' }}</span>
            <div class="min-w-0">
                <p class="admin-profile-name">{{ $adminName }}</p>
                @if ($admin?->login_id && $admin->login_id !== $adminName)
                    <p class="admin-profile-id">{{ $admin->login_id }}</p>
                @endif
            </div>
        </div>
    </div>

    @include('admin.partials.navigation')

    <div class="admin-sidebar-footer">
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="admin-logout">
                @include('admin.partials.icon', ['name' => 'logout'])
                <span>Keluar</span>
            </button>
        </form>
        <p class="admin-sidebar-org">Fakultas Teknik · UNP</p>
    </div>
</div>
