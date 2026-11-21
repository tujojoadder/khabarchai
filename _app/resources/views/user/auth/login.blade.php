@extends('auth.layout', ['role' => 'user'])
@section('title', 'লগইন')
@section('content')
    @include('auth.login-form', ['role' => 'user'])
@endsection