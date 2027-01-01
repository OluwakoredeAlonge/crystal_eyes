@php
    $code = 403;
    $title = 'You need a referral for this one';
    $help = 'Your account is not allowed to open this page. If you think it should be, ask the clinic owner to change your access.';
    $joke = 'Even the best eyes cannot see through a locked door. Try asking the owner for a prescription.';
    $lines = ['F', 'HZ', 'NRD', 'VHLP', 'OCKZH'];
    $detail = isset($exception) && $exception->getMessage() ? $exception->getMessage() : null;
@endphp
@extends('errors.layout')
@section('actions')
    <a class="btn primary" href="{{ url('/') }}">Back to the clinic</a><button class="btn" onclick="history.length > 1 ? history.back() : location.assign('/')">Go back</button>
@endsection
