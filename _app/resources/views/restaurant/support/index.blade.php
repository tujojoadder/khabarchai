@extends('restaurant.layouts.app')
@section('title','সাপোর্ট')
@section('topbar')<div><h5>সাপোর্ট</h5><div class="sub">আপনার সমস্যার সমাধান, এখানেই</div></div>@endsection
@section('mobile_brand')<div class="brand">সাপোর্ট<small>অনুরোধ ও কথোপকথন</small></div>@endsection
@push('styles')<link rel="stylesheet" href="{{ asset('assets/css/support.css') }}?v=20261030-form-first">@endpush
@section('content')
<div class="kc-support support-simple">
    <section class="support-card" id="new-support-request" aria-labelledby="new-support-heading">
        <div class="support-card-head"><h2 class="h5 mb-0" id="new-support-heading">নতুন সমস্যা জানান</h2></div>
        <div class="support-card-body"><p class="support-muted mb-4">কী হয়েছে বিস্তারিত জানান। একই সমস্যার জন্য আগের কথোপকথনে উত্তর দিতে পারেন।</p>
        <form method="POST" action="{{ route('restaurant.support.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="support-form-grid">
                <div><label for="new-category">সমস্যার ধরন</label><select id="new-category" name="category" class="form-select @error('category') is-invalid @enderror" required><option value="">বেছে নিন</option>@foreach($categories as $key=>$label)<option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>@endforeach</select>@error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div><label for="new-order-ref">অর্ডারের পিকআপ কোড <span class="support-muted">(থাকলে)</span></label><input id="new-order-ref" type="text" name="order_ref" class="form-control" maxlength="50" value="{{ old('order_ref') }}" placeholder="যেমন: KC-AB23">@error('order_ref')<p class="text-danger small">{{ $message }}</p>@enderror</div>
                <div class="support-form-wide"><label for="new-message">সমস্যার বিবরণ</label><textarea id="new-message" name="message" rows="4" minlength="10" maxlength="2000" class="form-control @error('message') is-invalid @enderror" placeholder="কী হয়েছে, কখন হয়েছে—বিস্তারিত লিখুন" required>{{ old('message') }}</textarea>@error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror<p class="support-help">১০–২০০০ অক্ষরের মধ্যে লিখুন। পাসওয়ার্ড বা OTP পাঠাবেন না।</p></div>
                <div class="support-form-wide"><label for="new-image">স্ক্রিনশট <span class="support-muted">(ঐচ্ছিক)</span></label><input id="new-image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control js-image-validate @error('image') is-invalid @enderror" data-label="স্ক্রিনশট">@error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror<p class="support-help">JPG, PNG বা WEBP · সর্বোচ্চ 5MB</p></div>
                <div class="support-form-wide support-filter-footer"><label class="support-urgent" for="urgentCheck"><input type="checkbox" name="is_urgent" value="1" id="urgentCheck" @checked(old('is_urgent'))><span>সমস্যাটি জরুরি</span></label><button type="submit" class="support-button"><i class="fa-regular fa-paper-plane" aria-hidden="true"></i> অনুরোধ পাঠান</button></div>
            </div>
        </form></div>
    </section>
    @include('shared.support-tickets',['supportRoute'=>'restaurant.support.index','role'=>'restaurant','tickets'=>$requests])
</div>
@endsection
@section('fab')@endsection
