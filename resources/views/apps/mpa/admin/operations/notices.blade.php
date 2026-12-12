@if(session('admin_notice'))
    <p role="status" data-admin-glass="notice" class="rounded-xl border border-bord-sc bg-bg-pr p-4 mb-4">{{ session('admin_notice') }}</p>
@endif
@if($errors->any())
    <ul role="alert" class="rounded-xl border border-bord-sc bg-bg-pr p-4 mb-4">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
@endif
