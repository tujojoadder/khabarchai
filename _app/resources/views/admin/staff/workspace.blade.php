@extends('admin.layouts.app')
@section('title','আমার কাজ')
@section('page_title','আমার কাজ')
@section('content')
<div class="panel p-4 mb-3"><h2 class="mb-2">স্বাগতম, {{ auth('admin')->user()->name }}</h2><p class="mb-0 text-muted">আপনার জন্য নির্ধারিত কাজগুলো নিচে আছে। অন্য অংশের অনুমতি প্রয়োজন হলে মূল অ্যাডমিনকে জানান।</p></div>
<div class="row g-3">@forelse($modules as $module)<div class="col-sm-6 col-xl-4"><a class="panel p-4 d-block h-100 text-decoration-none" href="{{ route($module['route']) }}"><h3 class="h5 mb-2">{{ $module['label'] }} <span class="float-end">→</span></h3><span class="text-muted">এই অংশে কাজ করুন</span></a></div>@empty<div class="col-12"><div class="panel p-4">বর্তমানে কোনো কাজের অনুমতি নেই। মূল অ্যাডমিনের সঙ্গে যোগাযোগ করুন।</div></div>@endforelse</div>
@endsection
