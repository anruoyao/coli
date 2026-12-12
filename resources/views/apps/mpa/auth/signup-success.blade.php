@extends('authLayout::index')

@section('accountRedesign', '1')

@section('pageContent')
    <div class="block">
        @livewire('user.auth.signup-success', ['confirmationData' => $confirmationData])
    </div>
@endsection
