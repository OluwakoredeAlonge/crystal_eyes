@php
    $code = $exception->getStatusCode();
    $title = 'That did not work';
    $help = 'The request could not be completed. Go back and try again.';
    $joke = 'Our receptionist says she did not see that coming either.';
    $lines = ['E', 'FP', 'TOZ', 'LPED', 'PECFD'];
    $detail = null;
@endphp
@extends('errors.layout')
@section('actions')
    <a class="btn primary" href="{{ url('/') }}">Back to the clinic</a><button class="btn" onclick="history.length > 1 ? history.back() : location.assign('/')">Go back</button>
@endsection
