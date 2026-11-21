@extends('admin.layouts.app')
@section('title',$staff->exists?'স্টাফের access পরিবর্তন':'নতুন স্টাফ')
@section('page_title',$staff->exists?'স্টাফের access পরিবর্তন':'নতুন স্টাফ')
@section('content')
<form method="POST" action="{{ $staff->exists ? route('admin.staff.update',$staff) : route('admin.staff.store') }}">
 @csrf @if($staff->exists) @method('PUT') @endif
 <div class="panel p-4 mb-3"><a href="{{ route('admin.staff.index') }}">← স্টাফ তালিকা</a><div class="row g-3 mt-1">
 <div class="col-md-6"><label class="form-label" for="staff-name">নাম</label><input id="staff-name" name="name" class="form-control" maxlength="120" value="{{ old('name',$staff->name) }}" required></div>
 <div class="col-md-6"><label class="form-label" for="staff-email">ইমেইল</label><input type="email" id="staff-email" name="email" class="form-control" maxlength="255" value="{{ old('email',$staff->email) }}" autocomplete="off" required></div>
 <div class="col-md-6"><label class="form-label" for="staff-password">{{ $staff->exists?'নতুন পাসওয়ার্ড (বদলাতে চাইলে)':'পাসওয়ার্ড' }}</label><input type="password" id="staff-password" name="password" class="form-control" minlength="12" maxlength="72" autocomplete="new-password" @required(!$staff->exists)><small class="text-muted">কমপক্ষে ১২ অক্ষর; সর্বোচ্চ ৭২ বাইট। নিরাপদ মাধ্যমে স্টাফকে জানান।</small></div>
 <div class="col-md-6"><label class="form-label" for="staff-confirm">পাসওয়ার্ড আবার লিখুন</label><input type="password" id="staff-confirm" name="password_confirmation" class="form-control" autocomplete="new-password" @required(!$staff->exists)></div>
 <div class="col-12"><input type="hidden" name="is_active" value="0"><label class="form-check"><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked(old('is_active',$staff->is_active))><span class="form-check-label">Account সক্রিয় রাখুন</span></label></div>
 </div></div>
 <div class="panel p-4"><h2 class="h5">কোন কাজগুলো করতে পারবে?</h2><p class="text-muted">শুধু প্রয়োজনীয় অনুমতি দিন। কোনো কাজের অনুমতি দিলে সংশ্লিষ্ট তালিকা দেখার অনুমতিও যুক্ত হবে। Staff অন্য staff তৈরি বা নিজের access বাড়াতে পারবে না।</p>
 <div class="d-flex gap-2 flex-wrap mb-4"><button type="button" class="btn btn-sm btn-light-soft" data-access-preset="restaurants">শুধু রেস্টুরেন্ট যোগ করা</button><button type="button" class="btn btn-sm btn-light-soft" data-access-preset="support">শুধু সাপোর্ট</button><button type="button" class="btn btn-sm btn-light-soft" data-access-preset="clear">সব নির্বাচন মুছুন</button></div>
 <div class="row g-3">@foreach($groups as $group)<div class="col-md-6 col-xl-4"><fieldset class="border rounded-3 p-3 h-100"><legend class="h6 float-none w-auto px-1">{{ $group['label'] }}</legend>@foreach($group['permissions'] as $key=>$label)<label class="form-check mb-2"><input type="checkbox" class="form-check-input" name="permissions[]" value="{{ $key }}" @checked(in_array($key,old('permissions',$staff->permissions??[]),true))><span class="form-check-label">{{ $label }}</span></label>@endforeach</fieldset></div>@endforeach</div>
 <div class="mt-4 d-flex gap-2"><button class="btn btn-primary" type="submit">সংরক্ষণ করুন</button><a class="btn btn-light-soft" href="{{ route('admin.staff.index') }}">বাতিল</a></div>
 </div>
</form>
@endsection
@push('scripts')
<script>
 document.querySelectorAll('[data-access-preset]').forEach(function(button){button.addEventListener('click',function(){const presets={restaurants:['restaurants.view','restaurants.create'],support:['support.view','support.reply'],clear:[]};const selected=presets[button.dataset.accessPreset]||[];document.querySelectorAll('input[name="permissions[]"]').forEach(function(input){input.checked=selected.includes(input.value);});});});
</script>
@endpush
