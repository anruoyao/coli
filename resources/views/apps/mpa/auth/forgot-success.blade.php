@extends('authLayout::index')

@section('accountRedesign', '1')

@section('pageContent')
    <div class="block">
        @livewire('user.auth.forgot-success', ['confirmationData' => $confirmationData])
    </div>
@endsection
