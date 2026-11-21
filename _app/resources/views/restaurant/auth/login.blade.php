@extends('auth.layout', ['role' => 'restaurant'])
@section('title', 'লগইন')
@section('content')
    @include('auth.login-form', ['role' => 'restaurant'])
@endsection