@php($embedded = request()->boolean('embed'))
<nav class="access-shortcuts" aria-label="Notification tools">
    <a class="button {{ request()->routeIs('notifications.index') ? 'primary' : 'secondary' }}" href="{{ route('notifications.index', $embedded ? ['embed' => 1] : []) }}">Current Notification</a>
    @if(auth()->user()->isAdmin())<a class="button {{ request()->routeIs('broadcasts.compose') ? 'primary' : 'secondary' }}" href="{{ route('broadcasts.compose', $embedded ? ['embed' => 1] : []) }}">Send notification</a><a class="button {{ request()->routeIs('broadcasts.index') ? 'primary' : 'secondary' }}" href="{{ route('broadcasts.index', $embedded ? ['embed' => 1] : []) }}">Sent notifications</a>@endif
</nav>
