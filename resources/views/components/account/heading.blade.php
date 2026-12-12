@props(['title', 'description' => null])
<header class="account-heading">
    <h1>{{ $title }}</h1>
    @if($description)<p>{{ $description }}</p>@endif
</header>
