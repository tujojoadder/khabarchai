@extends('public.policies.layout')
@php($mail = 'khabarchai.support@gmail.com')

@section('title', 'ডেলিভারি পলিসি · Delivery Policy — KhabarChai')
@section('desc',
    'KhabarChai-এর ডেলিভারি পলিসি — no home delivery; book online and collect your food from the shop with
    your pickup code.')
@section('heading_bn', 'ডেলিভারি পলিসি')
@section('heading_en', 'Delivery Policy')

@section('content')
    <section class="p-row">
        <div class="p-col" lang="bn">
            <p><strong>সংক্ষেপে:</strong> বর্তমানে Khabar Chai-তে হোম ডেলিভারি নেই। বুক করা খাবার আপনাকে নির্ধারিত সময়ে
                সংশ্লিষ্ট দোকান থেকে নিজে সংগ্রহ (pickup) করতে হয়।</p>
        </div>
        <div class="p-col" lang="en">
            <p><strong>In short:</strong> Khabar Chai currently has no home delivery. You collect the booked food yourself
                (pickup) from the shop concerned within the specified time.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">১</span>সংগ্রহ পদ্ধতি (Pickup)</h2>
            <ul>
                <li>প্রতিটি অফারে দোকানের ঠিকানা ও সংগ্রহের তারিখ-সময় (শুরু ও শেষ) দেখানো থাকে।</li>
                <li>অগ্রিম পেমেন্ট সফল হলে আপনি একটি pickup code পাবেন। দোকানে এই কোড দেখিয়ে খাবার নিন।</li>
                <li>খাবার নেওয়ার সময় বাকি টাকা দোকানে পরিশোধ করুন।</li>
            </ul>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">1</span>How Pickup Works</h2>
            <ul>
                <li>Every offer shows the shop's address and the collection date and time (start and end).</li>
                <li>Once your advance payment succeeds, you will receive a pickup code. Show this code at the shop to get
                    your food.</li>
                <li>Pay the remaining amount at the shop when you collect the food.</li>
            </ul>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">২</span>সংগ্রহের সময়</h2>
            <ul>
                <li>নির্ধারিত সময়ের মধ্যে আসুন।</li>
                <li>সময়মতো না এলে অগ্রিম টাকা ফেরতযোগ্য হবে না (<a href="{{ route('policy.refund') }}">রিফান্ড পলিসি</a>
                    দেখুন)।</li>
            </ul>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">2</span>Collection Time</h2>
            <ul>
                <li>Please arrive within the specified time.</li>
                <li>If you do not arrive on time, the advance amount will not be refundable (see the <a
                        href="{{ route('policy.refund') }}">Return &amp; Refund Policy</a>).</li>
            </ul>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৩</span>ডেলিভারি চার্জ</h2>
            <p>যেহেতু ডেলিভারি নেই, তাই ডেলিভারি চার্জও নেই। চেকআউটে শুধু অগ্রিম টাকা, বাকি টাকা এবং প্রযোজ্য অন্য কোনো
                charge থাকলে তা বুকিংয়ের আগেই স্পষ্ট দেখানো হয়।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">3</span>Delivery Charge</h2>
            <p>Since there is no delivery, there is no delivery charge either. At checkout, only the advance amount, the
                remaining amount and any other applicable charge are shown clearly before you book.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৪</span>আপনার হয়ে অন্য কেউ খাবার নিলে</h2>
            <p>pickup code ও অর্ডারের তথ্য জানা থাকলে আপনার পরিচিত কেউ আপনার হয়ে খাবার নিতে পারেন। কোড অন্য কারও সঙ্গে
                শেয়ার করার দায় আপনার।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">4</span>Someone Else Collecting for You</h2>
            <p>If someone you know has the pickup code and order details, they can collect the food on your behalf. You are
                responsible for sharing the code with anyone else.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৫</span>দোকানের সমস্যা</h2>
            <p>দোকান বন্ধ থাকলে বা খাবার দিতে না পারলে আমাদের জানান। আমরা দোকানের সঙ্গে যোগাযোগ করে সমাধানের চেষ্টা করব।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">5</span>Problems at the Shop</h2>
            <p>If the shop is closed or cannot provide the food, let us know. We will contact the shop and try to resolve
                it.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৬</span>ভবিষ্যতে ডেলিভারি</h2>
            <p>ভবিষ্যতে ডেলিভারি চালু হলে এই পেজে এলাকা, সময় ও চার্জসহ বিস্তারিত হালনাগাদ করা হবে।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">6</span>Delivery in the Future</h2>
            <p>If delivery is introduced in the future, details including areas, times and charges will be updated on this
                page.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৭</span>যোগাযোগ</h2>
            <p>ইমেইল: <a href="mailto:{{ $mail }}">{{ $mail }}</a></p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">7</span>Contact</h2>
            <p>Email: <a href="mailto:{{ $mail }}">{{ $mail }}</a></p>
        </div>
    </section>
@endsection
