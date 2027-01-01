@php
    $code = $exception->getStatusCode();
    $title = 'Something went wrong on our side';
    $help = 'It is not you. Please try again in a moment.';
    $joke = 'Our server needs its eyes tested. The appointment is booked.';
    $lines = ['E', 'FP', 'TOZ', 'LPED', 'PECFD'];
    $detail = null;
@endphp
@extends('errors.layout')
@section('actions')
    <button class="btn primary" onclick="location.reload()">Try again</button><a class="btn" href="{{ url('/') }}">Back to the clinic</a>
@endsection
