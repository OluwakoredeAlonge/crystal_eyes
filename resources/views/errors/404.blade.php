@php
    $code = 404;
    $title = 'We looked everywhere. Twice.';
    $help = 'That page is not here. It may have been moved, or the address may have a typo.';
    $joke = 'This page has vanished faster than a patient when the waiting room says ‘drops will be needed’.';
    $lines = ['4', '0 4', 'E F P', 'T O Z 4', 'L P E D 0'];
    $detail = null;
@endphp
@extends('errors.layout')
@section('actions')
    <a class="btn primary" href="{{ url('/') }}">Back to the clinic</a><button class="btn" onclick="history.length > 1 ? history.back() : location.assign('/')">Go back</button>
@endsection
