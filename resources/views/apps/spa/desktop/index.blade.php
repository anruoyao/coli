@extends('layouts.spa.apps.desktop.index')

@section('pageContent')
    <div id="colibriplus-desktop-app"
        @if(request()->is('/', 'home'))
            data-desktop-home
            data-authenticated="{{ auth_check() ? '1' : '0' }}"
            data-home-label="{{ __('api/labels.home') }}"
            data-stories-label="{{ __('api/story.stories_title') }}"
            data-loading-label="{{ __('api/pages.loading') }}"
        @endif
    >
        @unless(config('app.hide_author_attribution'))
            @include('apps.spa.devnote')
        @endunless
    </div>
@endsection
