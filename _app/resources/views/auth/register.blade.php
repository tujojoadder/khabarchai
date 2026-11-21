@extends('user.layouts.auth')
@section('content')
<div class="container p-4"><h2>অ্যাকাউন্ট তৈরি করুন</h2>@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
<form method="POST" action="{{ route('user.register.store') }}">@csrf
@foreach(['name'=>'নাম','email'=>'ইমেইল','phone'=>'মোবাইল (ঐচ্ছিক)'] as $field=>$label)<label>{{ $label }}</label><input class="form-control" type="{{ $field==='email'?'email':'text' }}" name="{{ $field }}" value="{{ old($field) }}" @required($field!=='phone')>@endforeach
<label>পাসওয়ার্ড (অন্তত ১২ অক্ষর)</label><input class="form-control" type="password" name="password" minlength="12" required><label>আবার পাসওয়ার্ড</label><input class="form-control" type="password" name="password_confirmation" required><button class="btn btn-primary mt-3">অ্যাকাউন্ট তৈরি করুন</button></form><a href="{{ route('user.login') }}">লগইন</a></div>
@endsection
