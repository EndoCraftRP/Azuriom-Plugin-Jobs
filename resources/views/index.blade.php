@extends('layouts.app')

@section('title', trans('jobs::messages.nav_title'))

@push('styles')
    <link rel="stylesheet" href="{{ plugin_asset('jobs', 'css/jobs.css') }}">
@endpush

@section('content')
    <div class="ec-jobs ec-jobs--list">
        @if($positions->isEmpty())
            <p>{{ trans('jobs::messages.no_positions') }}</p>
        @endif
        <div class="ecj-grid">
            @foreach($positions as $position)
                <article class="ecj-card">
                    <h2>
                        @if($position->icon)<i class="bi bi-{{ $position->icon }}" aria-hidden="true"></i>@endif
                        {{ $position->translatedName() }}
                    </h2>
                    <p>{{ $position->shortSummary() }}</p>
                    @if(! empty($position->keywords))
                        <p class="ecj-meta">{{ implode(', ', $position->keywords) }}</p>
                    @endif
                    @if($position->show_applications_count)
                        <p class="ecj-meta">{{ $position->applications_count }} {{ trans('jobs::messages.applications_count_label') }}</p>
                    @endif
                    @if($activeApplications->has($position->id))
                        <a class="ecj-card-action" href="{{ route('jobs.status', $activeApplications[$position->id]) }}">{{ trans('jobs::messages.form.view_mine') }}</a>
                    @elseif($position->isAcceptingApplications())
                        <a class="ecj-card-action" href="{{ route('jobs.show', $position) }}" aria-label="{{ trans('jobs::messages.apply') }} : {{ $position->translatedName() }}">{{ trans('jobs::messages.apply') }}</a>
                    @else
                        <span class="ecj-card-action ecj-card-action--closed">{{ trans('jobs::messages.closed_badge') }}</span>
                    @endif
                </article>
            @endforeach
        </div>
    </div>
@endsection
