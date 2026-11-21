@extends('restaurant.layouts.app')

@section('title', 'অর্ডার')

@php
    $money = fn($n) => '৳' . rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
    $upcomingCount = $upcomingOrders->total();
    $doneCount = $doneOrders->total();
    $noShowCount = $noShowOrders->total();
    $subText =
        $upcomingCount . 'টি পিকআপ বাকি' . ($upcomingCount ? ' · দোকানে নেওয়ার বাকি ' . $money($dueTotal) : '');
@endphp

@push('styles')
    <style>
        /* data-group = আমাদের নিজস্ব ট্যাব-গ্রুপ (পুরোনো data-status/data-filter-এর সাথে যেন না মেলে) */
        .rest-order-card[data-group="upcoming"] {
            border-left-color: var(--amber);
        }

        .rest-order-card[data-group="done"] {
            border-left-color: var(--primary);
        }

        .rest-order-card[data-group="noshow"] {
            border-left-color: var(--clay);
        }

        .rest-order-card[hidden] {
            display: none;
        }

        .rest-order-card .items .ln.muted {
            color: var(--ink-soft);
        }

        .rest-order-card .note {
            margin-top: 12px;
            padding: 9px 12px;
            border-radius: var(--radius-xs);
            background: var(--clay-tint);
            color: var(--clay);
            font-size: .8rem;
        }

        /* KC- (fixed) + 4 ta box */
        #verifyModal .code-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-bottom: 10px;
        }

        #verifyModal .code-prefix {
            height: 64px;
            padding: 0 14px;
            display: flex;
            align-items: center;
            font-size: 1.35rem;
            font-weight: 700;
            letter-spacing: .04em;
            color: var(--primary-dark);
            background: var(--primary-tint);
            border: 1px solid var(--primary-tint-2);
            border-radius: 14px;
            user-select: none;
        }

        #verifyModal .code-boxes {
            display: flex;
            gap: 8px;
        }

        #verifyModal .code-boxes input {
            width: clamp(44px, 13vw, 56px);
            height: 64px;
            padding: 0;
            text-align: center;
            font-size: 1.6rem;
            font-weight: 700;
            text-transform: uppercase;
            caret-color: var(--primary);
            border-radius: 14px;
            border: 1px solid var(--border-strong);
            color: var(--ink);
            background: var(--surface-2);
            transition: border-color .15s var(--ease), box-shadow .15s var(--ease), background .15s var(--ease), transform .15s var(--ease);
        }

        #verifyModal .code-boxes input:focus {
            outline: none;
            background: #fff;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-tint);
        }

        #verifyModal .code-boxes input.filled {
            background: #fff;
            border-color: var(--primary);
        }

        #verifyModal .code-boxes.invalid input {
            border-color: var(--clay);
            background: var(--clay-tint);
            box-shadow: none;
        }

        #verifyModal .code-boxes.shake {
            animation: codeShake .35s;
        }

        @keyframes codeShake {

            20%,
            60% {
                transform: translateX(-6px);
            }

            40%,
            80% {
                transform: translateX(6px);
            }
        }

        #verifyModal .verify-target {
            font-size: .82rem;
            font-weight: 600;
            color: var(--primary-dark);
            background: var(--primary-tint);
            border-radius: var(--radius-pill);
            padding: 5px 12px;
            display: inline-block;
            margin-bottom: 12px;
        }

        #verifyModal .verify-error {
            min-height: 20px;
            margin-bottom: 10px;
            font-size: .82rem;
            color: var(--clay);
        }
    </style>
@endpush

@section('topbar')
    <div>
        <h5>অর্ডার</h5>
        <div class="sub">{{ $subText }}</div>
    </div>
    <div class="d-flex align-items-center gap-3">
        <button type="button" class="btn  btn-rest-primary px-3 js-open-verify"><i class="fa-solid fa-qrcode me-1"></i>পিকআপ
            যাচাই</button>
        
        <a href="{{ route('restaurant.profile.index') }}"><img class="avatar-chip"
                src="{{ \App\Models\FoodListing::resolveResturantImageUrl($shop->logo_url) }}" alt="দোকানের ছবি"></a>
    </div>

@endsection

@section('mobile_brand')
    <div class="brand">অর্ডার<small>{{ $subText }}</small></div>
