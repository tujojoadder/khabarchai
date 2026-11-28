@extends('public.policies.layout')
@php($mail = 'khabarchai.support@gmail.com')

@section('title', 'গোপনীয়তা নীতি · Privacy Policy — KhabarChai')
@section('desc',
    'KhabarChai-এর গোপনীয়তা নীতি — what personal information we collect, why we collect it and how we
    protect it.')
@section('heading_bn', 'গোপনীয়তা নীতি')
@section('heading_en', 'Privacy Policy')

@section('highlights')
    <div class="pol-highlights">
        <div class="hl">
            <span class="hl-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" />
                    <path d="m5.6 5.6 12.8 12.8" />
                </svg></span>
            <b>তথ্য বিক্রি করি না</b>
            <small>We never sell your data</small>
        </div>
        <div class="hl">
            <span class="hl-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="6" width="18" height="13" rx="3" />
                    <path d="M3 10h18M7 15h3" />
                </svg></span>
            <b>কার্ড/PIN রাখি না</b>
            <small>No card details stored</small>
        </div>
        <div class="hl">
            <span class="hl-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="5" y="11" width="14" height="9" rx="2" />
                    <path d="M8 11V8a4 4 0 0 1 8 0v3" />
                </svg></span>
            <b>HTTPS ও হ্যাশ করা পাসওয়ার্ড</b>
            <small>Secure connection &amp; hashed passwords</small>
        </div>
        <div class="hl">
            <span class="hl-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="8" r="4" />
                    <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7" />
                </svg></span>
            <b>আপনার প্রোফাইল আপনার হাতে</b>
            <small>You control your profile</small>
        </div>
    </div>
@endsection

@section('content')
    <section class="p-row">
        <div class="p-col" lang="bn">
            <p>Khabar Chai আপনার ব্যক্তিগত তথ্যের গোপনীয়তাকে গুরুত্ব দেয়। এই নীতিতে বলা আছে আমরা কী তথ্য নিই, কেন নিই এবং
                কীভাবে সুরক্ষিত রাখি।</p>
        </div>
        <div class="p-col" lang="en">
            <p>Khabar Chai values the privacy of your personal information. This policy explains what information we
                collect, why we collect it and how we keep it safe.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">১</span>আমরা যে তথ্য সংগ্রহ করি</h2>
            <ul>
                <li><strong>অ্যাকাউন্টের তথ্য:</strong> নাম, ইউজারনেম, ইমেইল, মোবাইল নম্বর এবং পাসওয়ার্ড (পাসওয়ার্ড
                    এনক্রিপ্টেড/হ্যাশ করে রাখা হয়)। Google দিয়ে লগইন করলে Google থেকে আপনার নাম, ইমেইল ও অ্যাকাউন্ট আইডি
                    পাই।</li>
                <li><strong>লোকেশন:</strong> আপনার সংরক্ষিত ঠিকানা, লেবেল ও (আপনি দিলে) ভৌগোলিক অবস্থান, যাতে কাছের দোকানের
                    অফার দেখানো যায়।</li>
                <li><strong>অর্ডারের তথ্য:</strong> কী খাবার, কত টাকা, সংগ্রহের সময়, pickup code, অর্ডারের অবস্থা ও রেটিং।
                </li>
                <li><strong>পেমেন্টের তথ্য:</strong> transaction ID, পেমেন্ট মাধ্যমের ধরন (যেমন bKash/Nagad/কার্ড) ও পরিমাণ।
                    আপনার কার্ড নম্বর, PIN বা ওয়ালেটের পাসওয়ার্ড আমরা পাই না বা রাখি না।</li>
                <li><strong>নোটিফিকেশন:</strong> আপনি অনুমতি দিলে ব্রাউজার/অ্যাপ পুশ নোটিফিকেশনের জন্য প্রয়োজনীয় ডিভাইস
                    সাবস্ক্রিপশন তথ্য।</li>
                <li><strong>সাপোর্ট:</strong> আপনি যোগাযোগ করলে আপনার বার্তা ও সংযুক্ত ছবি।</li>
                <li><strong>কারিগরি তথ্য:</strong> সেশন কুকি, ব্রাউজার/ডিভাইসের ধরন ও নিরাপত্তার জন্য প্রয়োজনীয় লগ।</li>
            </ul>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">1</span>Information We Collect</h2>
            <ul>
                <li><strong>Account information:</strong> name, username, email, mobile number and password (passwords are
                    stored encrypted/hashed). If you log in with Google, we receive your name, email and account ID from
                    Google.</li>
                <li><strong>Location:</strong> your saved addresses, labels and (if you allow it) your geographic location,
                    so we can show offers from nearby shops.</li>
                <li><strong>Order information:</strong> what food, how much it cost, collection time, pickup code, order
                    status and ratings.</li>
                <li><strong>Payment information:</strong> transaction ID, type of payment method (such as bKash/Nagad/card)
                    and amount. We do not receive or keep your card number, PIN or wallet password.</li>
                <li><strong>Notifications:</strong> if you allow it, the device subscription information needed for
                    browser/app push notifications.</li>
                <li><strong>Support:</strong> your messages and attached images when you contact us.</li>
                <li><strong>Technical information:</strong> session cookies, browser/device type and logs needed for
                    security.</li>
            </ul>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">২</span>তথ্য কীভাবে ব্যবহার করি</h2>
            <ul>
                <li>অ্যাকাউন্ট চালু রাখা, লগইন ও পরিচয় যাচাই।</li>
                <li>কাছের অফার দেখানো, বুকিং ও অগ্রিম পেমেন্ট প্রক্রিয়া করা।</li>
                <li>অর্ডার নিশ্চিতকরণ, সংগ্রহের সময় মনে করানো ও গুরুত্বপূর্ণ নোটিফিকেশন পাঠানো।</li>
                <li>রিফান্ড, অভিযোগ ও সাপোর্ট সমাধান।</li>
                <li>জালিয়াতি প্রতিরোধ, নিরাপত্তা ও সেবার মান উন্নয়ন।</li>
            </ul>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">2</span>How We Use Your Information</h2>
            <ul>
                <li>Keeping your account active, login and identity verification.</li>
                <li>Showing nearby offers and processing bookings and advance payments.</li>
                <li>Order confirmation, collection time reminders and sending important notifications.</li>
                <li>Resolving refunds, complaints and support requests.</li>
                <li>Preventing fraud, maintaining security and improving service quality.</li>
            </ul>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৩</span>কার সঙ্গে তথ্য শেয়ার করি</h2>
            <ul>
                <li><strong>রেস্টুরেন্ট:</strong> আপনার অর্ডার পূরণের জন্য নাম, মোবাইল নম্বর, অর্ডারের বিবরণ ও pickup code
                    সংশ্লিষ্ট দোকান দেখতে পায়। আপনার সংরক্ষিত ঠিকানা বা অন্য অর্ডার দোকান দেখে না।</li>
                <li><strong>পেমেন্ট সেবাদাতা (যেমন পেমেন্ট গেটওয়ে, bKash, Nagad):</strong> আপনার বেছে নেওয়া পেমেন্ট
                    মাধ্যমে পেমেন্ট সম্পন্ন করতে প্রয়োজনীয় তথ্য।</li>
                <li><strong>Google:</strong> আপনি Google দিয়ে লগইন করলে।</li>
                <li><strong>আইনি প্রয়োজন:</strong> আইন বা আদালত/সরকারি কর্তৃপক্ষ বৈধভাবে চাইলে।</li>
            </ul>
            <p><strong>আমরা আপনার ব্যক্তিগত তথ্য বিক্রি করি না।</strong></p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">3</span>Who We Share Information With</h2>
            <ul>
                <li><strong>Restaurants:</strong> To fulfil your order, the shop concerned can see your name, mobile number,
                    order details and pickup code. The shop does not see your saved addresses or your other orders.</li>
                <li><strong>Payment providers (such as the payment gateway, bKash, Nagad):</strong> the information needed
                    to complete payment through the payment method you choose.</li>
                <li><strong>Google:</strong> if you log in with Google.</li>
                <li><strong>Legal requirements:</strong> when the law, a court or a government authority lawfully requires
                    it.</li>
            </ul>
            <p><strong>We do not sell your personal information.</strong></p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৪</span>তথ্যের নিরাপত্তা</h2>
            <p>পাসওয়ার্ড হ্যাশ করে রাখা, সুরক্ষিত সংযোগ (HTTPS), অ্যাক্সেস নিয়ন্ত্রণ ও অনুরোধের সীমা নির্ধারণসহ
                যুক্তিসঙ্গত নিরাপত্তা ব্যবস্থা আমরা নিই। তবে ইন্টারনেটে কোনো ব্যবস্থাই শতভাগ নিরাপদ নয়; আপনিও পাসওয়ার্ড
                গোপন রাখুন।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">4</span>Data Security</h2>
            <p>We take reasonable security measures, including storing passwords hashed, secure connections (HTTPS), access
                control and request rate limits. However, no system on the internet is 100% secure; please keep your
                password secret as well.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৫</span>তথ্য কতদিন রাখি</h2>
            <p>অ্যাকাউন্ট সক্রিয় থাকা পর্যন্ত এবং আইনি, হিসাব-নিকাশ ও বিরোধ নিষ্পত্তির প্রয়োজনে যতদিন দরকার ততদিন। পেমেন্ট
                ও লেনদেনের রেকর্ড হিসাব ও অডিটের জন্য আমরা রাখতে পারি।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">5</span>How Long We Keep Information</h2>
            <p>For as long as your account is active, and as long as needed for legal, accounting and dispute-resolution
                purposes. We may keep payment and transaction records for accounting and audit.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৬</span>আপনার অধিকার</h2>
            <ul>
                <li>প্রোফাইলের তথ্য দেখা ও হালনাগাদ করা, ঠিকানা যোগ বা পরিবর্তন করা।</li>
                <li>ব্রাউজার/ডিভাইস সেটিংস থেকে পুশ নোটিফিকেশন বন্ধ করা।</li>
            </ul>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">6</span>Your Rights</h2>
            <ul>
                <li>View and update your profile information, and add or change addresses.</li>
                <li>Turn off push notifications from your browser/device settings.</li>
            </ul>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৭</span>কুকি</h2>
            <p>লগইন সেশন ও নিরাপত্তার জন্য আমরা প্রয়োজনীয় কুকি ব্যবহার করি। ব্রাউজারে কুকি বন্ধ করলে লগইন ঠিকভাবে কাজ নাও
                করতে পারে।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">7</span>Cookies</h2>
            <p>We use essential cookies for login sessions and security. If you disable cookies in your browser, login may
                not work properly.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৮</span>শিশুদের তথ্য</h2>
            <p>এই সেবা ১৮ বছরের কম বয়সীদের জন্য নয়। অভিভাবকের অনুমতি ছাড়া কোনো শিশু তথ্য দিয়েছে জানতে পারলে আমরা তা মুছে
                ফেলব।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">8</span>Children's Information</h2>
            <p>This service is not for people under 18 years of age. If we learn that a child has provided information
                without parental permission, we will delete it.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৯</span>নীতি পরিবর্তন</h2>
            <p>এই নীতি হালনাগাদ হলে এই পেজে নতুন তারিখসহ প্রকাশ করা হবে।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">9</span>Changes to This Policy</h2>
            <p>If this policy is updated, it will be published on this page with a new date.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">১০</span>যোগাযোগ</h2>
            <p>গোপনীয়তা-সংক্রান্ত প্রশ্ন বা অনুরোধ: ইমেইল: <a href="mailto:{{ $mail }}">{{ $mail }}</a>
            </p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">10</span>Contact</h2>
            <p>For privacy-related questions or requests, email: <a
                    href="mailto:{{ $mail }}">{{ $mail }}</a></p>
        </div>
    </section>
@endsection
