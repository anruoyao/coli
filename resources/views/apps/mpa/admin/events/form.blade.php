@extends('adminLayout::index')

@section('pageContent')
    @php
        $record = $contest ?? $event;
        $isContest = isset($contest);
        $prefix = $isContest ? 'admin.events.contests.' : 'admin.events.';
        $editable = ! $isContest || $record->status === 'draft' || ($record->status !== 'completed' && now()->lt($record->ends_at));
        $input = 'block min-h-11 w-full rounded-lg border border-bord-tr bg-input-pr px-3 py-2 text-lab-pr focus:border-brand-900';
        $fields = ['title' => 'text', 'slug' => 'text', 'starts_at' => 'datetime-local', 'ends_at' => 'datetime-local', 'cover_media_id' => 'number'];
        $fields += $isContest
            ? ['event_id' => $parentEvents->pluck('title', 'id')->all(), 'entry_deadline' => 'datetime-local', 'brief' => 'textarea', 'rules' => 'textarea',
                'judging_mode' => array_combine($record::JUDGING_MODES, array_map(fn ($mode) => __('events.'.$mode), $record::JUDGING_MODES)), 'max_entries_per_user' => 'number', 'judge_weight' => 'number']
            : ['type' => array_combine($record::TYPES, array_map(fn ($type) => __('events.'.$type), $record::TYPES)), 'location' => 'text', 'registration_url' => 'url', 'description' => 'textarea'];
        $statuses = $isContest && $editable ? array_slice($record::STATUSES, 0, -1) : $record::STATUSES;
        $fields['status'] = array_combine($statuses, array_map(fn ($status) => __('events.'.$status), $statuses));
    @endphp
    <a class="text-brand-900 hover:underline" href="{{ route('admin.events.index') }}">{{ __('events.heading') }}</a>
    <x-admin.title :titleText="$record->exists ? $record->title : __($isContest ? 'events.new_contest' : 'events.new_event')" />
    @include('admin::events.errors')
    <form method="POST" action="{{ $record->exists ? route($prefix.'update', $record) : route($prefix.'store') }}" class="admin-panel my-6">
        @csrf
        @if($record->exists)
            @method('PUT')
        @endif
        <fieldset @disabled(!$editable) class="grid gap-4 md:grid-cols-2">
            @foreach($fields as $name => $type)
                @php
                    $default = $type === 'datetime-local' ? $record->$name?->copy()->setTimezone(config('app.timezone', 'UTC'))->format('Y-m-d\TH:i') : $record->$name;
                    $value = old($name, $default);
                    $label = ['event_id' => 'parent_event', 'starts_at' => 'start', 'ends_at' => 'end', 'entry_deadline' => 'deadline', 'max_entries_per_user' => 'entry_limit_label'][$name] ?? $name;
                @endphp
                <label class="block {{ $type === 'textarea' ? 'md:col-span-2' : '' }}">
                    <span class="mb-1 block text-lab-sc">{{ __('events.'.$label) }} @if($type === 'datetime-local') ({{ config('app.timezone', 'UTC') }}) @endif</span>
                    @if(is_array($type))
                        <select name="{{ $name }}" class="{{ $input }}" required>
                            @foreach($type as $key => $option)
                                <option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $option }}</option>
                            @endforeach
                        </select>
                    @elseif($type === 'textarea')
                        <textarea name="{{ $name }}" rows="4" class="{{ $input }}">{{ $value }}</textarea>
                    @else
                        <input name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" class="{{ $input }}"
                            @required(in_array($name, ['title', 'slug', 'starts_at', 'ends_at', 'entry_deadline', 'max_entries_per_user', 'judge_weight']))>
                    @endif
                </label>
            @endforeach
            @unless($isContest)
                <label class="flex min-h-11 items-center gap-2">
                    <input type="hidden" name="is_featured" value="0">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $record->is_featured))>
                    {{ __('events.featured') }}
                </label>
            @endunless
        </fieldset>
        @if($editable)
            <div class="mt-4"><x-admin.button type="submit" variant="primary">{{ __('events.save') }}</x-admin.button></div>
        @endif
    </form>

    @if($isContest && $record->exists)
        @include('admin::events.operations')
    @endif

    @if($record->exists && $editable)
        <form method="POST" action="{{ route($prefix.'destroy', $record) }}" class="my-6 border-t border-bord-tr pt-4"
              onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ __('events.delete_confirm') }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="min-h-11 rounded-lg border border-bord-tr px-4 text-red-700 dark:text-red-300">{{ __('events.delete') }}</button>
        </form>
    @endif
@endsection
