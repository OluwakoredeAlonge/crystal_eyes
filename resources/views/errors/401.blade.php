@php
    $code = 401;
    $title = 'Please sign in first';
    $help = 'We can only examine patients (and pages) we have been introduced to.';
    $joke = 'We would check your ID, but all we can see is a blurry shape at the door.';
    $lines = ['E', 'FP', 'TOZ', 'LPED', 'PECFD'];
    $detail = null;
@endphp
@extends('errors.layout')
@section('actions')
    <a class="btn primary" href="{{ route('login') }}">Sign in</a>
@endsection
