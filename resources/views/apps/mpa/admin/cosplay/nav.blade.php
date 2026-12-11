<nav class="flex flex-wrap gap-4 mb-6 text-par-m text-brand-900" aria-label="{{ __('admin/cosplay.title') }}">
    <a href="{{ route('admin.cosplay.characters.index') }}" @if(request()->routeIs('admin.cosplay.characters.*')) aria-current="page" class="font-bold underline" @endif>{{ __('admin/cosplay.characters') }}</a>
    <a href="{{ route('admin.cosplay.series.index') }}" @if(request()->routeIs('admin.cosplay.series.*')) aria-current="page" class="font-bold underline" @endif>{{ __('admin/cosplay.series') }}</a>
    <a href="{{ route('admin.cosplay.works') }}">{{ __('admin/cosplay.works') }}</a>
    <a href="{{ route('admin.cosplay.audit') }}">{{ __('admin/cosplay.audit') }}</a>
</nav>
@if($errors->any())
    <ul class="mb-5 rounded-xl border border-red-900 p-4 text-red-900" role="alert">
        @foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach
    </ul>
@endif
