@php
    $code = 429;
    $title = 'Easy there, blink first';
    $help = 'You have made a lot of requests in a short time. Wait a moment and try again.';
    $joke = 'Speed-reading the eye chart does not improve your score. Take a breath.';
    $lines = ['A', 'AA', 'AAA', 'AAAA', 'AAAAA'];
    $detail = null;
@endphp
@extends('errors.layout')
@section('actions')
    <button class="btn primary" onclick="location.reload()">Try again</button>
@endsection
