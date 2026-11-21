@extends('admin.layouts.app')
@section('title','স্টাফ ও অনুমতি')
@section('page_title','স্টাফ ও অনুমতি')
@section('content')
<div class="panel">
 <div class="panel-header"><div><h2>স্টাফ account</h2><div class="panel-sub">প্রতিটি account কোন কাজ করতে পারবে, তা আলাদাভাবে ঠিক করুন।</div></div><a href="{{ route('admin.staff.create') }}" class="btn btn-primary">+ নতুন স্টাফ</a></div>
 <div class="p-3"><form method="GET" class="d-flex gap-2"><label class="visually-hidden" for="staffSearch">স্টাফ খুঁজুন</label><input class="form-control" id="staffSearch" name="q" value="{{ $q }}" maxlength="120" placeholder="নাম বা ইমেইল দিয়ে খুঁজুন"><button class="btn btn-light-soft">খুঁজুন</button></form></div>
 <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>স্টাফ</th><th>অনুমতি</th><th>অবস্থা</th><th>পরিচালনা</th></tr></thead><tbody>@forelse($staff as $person)<tr><td><b>{{ $person->name }}</b><small class="d-block text-muted">{{ $person->email }}</small></td><td>{{ count($person->permissions ?? []) }}টি অনুমতি</td><td><span class="status-badge {{ $person->is_active ? 'status-success' : 'status-danger' }}">{{ $person->is_active ? 'সক্রিয়' : 'বন্ধ' }}</span></td><td><div class="d-flex flex-wrap gap-2"><a class="btn btn-sm btn-light-soft" href="{{ route('admin.staff.edit',$person) }}">তথ্য ও access বদলান</a><form method="POST" action="{{ route('admin.staff.destroy',$person) }}" onsubmit="return confirm('এই staff account সরাবেন?');">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">সরান</button></form></div></td></tr>@empty<tr><td colspan="4" class="text-center text-muted p-4">কোনো স্টাফ পাওয়া যায়নি।</td></tr>@endforelse</tbody></table></div>
 <div class="p-3">{{ $staff->links() }}<p class="small text-muted mb-0">আগের পূর্ণ-access অ্যাডমিন account অক্ষুণ্ণ আছে। এখানে নতুন restricted staff পরিচালনা করা হয়।</p></div>
</div>
@endsection
