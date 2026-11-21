@extends('restaurant.layouts.app')

@section('title', 'ট্রেড লাইসেন্স ও ডকুমেন্ট')

@section('topbar')
    <div>
        <h5 class="mb-0">ট্রেড লাইসেন্স ও ডকুমেন্ট</h5>
    </div>
@endsection

@section('mobile_brand')
    <a href="/restaurant/settings" class="text-dark"><i class="fa-solid fa-arrow-left"></i></a>
    <div class="brand mb-0">ডকুমেন্ট</div>
@endsection

@section('content')

    <a href="/restaurant/settings" class="rest-back-link d-none d-lg-inline-flex"><i
            class="fa-solid fa-arrow-left"></i>প্রোফাইলে ফিরে যান</a>

    @php
        $allVerified =
            $allVerified ?? collect($documents ?? [])->every(fn($d) => ($d['status'] ?? 'approved') === 'approved');
    @endphp

    @if ($allVerified ?? true)
        <div class="rest-card d-flex align-items-center gap-3">
            <div class="file-icon" style="background:var(--success-light);color:var(--success);"><i
                    class="fa-solid fa-circle-check"></i></div>
            <div>
                <div class="fw-semibold">যাচাইকরণ সম্পন্ন</div>
                <div class="small text-muted">আপনার সব ডকুমেন্ট অনুমোদিত হয়েছে — কোনো পদক্ষেপ প্রয়োজন নেই।</div>
            </div>
        </div>
    @else
        <div class="rest-card d-flex align-items-center gap-3">
            <div class="file-icon" style="background:var(--accent-light);color:#a9761c;"><i
                    class="fa-solid fa-triangle-exclamation"></i></div>
            <div>
                <div class="fw-semibold">পর্যালোচনাধীন</div>
                <div class="small text-muted">এক বা একাধিক ডকুমেন্ট এখনো অনুমোদনের অপেক্ষায় আছে।</div>
            </div>
        </div>
    @endif

    <div class="rest-card">
        <h6 class="mb-3">আপলোড করা ডকুমেন্ট</h6>

        @php
            $documents = $documents ?? [
                [
                    'icon' => 'fa-file-contract',
                    'title' => 'ট্রেড লাইসেন্স',
                    'meta' => 'TL-2026-004789 · মেয়াদ: 31 ডিসেম্বর, 2026',
                    'status' => 'approved',
                    'upload_url' => null,
                ],
                [
                    'icon' => 'fa-id-card',
                    'title' => 'মালিকের জাতীয় পরিচয়পত্র (NID)',
                    'meta' => 'আপলোড: 12 জানুয়ারি, 2026',
                    'status' => 'approved',
                    'upload_url' => null,
                ],
                [
                    'icon' => 'fa-certificate',
                    'title' => 'খাদ্য নিরাপত্তা সার্টিফিকেট',
                    'meta' => 'আপলোড: 12 জানুয়ারি, 2026',
                    'status' => 'approved',
                    'upload_url' => null,
                ],
                [
                    'icon' => 'fa-file-circle-plus',
                    'title' => 'VAT নিবন্ধন সার্টিফিকেট',
                    'meta' => 'এখনো আপলোড করা হয়নি (ঐচ্ছিক)',
                    'status' => 'missing',
                    'upload_url' => '/restaurant/documents/upload?doc=vat',
                ],
            ];
        @endphp

        @foreach ($documents as $doc)
            <div class="rest-doc-row">
                <div class="file-icon"
                    @if (($doc['status'] ?? 'approved') === 'missing') style="background:var(--accent-light);color:#a9761c;" @endif>
                    <i class="fa-solid {{ $doc['icon'] }}"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="fw-semibold">{{ $doc['title'] }}</div>
                    <div class="small text-muted">{{ $doc['meta'] }}</div>
                </div>

                @switch($doc['status'] ?? 'approved')
                    @case('approved')
                        <span class="badge badge-active px-2 py-1">অনুমোদিত</span>
                    @break

                    @case('pending')
                        <span class="badge badge-pending px-2 py-1">পর্যালোচনাধীন</span>
                    @break

                    @case('rejected')
                        <span class="badge bg-danger px-2 py-1">প্রত্যাখ্যাত</span>
                    @break

                    @default
                        <a href="{{ $doc['upload_url'] ?? '/restaurant/documents/upload' }}" class="btn  btn-rest-outline">আপলোড</a>
                @endswitch
            </div>
        @endforeach
    </div>

    <a href="/restaurant/documents/upload" class="btn btn-rest-outline w-100 py-2 mb-3"><i
            class="fa-solid fa-plus me-2"></i>নতুন ডকুমেন্ট যোগ করুন</a>

@endsection

@push('scripts')
    @if (session('status'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                restToast(@json(session('status')));
            });
        </script>
    @endif
@endpush
