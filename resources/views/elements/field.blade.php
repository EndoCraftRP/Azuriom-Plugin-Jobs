@php
    $key = 'field_'.$field->id;
    $isGroup = in_array($field->type, ['checkbox', 'radio', 'date_range'], true);
    $tag = $isGroup ? 'fieldset' : 'div';
    $choices = $field->options ?? [];
    $old = old($key);
    $selected = is_array($old) ? $old : [$old];
    $max = $field->option('max') ?: ($field->type === 'textarea' ? 3000 : 500);
    $describedBy = $key.'_error';
@endphp

@if($field->type === 'html')
    <div class="ecj-field--full">{!! $field->option('html', '') !!}</div>
@else
    <{{ $tag }} id="wrap_{{ $field->id }}" data-field="{{ $field->type }}" @if($field->is_required) data-required @endif @class(['ecj-field', 'ecj-field--full' => ! in_array((int) $field->col_md, [6, 4], true), 'ecj-field--error' => $messages->isNotEmpty()])>
        @if($isGroup)
            <legend class="ecj-label">
        @else
            <label class="ecj-label" for="{{ $key }}">
        @endif
            <span data-label>{{ $field->label }}</span>@if($field->is_required)&nbsp;<span class="ecj-required" aria-hidden="true">*</span>
            @else
                <span class="ecj-optional">{{ trans('jobs::messages.form.optional') }}</span>
            @endif
        @if($isGroup)
            </legend>
        @else
            </label>
        @endif

        @if($field->type === 'textarea')
            <textarea class="ecj-input" id="{{ $key }}" name="{{ $key }}" rows="5" maxlength="{{ $max }}" aria-describedby="{{ $describedBy }}" @if($field->is_required) aria-required="true" @endif>{{ $old }}</textarea>
            <div class="ecj-counter" data-counter>{{ mb_strlen((string) $old) }} / {{ $max }}</div>
        @elseif($field->type === 'number')
            <input class="ecj-input" type="number" step="any" id="{{ $key }}" name="{{ $key }}" value="{{ $old }}" min="{{ $field->option('min') }}" max="{{ $field->option('max') }}" aria-describedby="{{ $describedBy }}" @if($field->is_required) aria-required="true" @endif>
        @elseif($field->type === 'date')
            <input class="ecj-input" type="date" id="{{ $key }}" name="{{ $key }}" value="{{ $old }}" aria-describedby="{{ $describedBy }}" @if($field->is_required) aria-required="true" @endif>
        @elseif($field->type === 'date_range')
            <div class="ecj-fields">
                @foreach(['start' => 'start_date', 'end' => 'end_date'] as $part => $text)
                    <div class="ecj-field">
                        <label class="ecj-label" for="{{ $key }}_{{ $part }}">{{ trans('jobs::messages.'.$text) }}</label>
                        <input class="ecj-input" type="date" id="{{ $key }}_{{ $part }}" name="{{ $key }}_{{ $part }}" value="{{ old($key.'_'.$part) }}" aria-describedby="{{ $describedBy }}">
                    </div>
                @endforeach
            </div>
        @elseif($field->type === 'select')
            <select class="ecj-input form-select" id="{{ $key }}" name="{{ $key }}" aria-describedby="{{ $describedBy }}" @if($field->is_required) aria-required="true" @endif>
                <option value="">{{ trans('jobs::messages.select_placeholder') }}</option>
                @foreach($choices as $choice)
                    <option value="{{ $choice }}" @selected($old === $choice)>{{ $choice }}</option>
                @endforeach
                @if($field->option('allow_other'))
                    <option value="other" @selected($old === 'other')>{{ trans('jobs::messages.other') }}</option>
                @endif
            </select>
        @elseif($field->type === 'checkbox' || $field->type === 'radio')
            <div class="ecj-choices">
                @foreach($choices as $choice)
                    <label class="ecj-choice">
                        <input type="{{ $field->type }}" name="{{ $key }}{{ $field->type === 'checkbox' ? '[]' : '' }}" value="{{ $choice }}" aria-describedby="{{ $describedBy }}" @checked(in_array($choice, $selected, true))>
                        {{ $choice }}
                    </label>
                @endforeach
                @if($field->option('allow_other'))
                    <label class="ecj-choice">
                        <input type="{{ $field->type }}" name="{{ $key }}{{ $field->type === 'checkbox' ? '[]' : '' }}" value="other" aria-describedby="{{ $describedBy }}" @checked(in_array('other', $selected, true))>
                        {{ trans('jobs::messages.other') }}
                    </label>
                @endif
            </div>
        @elseif($field->type === 'attachment')
            @php
                $maxFiles = $field->option('max_files') ?: 5;
                $maxSize = $field->option('max_size') ?: 5;
                $extensions = collect(explode(',', $field->option('allowed_extensions') ?: 'pdf,jpg,png,jpeg'))->map(fn ($extension) => strtolower(trim($extension)))->filter();
                $allowUrls = (bool) $field->option('allow_urls', true);
            @endphp
            <div class="ecj-files" data-files
                 data-max-files="{{ $maxFiles }}"
                 data-max-size="{{ $maxSize }}"
                 data-extensions="{{ $extensions->implode(',') }}"
                 data-url-name="{{ $key }}_urls[]"
                 data-urls="{{ json_encode($allowUrls ? array_values(array_filter((array) old($key.'_urls', []), 'is_string')) : []) }}"
                 data-msg-limit="{{ trans('jobs::messages.limit_reached', ['max' => $maxFiles]) }}"
                 data-msg-size="{{ trans('jobs::messages.size_limit_exceeded', ['max' => $maxSize]) }}"
                 data-msg-extension="{{ trans('jobs::messages.invalid_extension', ['extensions' => $extensions->implode(', ')]) }}"
                 data-msg-url="{{ trans('jobs::messages.invalid_url') }}"
                 data-msg-remove="{{ trans('jobs::messages.form.remove') }}">
                <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>
                <div class="ecj-files-main">
                    <input type="file" id="{{ $key }}" name="{{ $key }}_files[]" multiple accept="{{ $extensions->map(fn ($extension) => '.'.$extension)->implode(',') }}" aria-describedby="{{ $key }}_hint {{ $describedBy }}">
                    <p class="ecj-hint" id="{{ $key }}_hint">{{ trans('jobs::messages.attachment_limits', ['max_files' => $maxFiles, 'max_size' => $maxSize, 'extensions' => $extensions->implode(', ')]) }}</p>
                </div>
                @if($allowUrls)
                    <button type="button" data-text="{{ trans('jobs::messages.form.add_link') }}" class="btn-theme-second ecj-button ecj-button--small" data-link-toggle aria-expanded="false" aria-controls="{{ $key }}_link_box">{{ trans('jobs::messages.form.add_link') }}</button>
                    <div class="ecj-link-box" id="{{ $key }}_link_box" data-link-box hidden>
                        <div>
                            <label class="ecj-label" for="{{ $key }}_link">{{ trans('jobs::messages.form.link_label') }}</label>
                            <input class="ecj-input" type="url" id="{{ $key }}_link" data-link-input placeholder="https://" aria-describedby="{{ $describedBy }}">
                        </div>
                        <button type="button" data-text="{{ trans('messages.actions.add') }}" class="btn-theme-second ecj-button ecj-button--small" data-link-add>{{ trans('messages.actions.add') }}</button>
                    </div>
                @endif
                <ul class="ecj-items" data-items hidden></ul>
            </div>
        @else
            <input class="ecj-input" type="text" id="{{ $key }}" name="{{ $key }}" value="{{ $old }}" maxlength="{{ $max }}" aria-describedby="{{ $describedBy }}" @if($field->is_required) aria-required="true" @endif>
            <div class="ecj-counter" data-counter hidden></div>
        @endif

        @if($field->option('allow_other'))
            <input class="ecj-input" type="text" name="{{ $key }}_other" value="{{ old($key.'_other') }}" maxlength="255" data-other placeholder="{{ trans('jobs::messages.other_placeholder') }}" aria-label="{{ trans('jobs::messages.other_placeholder') }}">
        @endif

        <p class="ecj-error" id="{{ $describedBy }}" @if($messages->isEmpty()) hidden @endif>{{ $messages->implode(' ') }}</p>
    </{{ $tag }}>
@endif
