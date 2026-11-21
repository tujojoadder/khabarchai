@extends('admin.layouts.app')
@section('title','অনুসন্ধান')
@section('page_title','অনুসন্ধান')
@section('content')
<p>নামের শুরু, সঠিক order ID বা pickup code দিয়ে খুঁজুন। প্রতি বিভাগে সর্বোচ্চ ২০টি ফল।</p>
@foreach(['কাস্টমার'=>$users,'দোকান'=>$shops,'অর্ডার'=>$orders] as $label=>$rows)<section class="panel p-3"><h3>{{ $label }}</h3>@forelse($rows as $row)<p>#{{ $row->id }} — {{ $row->name ?? $row->food_name }} {{ $row->pickup_code ?? '' }}</p>@empty<p>কোনো ফল নেই।</p>@endforelse</section>@endforeach
@endsection
