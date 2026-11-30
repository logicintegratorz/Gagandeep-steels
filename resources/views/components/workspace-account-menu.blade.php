@php
    $accountParts = preg_split('/\s+/', trim((string) auth()->user()->name), -1, PREG_SPLIT_NO_EMPTY);
    $accountInitials = mb_strtoupper(mb_substr($accountParts[0] ?? 'U', 0, 1) . (count($accountParts) > 1 ? mb_substr($accountParts[array_key_last($accountParts)], 0, 1) : ''));
@endphp
<div class="workspace-global-account">
    <x-notification-bell/>
    <details class="workspace-account-details">
        <summary aria-label="Open account menu">
            <span class="workspace-global-avatar" aria-hidden="true">
                @if(auth()->user()->avatar_url)
                    <img src="{{ auth()->user()->avatar_url }}" alt="">
                @else
                    {{ $accountInitials }}
                @endif
            </span>
        </summary>
        <div class="workspace-account-menu">
            <strong>{{ auth()->user()->name }}<small>{{ auth()->user()->role->name }}</small></strong>
            <a href="{{ route('account.index') }}">My account</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
        </div>
    </details>
</div>