@endsection

@section('content')
<p class="text-muted mb-3">শুধু আজকের পিকআপের অর্ডার · {{ today()->format('d-m-Y') }}</p>

    <div class="seg" role="tablist" aria-label="অর্ডার ফিল্টার" data-orders-tabs>
        <button type="button" class="active" data-orders-tab="upcoming">আসন্ন <span
                class="n">{{ $upcomingCount }}</span></button>
        <button type="button" data-orders-tab="done">সম্পন্ন <span class="n">{{ $doneCount }}</span></button>
        <button type="button" data-orders-tab="noshow">আসেননি <span class="n">{{ $noShowCount }}</span></button>
    </div>

    <div data-list id="orderList">

        {{-- ===== আসন্ন: পিকআপ বাকি (paid + confirmed) ===== --}}
        @foreach ($upcomingOrders as $order)
            @php $name = $order->user?->name ?? 'কাস্টমার'; @endphp
            <article class="rest-order-card" data-group="upcoming">
                <div class="head">
                    <span class="oid">#{{ $order->id }}</span>
                    <span class="badge badge-pending">পিকআপ বাকি</span>
                    <span class="countdown js-countdown" data-end="{{ $order->pickupEndsAt()->timestamp }}">
                        <i class="fa-regular fa-clock"></i>
                        <span>{{ \Carbon\Carbon::parse($order->pickup_end_time)->format('g:i A') }}-এ শেষ</span>
                    </span>
                </div>
                <div class="body">
                    <div class="cust">
                        <div class="ava">
                            <img src="{{ asset('assets/images/avater.png') }}" alt="Customer Avatar">
                        </div>
                        <div class="flex-grow-1">
                            <b>{{ $name }}</b>
                            <span>পিকআপ {{ $order->pickupWindowLabel() }}</span>
                        </div>
                    </div>
                    <div class="items">
                        <div class="ln"><span>{{ $order->food_name }} ×
                                {{ $order->quantity }}</span><span>{{ $money($order->subtotal) }}</span></div>
                        <div class="ln muted"><span>অগ্রিম পরিশোধ করেছেন</span><span>−
                                {{ $money($order->advance_amount) }}</span></div>
                        <div class="tot"><span>দোকানে নিন</span><span>{{ $money($order->due_amount) }}</span></div>
                    </div>
                    <div class="actions">
                        <button type="button" class="btn  btn-rest-primary flex-grow-1 py-2 js-open-verify"
                            data-order-id="{{ $order->id }}"
                            data-order-label="#{{ $order->id }} · {{ $name }}">
                            <i class="fa-solid fa-qrcode me-1"></i>পিকআপ কোড যাচাই
                        </button>
                    </div>
                </div>
            </article>
        @endforeach

        {{-- ===== সম্পন্ন: collected ===== --}}
        @foreach ($doneOrders as $order)
            @php $name = $order->user?->name ?? 'কাস্টমার'; @endphp
            <article class="rest-order-card" data-group="done" hidden>
                <div class="head">
                    <span class="oid">#{{ $order->id }}</span>
                    <span class="badge badge-completed">সম্পন্ন</span>
                    <span class="countdown done"><i class="fa-solid fa-check"></i>
                        {{ $order->collected_at?->format('g:i A') }}-এ নেওয়া হয়েছে</span>
                </div>
                <div class="body">
                    <div class="cust">
                        <div class="ava">
                            <img src="{{ asset('assets/images/avater.png') }}" alt="Customer Avatar">
                        </div>
                        <div class="flex-grow-1">
                            <b>{{ $name }}</b>
                            <span>পিকআপ {{ $order->pickupWindowLabel() }}</span>
                        </div>
                    </div>
                    <div class="items">
                        <div class="ln"><span>{{ $order->food_name }} ×
                                {{ $order->quantity }}</span><span>{{ $money($order->subtotal) }}</span></div>
                        <div class="tot"><span>দোকানে নেওয়া</span><span>{{ $money($order->due_amount) }}</span></div>
                    </div>
                </div>
            </article>
        @endforeach

        {{-- ===== আসেননি: no_show (paid, কিন্তু কেউ নিতে আসেনি) ===== --}}
        @foreach ($noShowOrders as $order)
            @php $name = $order->user?->name ?? 'কাস্টমার'; @endphp
            <article class="rest-order-card" data-group="noshow" hidden>
                <div class="head">
                    <span class="oid">#{{ $order->id }}</span>
                    <span class="badge badge-cancelled">আসেননি</span>
                    <span class="countdown done" style="background:var(--clay-tint);color:var(--clay)"><i
                            class="fa-solid fa-xmark"></i> সময় শেষ</span>
                </div>
                <div class="body">
                    <div class="cust">
                        <div class="ava">
                            <img src="{{ asset('assets/images/avater.png') }}" alt="Customer Avatar">
                        </div>
                        <div class="flex-grow-1">
                            <b>{{ $name }}</b>
                            <span>{{ $order->food_name }} × {{ $order->quantity }} ·
                                {{ $money($order->subtotal) }}</span>
                        </div>
                    </div>
                    <div class="note">পিকআপের সময় শেষ হয়েছে, কাস্টমার নিতে আসেননি। অগ্রিম
                        {{ $money($order->advance_amount) }} ফেরত দেওয়া হয় না।</div>
                </div>
            </article>
        @endforeach

    </div>

    <div class="my-3" data-orders-pager="upcoming">{{ $upcomingOrders->appends(['tab'=>'upcoming'])->links() }}</div>
    <div class="my-3" data-orders-pager="done" hidden>{{ $doneOrders->appends(['tab'=>'done'])->links() }}</div>
    <div class="my-3" data-orders-pager="noshow" hidden>{{ $noShowOrders->appends(['tab'=>'noshow'])->links() }}</div>
    <div class="empty" data-empty hidden>
        <i class="fa-regular fa-clipboard"></i>
        <b id="emptyTitle">এখানে কোনো অর্ডার নেই</b>
        <span id="emptyText"></span>
    </div>

