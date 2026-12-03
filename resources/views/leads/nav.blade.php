<link rel="stylesheet" href="{{ asset('css/leads.css').'?v='.filemtime(public_path('css/leads.css')) }}">
@php
 $leadNav=request()->routeIs('leads.index','leads.show','leads.edit');
 $pipelineNav=request()->routeIs('leads.pipeline');
 $workNav=request()->routeIs('leads.work','leads.work.*');
 $listNav=request()->routeIs('leads.lists*');
 $settingsNav=request()->routeIs('leads.settings','leads.settings.*');
@endphp
@unless(request()->boolean('embed'))
@unless($leadNav || $listNav || $pipelineNav)
<nav class="lead-nav" aria-label="Lead workspace">
 <a class="button secondary" href="{{ route('leads.index') }}">Leads</a>
 @unless($workNav)<a class="button secondary {{ $pipelineNav ? 'is-active' : '' }}" href="{{ route('leads.pipeline') }}" @if($pipelineNav) aria-current="page" @endif>Pipeline</a>@endunless
</nav>
@endunless
@endunless
@if($errors->any())<div class="lead-errors" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
@if($settingsNav && isset($settings))@include('leads.stage-alert-settings')@endif
