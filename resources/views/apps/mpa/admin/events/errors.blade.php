@if($errors->any())
    <ul class="my-3 space-y-1 text-red-700 dark:text-red-300" role="alert">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
