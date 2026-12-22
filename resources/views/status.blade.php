@extends('layouts.app')

@section('title', trans('jobs::messages.nav_title'))

@push('styles')
    <link rel="stylesheet" href="{{ plugin_asset('jobs', 'css/jobs.css') }}">
@endpush

@php
    $icons = ['pending' => 'hourglass-split', 'reviewing' => 'search', 'accepted' => 'check-circle', 'refused' => 'x-circle'];
@endphp

@section('content')
    <div class="ec-jobs ec-jobs--page ec-jobs--status">
        <div class="ecj-back">
            <a href="{{ route('jobs.index') }}" data-text="{{ trans('jobs::messages.form.back') }}" class="btn-theme-second ecj-button">{{ trans('jobs::messages.form.back') }}</a>
        </div>

        <section class="ecj-block">
            <div class="ecj-status">
                <h2 class="ecj-title">{{ $application->position->translatedName() }}</h2>
                <p class="ecj-state ecj-state--{{ $application->status }}"><i class="bi bi-{{ $icons[$application->status] ?? 'info-circle' }}" aria-hidden="true"></i> {{ $application->statusLabel() }}</p>
            </div>
            <p class="ecj-hint">{{ trans('jobs::messages.form.sent_at', ['date' => format_date($application->created_at, true)]) }}</p>
            @if($application->isActive())
                <form action="{{ route('jobs.cancel', $application) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" data-text="{{ trans('jobs::messages.cancel_application') }}" class="btn-theme-second ecj-button ecj-button--small">{{ trans('jobs::messages.cancel_application') }}</button>
                </form>
            @endif
        </section>

        @if($application->public_note)
            <section class="ecj-block ecj-answer">
                <h2 class="ecj-title">{{ trans('jobs::messages.public_note') }}</h2>
                <p>{{ $application->public_note }}</p>
            </section>
        @endif

        <h2 class="ecj-title">{{ trans('jobs::messages.answers_title') }}</h2>

        @foreach($application->position->fields->where('type', '!=', 'html') as $field)
            @php
                $answer = data_get($application->answers, $field->id);
            @endphp
            <section class="ecj-block ecj-answer">
                <h3>{{ $field->label }}</h3>
                @if(is_array($answer) && $answer !== [])
                    <div class="ecj-attachments">
                        @foreach($answer as $index => $item)
                            @php
                                $isFile = $item['type'] === 'file';
                                $url = $isFile ? route('jobs.attachments.download', [$application, basename($item['path'])]) : ($item['value'] ?? '');
                                $name = $isFile ? $item['name'] : $url;
                                $isWeb = $isFile || Str::startsWith(Str::lower($url), ['http://', 'https://']);
                                $isImage = $isFile
                                    ? in_array(strtolower(pathinfo($item['path'], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)
                                    : (bool) preg_match('/\.(jpg|jpeg|png|webp|gif|svg)$/i', $url);
                                $youtube = ! $isFile && preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match) ? $match[1] : null;
                            @endphp
                            <div class="ecj-attachment">
                                @if($youtube)
                                    <iframe class="ecj-preview" src="https://www.youtube.com/embed/{{ $youtube }}" title="{{ $name }}" allowfullscreen></iframe>
                                @elseif($isImage && $isWeb)
                                    <img class="ecj-preview" src="{{ $url }}" alt="{{ $name }}" loading="lazy">
                                @else
                                    <span class="ecj-preview"><i class="bi bi-{{ $isFile ? 'file-earmark-text' : 'link-45deg' }}" aria-hidden="true"></i></span>
                                @endif
                                <div class="ecj-attachment-name" title="{{ $name }}">{{ $name }}</div>
                                @if($isFile)
                                    <a data-text="{{ trans('jobs::messages.download') }}" class="btn-theme-second ecj-button ecj-button--small" href="{{ $url }}">{{ trans('jobs::messages.download') }}</a>
                                @elseif($isWeb)
                                    <a data-text="{{ trans('jobs::messages.open_link') }}" class="btn-theme-second ecj-button ecj-button--small" href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ trans('jobs::messages.open_link') }}</a>
                                @endif
                                @can('jobs.applications')
                                    <form action="{{ route('jobs.attachments.delete', [$application, $field->id, $index]) }}" method="POST" onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ trans('jobs::messages.confirm_delete_attachment') }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" data-text="{{ trans('messages.actions.delete') }}" class="btn-theme-second ecj-button ecj-button--small w-100">{{ trans('messages.actions.delete') }}</button>
                                    </form>
                                @endcan
                            </div>
                        @endforeach
                    </div>
                @else
                    <p>{{ filled($answer) ? $answer : '-' }}</p>
                @endif
            </section>
        @endforeach
    </div>
@endsection