@endsection

@section('fab')
    <button type="button" class="rest-fab js-open-verify" aria-label="পিকআপ কোড যাচাই"><i
            class="fa-solid fa-qrcode"></i></button>
@endsection

@push('modals')
    <div class="modal fade" id="verifyModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h6 class="modal-title">পিকআপ কোড যাচাই</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="বন্ধ করুন"></button>
                </div>
                <form id="verifyForm" class="modal-body text-center pt-2 pb-4" novalidate>
                    @csrf
                    <input type="hidden" name="order_id" id="verifyOrderId">
                    <div class="rest-confirm-icon"><i class="fa-solid fa-box-open"></i></div>
                    <div class="verify-target" id="verifyTarget" hidden></div>
                    <p class="text-muted small mb-3">কাস্টমারের অ্যাপে দেখানো KC- এর পরের ৪টি অক্ষর লিখুন। পুরোনো UC-/UB- কোডও যাচাই করা যাবে।</p>
                    <input type="hidden" name="code" id="verifyCode">
                    <div class="code-row">
                        <span class="code-prefix" aria-hidden="true">KC-</span>
                        <div class="code-boxes" id="codeBoxes" role="group" aria-label="পিকআপ কোডের ৪টি অক্ষর">
                            <input type="text" maxlength="1" inputmode="text" autocapitalize="characters"
                                autocomplete="off" autocorrect="off" spellcheck="false" aria-label="কোডের ১ম অক্ষর">
                            <input type="text" maxlength="1" inputmode="text" autocapitalize="characters"
                                autocomplete="off" autocorrect="off" spellcheck="false" aria-label="কোডের ২য় অক্ষর">
                            <input type="text" maxlength="1" inputmode="text" autocapitalize="characters"
                                autocomplete="off" autocorrect="off" spellcheck="false" aria-label="কোডের ৩য় অক্ষর">
                            <input type="text" maxlength="1" inputmode="text" autocapitalize="characters"
                                autocomplete="off" autocorrect="off" spellcheck="false" aria-label="কোডের ৪র্থ অক্ষর">
                        </div>
                    </div>
                    <div class="verify-error" id="verifyError" role="alert"></div>
                    <button type="submit" class="btn btn-rest-primary w-100 py-2" id="verifySubmit">পিকআপ নিশ্চিত
                        করুন</button>
                </form>
            </div>
        </div>
    </div>
