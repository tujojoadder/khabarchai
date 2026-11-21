@extends('restaurant.layouts.app')
@section('title','লিস্টিং সম্পাদনা')
@section('content')
<div class="rest-card"><h3>লিস্টিং সম্পাদনা</h3>@foreach($errors->all() as $e)<p class="text-danger">{{ $e }}</p>@endforeach
<form method="POST" enctype="multipart/form-data" action="{{ route('restaurant.food-listing.update',$listing) }}">@csrf @method('PUT')
@foreach(['name'=>'নাম','description'=>'বিবরণ','pickup_address'=>'পিকআপের ঠিকানা'] as $field=>$label)<label>{{ $label }}</label><input class="form-control mb-2" name="{{ $field }}" value="{{ old($field,$listing->$field) }}">@endforeach
@foreach(['quantity'=>'মোট পরিমাণ','item_quantity'=>'প্রতি অর্ডারের পরিমাণ','original_price'=>'মূল মূল্য','discounted_price'=>'ছাড়ের মূল্য'] as $field=>$label)<label>{{ $label }}</label><input type="number" step="{{ str_contains($field,'price') ? '0.01' : '1' }}" class="form-control mb-2" name="{{ $field }}" value="{{ old($field,$listing->$field) }}" required>@endforeach
<label>ক্যাটাগরি</label><select class="form-select" name="food_category_id">@foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('food_category_id',$listing->food_category_id)==$c->id)>{{ $c->name }}</option>@endforeach</select>
<label>একক</label><select class="form-select" name="item_unit_id">@foreach($units as $u)<option value="{{ $u->id }}" @selected(old('item_unit_id',$listing->item_unit_id)==$u->id)>{{ $u->name }}</option>@endforeach</select>
<label>Pickup তারিখ</label><input type="date" class="form-control" name="pickup_date" value="{{ old('pickup_date',$listing->pickup_date->format('Y-m-d')) }}" required>
@foreach(['pickup_start_time'=>'শুরু','pickup_end_time'=>'শেষ'] as $field=>$label)<label>{{ $label }}</label><input type="time" class="form-control" name="{{ $field }}" value="{{ old($field,substr($listing->$field,0,5)) }}" required>@endforeach
<label>নতুন ছবি (ঐচ্ছিক)</label><input type="file" class="form-control" accept="image/jpeg,image/png,image/webp" name="image">
<button class="btn btn-rest-primary mt-3">সংরক্ষণ করুন</button></form>
<form class="mt-4" method="POST" action="{{ route('restaurant.food-listing.destroy',$listing) }}">@csrf @method('DELETE')<button class="btn btn-outline-danger">লিস্টিং সরান</button></form></div>
@endsection
