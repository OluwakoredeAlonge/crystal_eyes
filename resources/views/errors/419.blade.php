@php
    $code = 419;
    $title = 'This page blinked for too long';
    $help = 'It stayed open so long that it fell asleep. Nothing you did was lost. Refresh the page to continue.';
    $joke = 'Even the steadiest gaze needs a blink. Yours lasted a couple of hours.';
    $lines = ['Z', 'ZZ', 'ZZZ', 'Z Z Z Z', 'Z Z Z Z Z'];
    $detail = null;
@endphp
@extends('errors.layout')
@section('actions')
    <button class="btn primary" onclick="location.reload()">Refresh this page</button><a class="btn" href="{{ route('login') }}">Go to sign in</a>
@endsection
