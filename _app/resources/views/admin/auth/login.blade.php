@extends('auth.layout', ['role' => 'admin'])
@section('title', 'লগইন')
@section('content')
    @include('auth.login-form', ['role' => 'admin'])
@endsection