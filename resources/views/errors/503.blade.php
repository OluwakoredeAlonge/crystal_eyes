@php
    $code = 503;
    $title = 'Back in a moment: pupils dilating';
    $help = 'The system is being updated. It should be back shortly. Please try again in a few minutes.';
    $joke = 'Like a good dilation, this is temporary, a bit blurry, and worth the wait.';
    $lines = ['Z', 'Z Z', 'BRB', 'S O O N', 'W A I T'];
    $detail = null;
@endphp
@extends('errors.layout')
@section('actions')
    <button class="btn primary" onclick="location.reload()">Try again</button>
@endsection
