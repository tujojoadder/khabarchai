@extends('public.policies.layout')
@php($mail = 'khabarchai.support@gmail.com')

@section('title', 'শর্তাবলী · Terms & Conditions — KhabarChai')
@section('desc',
    'KhabarChai (খাবার চাই) ব্যবহারের শর্তাবলী — Terms & Conditions for booking surplus food and collecting
    it from nearby shops.')
@section('heading_bn', 'শর্তাবলী')
@section('heading_en', 'Terms & Conditions')

@section('content')
    <section class="p-row">
        <div class="p-col" lang="bn">
            <p>Khabar Chai (খাবার চাই) একটি অনলাইন প্ল্যাটফর্ম, যেখানে কাছের রেস্টুরেন্ট ও খাবারের দোকান তাদের বাড়তি ভালো
                খাবার সাশ্রয়ী দামে অফার করে এবং গ্রাহক সেই খাবার বুক করে দোকান থেকে নিজে সংগ্রহ করেন। এই সাইট বা অ্যাপ
                ব্যবহার করলে আপনি নিচের শর্তগুলো মেনে নিচ্ছেন বলে ধরা হবে।</p>
        </div>
        <div class="p-col" lang="en">
            <p>Khabar Chai is an online platform where nearby restaurants and food shops offer their surplus good food at
                affordable prices, and customers book that food and collect it from the shop themselves. By using this site
                or app, you are deemed to have accepted the terms below.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">১</span>আমাদের ভূমিকা</h2>
            <p>Khabar Chai একটি মার্কেটপ্লেস। খাবার তৈরি, মান, উপাদান ও বিক্রির দায়িত্ব সংশ্লিষ্ট রেস্টুরেন্টের। আমরা অফার
                প্রদর্শন, বুকিং ও অগ্রিম পেমেন্ট গ্রহণের সুবিধা দিই।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">1</span>Our Role</h2>
            <p>Khabar Chai is a marketplace. The restaurant concerned is responsible for preparing the food and for its
                quality, ingredients and sale. We provide the facility to view offers, make bookings and pay the advance
                amount.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">২</span>অ্যাকাউন্ট</h2>
            <ul>
                <li>বুকিং করতে নাম, মোবাইল নম্বর ও ইমেইলসহ সঠিক তথ্য দিয়ে অ্যাকাউন্ট খুলতে হবে (বা Google দিয়ে লগইন করা
                    যাবে)।</li>
                <li>আপনার পাসওয়ার্ড গোপন রাখার দায়িত্ব আপনার। আপনার অ্যাকাউন্ট থেকে করা সব কাজ আপনার বলে গণ্য হবে।</li>
                <li>ভুল তথ্য দিলে, প্ল্যাটফর্মের অপব্যবহার করলে বা অন্যের ক্ষতি করলে আমরা অ্যাকাউন্ট সাময়িক বা স্থায়ীভাবে
                    বন্ধ (block) করতে পারি।</li>
            </ul>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">2</span>Account</h2>
            <ul>
                <li>To make a booking you must create an account with accurate information, including your name, mobile
                    number and email (or you can log in with Google).</li>
                <li>You are responsible for keeping your password secret. Everything done from your account is considered
                    done by you.</li>
                <li>If you provide false information, misuse the platform or harm others, we may block your account
                    temporarily or permanently.</li>
            </ul>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৩</span>অফার, দাম ও প্রাপ্যতা</h2>
            <ul>
                <li>অফারের খাবার সীমিত পরিমাণে থাকে। স্টক শেষ হলে বা সংগ্রহের সময় পার হলে অফার আর পাওয়া যাবে না।</li>
                <li>বুকিংয়ের সময় যে দাম, পরিমাণ ও সংগ্রহের সময় দেখানো হয়, সেটিই আপনার অর্ডারে নির্ধারিত থাকে।</li>
                <li>ছবি দেখতে হুবহু এক নাও হতে পারে। খাবারের বিবরণ রেস্টুরেন্ট নিজে দেয়।</li>
            </ul>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">3</span>Offers, Prices and Availability</h2>
            <ul>
                <li>Offered food is available in limited quantity. Once stock runs out or the collection time has passed,
                    the offer is no longer available.</li>
                <li>The price, quantity and collection time shown at the time of booking are fixed for your order.</li>
                <li>Photos may not look exactly the same. Food descriptions are provided by the restaurant itself.</li>
            </ul>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৪</span>বুকিং ও পেমেন্ট</h2>
            <ul>
                <li>বুক করতে চেকআউটে দেখানো অগ্রিম টাকা অনলাইনে (bKash, Nagad, কার্ড ইত্যাদিতে) দিতে হয়। বাকি টাকা খাবার
                    নেওয়ার সময় দোকানে দিতে হয়।</li>
                <li>অগ্রিম পেমেন্ট সফল হলেই অর্ডার নিশ্চিত হয়।</li>
                <li>আমরা আপনার কার্ড নম্বর, PIN, OTP বা পাসওয়ার্ড কখনো চাই না এবং সংরক্ষণ করি না। পেমেন্ট আপনার বেছে নেওয়া
                    পেমেন্ট মাধ্যম (যেমন bKash, Nagad, কার্ড বা পেমেন্ট গেটওয়ে) নিজেই প্রক্রিয়া করে।</li>
            </ul>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">4</span>Booking and Payment</h2>
            <ul>
                <li>To book, you pay the advance amount shown at checkout online (via bKash, Nagad, card, etc.). The
                    remaining amount is paid at the shop when you collect the food.</li>
                <li>Your order is confirmed only when the advance payment succeeds.</li>
                <li>We never ask for or store your card number, PIN, OTP or password. Payments are processed by the payment
                    method you choose (such as bKash, Nagad, a card or a payment gateway) itself.</li>
            </ul>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৫</span>খাবার সংগ্রহ</h2>
            <ul>
                <li>নির্ধারিত সংগ্রহের সময়ের মধ্যে দোকানে আপনার pickup code দেখিয়ে খাবার নিতে হবে।</li>
                <li>খাবার নেওয়ার আগে বাকি মূল্য পরিশোধ করতে হবে।</li>
            </ul>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">5</span>Collecting Food</h2>
            <ul>
                <li>You must collect the food by showing your pickup code at the shop within the specified collection time.
                </li>
                <li>You must pay the remaining amount before taking the food.</li>
            </ul>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৬</span>খাবারের নিরাপত্তা ও অ্যালার্জি</h2>
            <p>এগুলো দোকানের বাড়তি খাবার, তাই দ্রুত খেয়ে ফেলা ভালো। অ্যালার্জি বা বিশেষ খাদ্যাভ্যাস থাকলে বুক করার আগে
                উপাদান সম্পর্কে দোকানের সঙ্গে নিশ্চিত হয়ে নিন। উপাদান ও অ্যালার্জি-সংক্রান্ত তথ্যের সঠিকতার দায়িত্ব
                সংশ্লিষ্ট রেস্টুরেন্টের।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">6</span>Food Safety and Allergies</h2>
            <p>This is surplus food from the shop, so it is best eaten quickly. If you have allergies or special dietary
                needs, confirm the ingredients with the shop before booking. The restaurant concerned is responsible for the
                accuracy of ingredient and allergy information.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৭</span>রেটিং ও মতামত</h2>
            <p>পেমেন্ট করা অর্ডারের পর আপনি দোকানকে রেটিং দিতে পারবেন। অশ্লীল, মিথ্যা বা অন্যের ক্ষতিকর মন্তব্য আমরা সরিয়ে
                দিতে পারি।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">7</span>Ratings and Feedback</h2>
            <p>After a paid order you can rate the shop. We may remove obscene, false or harmful comments.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৮</span>নিষিদ্ধ কাজ</h2>
            <ul>
                <li>অন্যের অ্যাকাউন্ট বা পেমেন্ট মাধ্যম ব্যবহার, জালিয়াতি বা ভুয়া অর্ডার করা।</li>
                <li>সাইটের নিরাপত্তা ভাঙার, অটোমেটেড ভাবে তথ্য সংগ্রহের বা সার্ভারে অতিরিক্ত চাপ দেওয়ার চেষ্টা।</li>
                <li>দোকানের কর্মীদের সঙ্গে অসদাচরণ।</li>
            </ul>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">8</span>Prohibited Activities</h2>
            <ul>
                <li>Using another person's account or payment method, fraud, or placing fake orders.</li>
                <li>Attempting to breach site security, collect data automatically, or put excessive load on the server.
                </li>
                <li>Misbehaving with shop staff.</li>
            </ul>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৯</span>দায় সীমাবদ্ধতা</h2>
            <p>আইনে যতটুকু অনুমোদিত, খাবারের মান, উপাদান বা রেস্টুরেন্টের কোনো ভুলের জন্য Khabar Chai সরাসরি দায়ী নয়। তবে
                আপনার কোনো সমস্যা হলে আমাদের জানান; আমরা রেস্টুরেন্টের সঙ্গে যোগাযোগ করে সমাধানের চেষ্টা করব। কারিগরি
                ত্রুটি, নেটওয়ার্ক বা পেমেন্ট গেটওয়ের সমস্যায় সেবা সাময়িক ব্যাহত হতে পারে।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">9</span>Limitation of Liability</h2>
            <p>To the extent permitted by law, Khabar Chai is not directly liable for the quality or ingredients of the
                food, or for any mistake by a restaurant. However, if you face any problem, please let us know; we will
                contact the restaurant and try to resolve it. Service may be temporarily disrupted by technical faults,
                network issues or payment gateway problems.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">১০</span>শর্ত পরিবর্তন</h2>
            <p>আমরা প্রয়োজনে এই শর্তাবলী হালনাগাদ করতে পারি। হালনাগাদের পর সাইট ব্যবহার চালিয়ে গেলে নতুন শর্ত মেনে
                নিয়েছেন বলে ধরা হবে।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">10</span>Changes to These Terms</h2>
            <p>We may update these terms when necessary. If you continue to use the site after an update, you are deemed to
                have accepted the new terms.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">১১</span>প্রযোজ্য আইন</h2>
            <p>এই শর্তাবলী বাংলাদেশের প্রচলিত আইন অনুযায়ী পরিচালিত হবে।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">11</span>Governing Law</h2>
            <p>These terms are governed by the prevailing laws of Bangladesh.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">১২</span>যোগাযোগ</h2>
            <p>প্রশ্ন বা অভিযোগ থাকলে যোগাযোগ করুন: ইমেইল: <a href="mailto:{{ $mail }}">{{ $mail }}</a></p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">12</span>Contact</h2>
            <p>For questions or complaints, contact us by email: <a
                    href="mailto:{{ $mail }}">{{ $mail }}</a></p>
        </div>
    </section>
@endsection