@endpush

@push('scripts')
    <script>
        (function() {
            const list = document.getElementById('orderList');
            const empty = document.querySelector('[data-empty]');
            const emptyTitle = document.getElementById('emptyTitle');
            const emptyText = document.getElementById('emptyText');
            const tabs = document.querySelector('[data-orders-tabs]');
            const emptyMsg = {
                upcoming: ['আজ আর কোনো পিকআপ বাকি নেই', 'নতুন অর্ডার এলে এখানে দেখা যাবে।'],
                done: ['এখনও কোনো অর্ডার নেওয়া হয়নি', 'কোড যাচাই করলে অর্ডার এখানে আসবে।'],
                noshow: ['কেউ নিতে আসেননি এমন অর্ডার নেই', '']
            };

            function showTab(name) {
                document.querySelectorAll('[data-orders-pager]').forEach(pager => pager.hidden = pager.dataset.ordersPager !== name);
                let visible = 0;
                list.querySelectorAll('.rest-order-card').forEach(function(card) {
                    const show = card.dataset.group === name;
                    card.hidden = !show;
                    if (show) visible++;
                });
                tabs.querySelectorAll('button').forEach(function(b) {
                    b.classList.toggle('active', b.dataset.ordersTab === name);
                });
                emptyTitle.textContent = emptyMsg[name][0];
                emptyText.textContent = emptyMsg[name][1];
                empty.hidden = visible > 0;
            }

            // capture phase: পেজের অন্য কোনো পুরোনো ফিল্টার-স্ক্রিপ্ট যেন এই ট্যাবে হস্তক্ষেপ না করে
            document.addEventListener('click', function(e) {
                const btn = e.target.closest && e.target.closest('[data-orders-tab]');
                if (!btn || !tabs.contains(btn)) return;
                e.stopPropagation();
                showTab(btn.dataset.ordersTab);
            }, true);

            const initialTab = new URLSearchParams(location.search).get('tab');
            showTab(['upcoming','done','noshow'].includes(initialTab) ? initialTab : 'upcoming');

            // ---------- Countdown (পিকআপ শেষ হতে কত বাকি) ----------
            function tick() {
                const now = Math.floor(Date.now() / 1000);
                document.querySelectorAll('.js-countdown').forEach(function(el) {
                    const left = parseInt(el.dataset.end, 10) - now;
                    const label = el.querySelector('span');
                    if (left <= 0) {
                        label.textContent = 'সময় শেষ';
                        el.classList.add('soon');
                        return;
                    }
                    const mins = Math.ceil(left / 60);
                    const h = Math.floor(mins / 60);
                    const m = mins % 60;
                    label.textContent = 'শেষ হতে ' + (h ? h + ' ঘণ্টা ' : '') + (m || !h ? m + ' মিনিট' : '');
                    el.classList.toggle('soon', mins <= 30);
                });
            }
            tick();
            setInterval(tick, 30000);

            function esc(s) {
                return String(s).replace(/[&<>"']/g, function(c) {
                    return {
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#39;'
                    } [c];
                });
            }

            // ---------- Pickup code verify (KC- + 4 box) ----------
            const modalEl = document.getElementById('verifyModal');
            const form = document.getElementById('verifyForm');
            const codeInput = document.getElementById('verifyCode');
            const orderIdInput = document.getElementById('verifyOrderId');
            const target = document.getElementById('verifyTarget');
            const errorEl = document.getElementById('verifyError');
            const submitBtn = document.getElementById('verifySubmit');
            const boxWrap = document.getElementById('codeBoxes');
            const boxes = Array.from(boxWrap.querySelectorAll('input'));

            // শুধু A-Z ও 0-9, অটো বড় হাতের
            function clean(v) {
                return String(v).toUpperCase().replace(/[^A-Z0-9]/g, '');
            }

            function setError(msg) {
                errorEl.textContent = msg || '';
                boxWrap.classList.toggle('invalid', !!msg);
                if (msg) {
                    boxWrap.classList.remove('shake');
                    void boxWrap.offsetWidth; // animation restart
                    boxWrap.classList.add('shake');
                }
            }

            function resetBoxes() {
                boxes.forEach(function(b) {
                    b.value = '';
                    b.classList.remove('filled');
                });
                setError('');
            }

            function fill(text, from) {
                const chars = clean(text).split('');
                let i = from;
                chars.forEach(function(ch) {
                    if (i < boxes.length) {
                        boxes[i].value = ch;
                        boxes[i].classList.add('filled');
                        i++;
                    }
                });
                boxes[Math.min(i, boxes.length - 1)].focus();
            }

            boxes.forEach(function(box, idx) {
                box.addEventListener('focus', function() {
                    box.select();
                });

                box.addEventListener('input', function() {
                    setError('');
                    const v = clean(box.value);
                    box.value = v.slice(-1);
                    box.classList.toggle('filled', !!box.value);
                    if (box.value && idx < boxes.length - 1) boxes[idx + 1].focus();
                });

                box.addEventListener('keydown', function(e) {
                    if (e.key === 'Backspace' && !box.value && idx > 0) {
                        e.preventDefault();
                        boxes[idx - 1].value = '';
                        boxes[idx - 1].classList.remove('filled');
                        boxes[idx - 1].focus();
                    } else if (e.key === 'ArrowLeft' && idx > 0) {
                        e.preventDefault();
                        boxes[idx - 1].focus();
                    } else if (e.key === 'ArrowRight' && idx < boxes.length - 1) {
                        e.preventDefault();
                        boxes[idx + 1].focus();
                    }
                });

                // পুরো কোড paste করলে ("KC-AB23", "UB-AB23" বা "AB23") ভেঙে বক্সে বসবে
                box.addEventListener('paste', function(e) {
                    e.preventDefault();
                    let text = clean((e.clipboardData || window.clipboardData).getData('text'));
                    if (text.length > 4 && /^(KC|UC|UB)/.test(text)) text = text.slice(2);
                    setError('');
                    fill(text, text.length >= 4 ? 0 : idx);
                });
            });

            document.addEventListener('click', function(e) {
                const btn = e.target.closest && e.target.closest('.js-open-verify');
                if (!btn) return;
                orderIdInput.value = btn.dataset.orderId || '';
                target.textContent = btn.dataset.orderLabel || '';
                target.hidden = !btn.dataset.orderLabel;
                resetBoxes();
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            });

            modalEl.addEventListener('shown.bs.modal', function() {
                boxes[0].focus();
            });

            form.addEventListener('submit', function(e) {
                e.preventDefault();

                const typed = boxes.map(function(b) {
                    return b.value;
                }).join('');

                if (typed.length < 4) {
                    setError('কোডের চারটি ঘরই পূরণ করুন।');
                    (boxes.find(function(b) {
                        return !b.value;
                    }) || boxes[0]).focus();
                    return;
                }

                codeInput.value = typed;
                submitBtn.disabled = true;

                fetch(@json(route('restaurant.order.collect')), {
                        method: 'POST',
                        body: new FormData(form),
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin'
                    })
                    .then(function(res) {
                        return res.json().catch(function() {
                            return {};
                        }).then(function(data) {
                            return {
                                ok: res.ok,
                                status: res.status,
                                data: data
                            };
                        });
                    })
                    .then(function(r) {
                        if (!r.ok) {
                            setError(r.status === 429 ?
                                'অনেকবার চেষ্টা করা হয়েছে, একটু পরে আবার চেষ্টা করুন।' :
                                (r.data.message || 'কিছু একটা ভুল হয়েছে, আবার চেষ্টা করুন।'));
                            return;
                        }
                        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                        Swal.fire({
                            icon: 'success',
                            title: 'পিকআপ নিশ্চিত হয়েছে',
                            html: esc(r.data.customer) + ' · ' + esc(r.data.food) +
                                '<br>কাস্টমারের কাছ থেকে নিন: <b>৳' + esc(r.data.due) + '</b>',
                            confirmButtonText: 'ঠিক আছে',
                            confirmButtonColor: '#1f7a4d'
                        }).then(function() {
                            window.location.reload();
                        });
                    })
                    .catch(function() {
                        setError('ইন্টারনেট সংযোগ পরীক্ষা করে আবার চেষ্টা করুন।');
                    })
                    .finally(function() {
                        submitBtn.disabled = false;
                    });
            });

        })();
    </script>
@endpush
