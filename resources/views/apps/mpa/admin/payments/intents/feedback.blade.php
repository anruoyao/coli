@if (session('payment_status'))
    <p class="my-3" role="status">{{ session('payment_status') }}</p>
@endif
@if ($errors->any())
    <ul class="my-3" role="alert">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
