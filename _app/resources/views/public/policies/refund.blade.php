@extends('public.policies.layout')
@php($mail = 'khabarchai.support@gmail.com')

@section('title', 'রিটার্ন ও রিফান্ড পলিসি · Return & Refund Policy — KhabarChai')
@section('desc',
    'KhabarChai-এর রিটার্ন ও রিফান্ড পলিসি — when your advance payment is refunded, when it is not, and how
    to request a refund.')
@section('heading_bn', 'রিটার্ন ও রিফান্ড পলিসি')
@section('heading_en', 'Return & Refund Policy')

@section('content')
    <section class="p-row">
        <div class="p-col" lang="bn">
            <p>Khabar Chai-এ আপনি দোকানের বাড়তি খাবার বুক করেন; অগ্রিম টাকা অনলাইনে দিয়ে বাকি টাকা দোকানে খাবার নেওয়ার
                সময় দেন। এই পলিসিতে বলা আছে কোন অবস্থায় টাকা ফেরত পাবেন এবং কীভাবে।</p>
        </div>
        <div class="p-col" lang="en">
            <p>At Khabar Chai you book a shop's surplus food; you pay an advance online and pay the rest at the shop when
                you collect the food. This policy explains when you get your money back and how.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">১</span>খাবার ফেরত (Return)</h2>
            <p>দোকানের তৈরি খাবার দ্রুত নষ্ট হয়ে যায়, তাই একবার সংগ্রহ করা খাবার সাধারণভাবে ফেরত নেওয়া হয় না। তবে খাবার
                নেওয়ার সময়ই যদি দেখেন তা নষ্ট, বাসি-গন্ধযুক্ত বা অর্ডার করা খাবার থেকে ভিন্ন, তাহলে খাবার না নিয়ে সঙ্গে
                সঙ্গে আমাদের জানান।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">1</span>Returning Food</h2>
            <p>Prepared food spoils quickly, so food that has been collected is generally not taken back. However, if at the
                time of collection you find the food spoiled, smelling stale or different from what you ordered, do not take
                it and tell us immediately.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">২</span>যেসব ক্ষেত্রে অগ্রিম টাকা ফেরত পাবেন</h2>
            <ul>
                <li><strong>টাকা কেটেছে, কিন্তু অর্ডার হয়নি:</strong> পেমেন্ট সফল হলেও যদি খাবার ইতিমধ্যে sold out হয়ে
                    যায় বা সংগ্রহের সময় পার হয়ে যায়, তাহলে আপনার অগ্রিম টাকা সম্পূর্ণ ফেরত দেওয়া হবে।</li>
                <li><strong>পেমেন্ট ব্যর্থ / বাতিল / সময়সীমা শেষ:</strong> গেটওয়েতে পেমেন্ট ব্যর্থ হলে, আপনি নিজে বাতিল
                    করলে বা সম্পন্ন না হলে অর্ডার হয় না। এসব ক্ষেত্রে যদি আপনার অ্যাকাউন্ট থেকে টাকা কেটে থাকে, তা যাচাই
                    করে ফেরত দেওয়া হবে।</li>
            </ul>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">2</span>When You Get Your Advance Back</h2>
            <ul>
                <li><strong>Money deducted but no order made:</strong> If payment succeeded but the food has already sold
                    out or the collection time has passed, your advance will be refunded in full.</li>
                <li><strong>Payment failed / cancelled / timed out:</strong> If payment fails at the gateway, or you cancel
                    it or do not complete it, no order is created. In such cases, if money has been deducted from your
                    account, we will verify it and refund it.</li>
            </ul>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৩</span>যেসব ক্ষেত্রে অগ্রিম টাকা ফেরত হয় না</h2>
            <ul>
                <li>পেমেন্ট সফল হওয়ার পর আপনি যদি নির্ধারিত সংগ্রহের সময় পার হওয়ার মধ্যে খাবার না নিতে আসেন, তাহলে অগ্রিম
                    টাকা ফেরত পাওয়া যাবে না। কারণ ওই খাবার আপনার জন্য আলাদা করে রাখা হয়েছিল।</li>
                <li>পছন্দ না হওয়া বা মত বদলানোর কারণে অর্ডার বাতিল।</li>
                <li>সংগ্রহের পর ব্যবহার বা খাওয়ার পরে “পছন্দ হয়নি” ধরনের অভিযোগ।</li>
            </ul>
            <p>বুক করার আগে সংগ্রহের সময় ও ঠিকানা ভালো করে দেখে নিন।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">3</span>When Your Advance Is Not Refunded</h2>
            <ul>
                <li>If, after successful payment, you do not come to collect the food within the specified collection time,
                    the advance will not be refunded. This is because that food was set aside for you.</li>
                <li>Cancelling an order because you did not like it or changed your mind.</li>
                <li>“Did not like it” type complaints after collecting, using or eating the food.</li>
            </ul>
            <p>Please check the collection time and address carefully before booking.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৪</span>বাকি টাকা (Due amount)</h2>
            <p>বাকি টাকা অনলাইনে নেওয়া হয় না; খাবার সংগ্রহের সময় দোকানে দিতে হয়। তাই এ অংশের কোনো রিফান্ডের প্রশ্ন ওঠে
                না, তবে খাবার না নিলে বা না পেলে আপনাকে বাকি টাকা দিতে হবে না।</p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">4</span>Due Amount</h2>
            <p>The remaining amount is not taken online; it is paid at the shop when you collect the food. So no refund
                question arises for this part, but if you do not collect or do not receive the food, you do not have to pay
                the remaining amount.</p>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৫</span>রিফান্ড পাওয়ার পদ্ধতি ও সময়</h2>
            <ul>
                <li>রিফান্ড যে মাধ্যমে (bKash, Nagad, কার্ড ইত্যাদি) টাকা দিয়েছিলেন, সাধারণত সেই মাধ্যমেই ফেরত দেওয়া হয়।
                </li>
                <li>যাচাই শেষে সাধারণত ৭ থেকে ১০ কার্যদিবসের মধ্যে রিফান্ড প্রক্রিয়া সম্পন্ন করা হয়। ব্যাংক বা মোবাইল
                    ওয়ালেটের নিজস্ব সময় আলাদা হতে পারে।</li>
                <li>পেমেন্ট গেটওয়ে ফি কাটা হলে (প্রযোজ্য হলে) তা আগেই চেকআউটে দেখানো হবে।</li>
            </ul>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">5</span>Refund Method and Timeline</h2>
            <ul>
                <li>Refunds are generally made through the same method (bKash, Nagad, card, etc.) you paid with.</li>
                <li>After verification, refunds are usually processed within 7 to 10 working days. Your bank or mobile
                    wallet may have its own timing.</li>
                <li>If a payment gateway fee is deducted (where applicable), it will be shown at checkout in advance.</li>
            </ul>
        </div>
    </section>

    <section class="p-row">
        <div class="p-col" lang="bn">
            <h2><span class="num">৬</span>রিফান্ড চাইবেন কীভাবে</h2>
            <p>অর্ডার নম্বর বা transaction ID, মোবাইল নম্বর ও সমস্যার বিবরণসহ যোগাযোগ করুন: ইমেইল: <a
                    href="mailto:{{ $mail }}">{{ $mail }}</a></p>
        </div>
        <div class="p-col" lang="en">
            <h2><span class="num">6</span>How to Request a Refund</h2>
            <p>Contact us with your order number or transaction ID, mobile number and a description of the problem. Email:
                <a href="mailto:{{ $mail }}">{{ $mail }}</a>
            </p>
        </div>
    </section>
@endsection
