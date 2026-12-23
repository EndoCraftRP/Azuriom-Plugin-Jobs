@extends('layouts.app')

@section('title', $position->translatedName())

@push('styles')
    <link rel="stylesheet" href="{{ plugin_asset('jobs', 'css/jobs.css').'?v='.plugins()->findDescription('jobs')->version }}">
@endpush

@php
    $canApply = ! $activeApplication && $position->isAcceptingApplications();
@endphp

@if($canApply)
    @push('footer-scripts')
        <script src="{{ plugin_asset('jobs', 'js/application-form.js') }}" defer></script>
    @endpush
@endif

@section('content')
    <div class="ec-jobs ec-jobs--page">
        <div class="ecj-back">
            <a href="{{ route('jobs.index') }}" data-text="{{ trans('jobs::messages.form.back') }}" class="btn-theme-second ecj-button">{{ trans('jobs::messages.form.back') }}</a>
        </div>

        @if($activeApplication)
            <div class="ecj-notice">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <p>{{ trans('jobs::messages.already_applied') }} <a href="{{ route('jobs.status', $activeApplication) }}">{{ trans('jobs::messages.view_status') }}</a></p>
            </div>
        @elseif(! $canApply)
            <div class="ecj-notice">
                <i class="bi bi-lock" aria-hidden="true"></i>
                <p>{{ trans('jobs::messages.position_closed') }}</p>
            </div>
        @endif

        @if($sections = $position->descriptionSections())
            <aside class="ecj-aside">
                @foreach($sections as $section)
                    <section>
                        @if($section['title'])<h2 class="ecj-title">{{ $section['title'] }}</h2>@endif
                        {!! $section['html'] !!}
                    </section>
                @endforeach
            </aside>
        @endif

        @if($canApply)
            <form class="ecj-main" id="ecjForm" method="POST" action="{{ route('jobs.store', $position) }}" enctype="multipart/form-data" data-msg-required="{{ trans('jobs::messages.form.required_error') }}">
                @csrf

                @php
                    $fieldErrors = $position->fields->mapWithKeys(fn ($field) => [
                        $field->id => collect($errors->getMessages())
                            ->filter(fn ($messages, $key) => $key === 'field_'.$field->id || Str::startsWith($key, ['field_'.$field->id.'.', 'field_'.$field->id.'_']))
                            ->flatten()
                            ->unique(),
                    ])->filter->isNotEmpty();
                @endphp

                <div class="ecj-errors" id="ecjErrors" role="alert" tabindex="-1" @if($fieldErrors->isEmpty()) hidden @endif>
                    <p>{{ trans('jobs::messages.form.errors_title') }}</p>
                    <ul>
                        @foreach($position->fields->whereIn('id', $fieldErrors->keys()) as $field)
                            <li><a href="#wrap_{{ $field->id }}">{{ $field->label }}</a></li>
                        @endforeach
                    </ul>
                    @if($fieldErrors->isNotEmpty() && $position->fields->contains('type', 'attachment'))
                        <div class="ecj-hint mt-2">{{ trans('jobs::messages.form.files_again') }}</div>
                    @endif
                </div>

                <p class="ecj-hint">{{ trans('jobs::messages.form.required_hint') }}</p>

                @foreach($position->fieldSections() as $title => $fields)
                    <section class="ecj-block">
                        <h2 class="ecj-title">{{ $title !== '' ? $title : trans('jobs::messages.headings.form') }}</h2>
                        <div class="ecj-fields">
                            @foreach($fields as $field)
                                @include('jobs::elements.field', ['messages' => $fieldErrors[$field->id] ?? collect()])
                            @endforeach
                        </div>
                    </section>
                @endforeach

                <button type="submit" data-text="{{ trans('jobs::messages.form.submit') }}" class="btn-theme ecj-button ecj-submit">{{ trans('jobs::messages.form.submit') }}</button>
            </form>
        @endif
    </div>
@endsection
