@extends('admin.layouts.app')
@section('title','আমার প্রোফাইল')
@section('page_title','আমার প্রোফাইল')
@section('content')
<div class="panel p-4">@if(session('success'))<p>{{ session('success') }}</p>@endif @foreach($errors->all() as $e)<p class="text-danger">{{ $e }}</p>@endforeach
<form method="POST" action="{{ route('admin.profile.update') }}">@csrf @method('PUT')
<label>নাম</label><input class="form-control" name="name" value="{{ old('name',$admin->name) }}" required><label>ইমেইল</label><input class="form-control" type="email" name="email" value="{{ old('email',$admin->email) }}" required><label>বর্তমান পাসওয়ার্ড</label><input class="form-control" type="password" name="current_password" required><label>নতুন পাসওয়ার্ড (ঐচ্ছিক)</label><input class="form-control" type="password" name="password" minlength="12"><label>আবার নতুন পাসওয়ার্ড</label><input class="form-control" type="password" name="password_confirmation"><button class="btn btn-primary mt-3">সংরক্ষণ করুন</button></form></div>
@endsection
