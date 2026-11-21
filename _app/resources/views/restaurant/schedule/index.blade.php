@extends('restaurant.layouts.app')
@section('title','সময়সূচি')
@section('content')
<div class="rest-card"><h3>দোকানের সময়সূচি</h3>
@foreach($errors->all() as $e)<p class="text-danger">{{ $e }}</p>@endforeach
@if(session('success'))<p class="text-success">{{ session('success') }}</p>@endif
<form method="POST" action="{{ route('restaurant.schedule.update') }}">@csrf @method('PUT')
<input type="hidden" name="accepting_orders" value="0"><label><input type="checkbox" name="accepting_orders" value="1" @checked(old('accepting_orders',$shop->accepting_orders))> নতুন অর্ডার গ্রহণ করুন</label>
<p>বন্ধ করলে নতুন checkout বন্ধ হবে; আগে পরিশোধিত অর্ডারের pickup চলবে। নিচের সময় একই দিনের জন্য।</p>
@foreach(['রবিবার','সোমবার','মঙ্গলবার','বুধবার','বৃহস্পতিবার','শুক্রবার','শনিবার'] as $day=>$label)
@php($entry=old('days.'.$day,($shop->weekly_schedule[$day] ?? ['enabled'=>true,'open'=>'09:00','close'=>'23:59'])))
<div class="row mb-3"><div class="col-4"><input type="hidden" name="days[{{ $day }}][enabled]" value="0"><label><input type="checkbox" name="days[{{ $day }}][enabled]" value="1" @checked($entry['enabled'])> {{ $label }}</label></div><div class="col-4"><input aria-label="খোলার সময়" class="form-control" type="time" name="days[{{ $day }}][open]" value="{{ $entry['open'] }}" required></div><div class="col-4"><input aria-label="বন্ধের সময়" class="form-control" type="time" name="days[{{ $day }}][close]" value="{{ $entry['close'] }}" required></div></div>
@endforeach
<label>নতুন লিস্টিংয়ের প্রস্তাবিত pickup শুরু</label><input class="form-control" type="time" name="default_pickup_start" value="{{ old('default_pickup_start',substr($shop->default_pickup_start ?? '19:00',0,5)) }}" required>
<label>প্রস্তাবিত pickup শেষ</label><input class="form-control" type="time" name="default_pickup_end" value="{{ old('default_pickup_end',substr($shop->default_pickup_end ?? '21:00',0,5)) }}" required>
<button class="btn btn-rest-primary mt-3">সংরক্ষণ করুন</button></form></div>
@endsection
