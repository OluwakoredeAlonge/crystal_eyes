@php
    $code = 500;
    $title = 'Our server is seeing double';
    $help = 'Something went wrong on our side. It is not you. The problem has been noted.';
    $joke = 'We have sent the server for an urgent eye test. It insists it saw everything clearly.';
    $lines = ['E', 'R R', 'O R O', 'E R R O', 'E R R O R'];
    $detail = null;
@endphp
@extends('errors.layout')
@section('actions')
    <button class="btn primary" onclick="location.reload()">Try again</button><a class="btn" href="{{ url('/') }}">Back to the clinic</a>
@endsection
