@extends('user.layouts.app')

@section('title', 'লোকেশন সিলেক্ট করুন — KhabarChai')

@push('styles')
    <style>
        body {
            padding-top: 0;
            padding-bottom: 0;
        }

        .top-navbar,
        .bottom-nav {
            display: none !important;
        }
    </style>
@endpush

@section('content')
    @include('user.partials.location-picker', ['forced' => true])
@endsection
