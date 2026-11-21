{{-- এই <style> ব্লকটা ইচ্ছাকৃতভাবে এখানেই রাখা হয়েছে (external style.css এর উপর নির্ভর না করে),
     যাতে style.css এ .location-blocker এর CSS যাই থাকুক বা না থাকুক, এই overlay সবসময়
     পুরো screen ১০০% cover করবে এবং নিচের content click/scroll/keyboard-tab কোনোভাবেই bypass করা যাবে না। --}}
<style>
    #appLocationBlocker {
        position: fixed !important;
        inset: 0 !important;
        top: 0 !important;
        left: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        z-index: 2147483647 !important;
        /* সর্বোচ্চ সম্ভব z-index — অন্য কোনো element এর উপরে দিয়ে দেখা যাবে না */
        background: rgba(15, 23, 42, 0.92) !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        pointer-events: auto !important;
    }

    #appLocationBlocker.d-none {
        display: none !important;
    }

    #appLocationBlocker .location-blocker-box {
        pointer-events: auto;
        max-width: 420px;
        width: 100%;
        text-align: center;
        background: #ffffff;
        border-radius: 16px;
        padding: 32px 15px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.35);
    }

    #appLocationBlocker .location-blocker-box i.fa-location-crosshairs {
        font-size: 40px;
        color: #dc3545;
        margin-bottom: 12px;
        display: inline-block;
    }

    /* blocker visible থাকা অবস্থায় নিচের পুরো app শুধু visually না, বাস্তবেও interact করা যাবে না */
    body:has(#appLocationBlocker:not(.d-none)) .app-shell {
        pointer-events: none !important;
        user-select: none !important;
        filter: blur(2px);
    }
</style>

<div id="appLocationBlocker" class="location-blocker d-none" role="alertdialog" aria-modal="true"
    aria-labelledby="appLocationBlockerTitle">

    <div class="location-blocker-box">
        <i class="fa-solid fa-location-crosshairs"></i>

        <h3 id="appLocationBlockerTitle">Location চালু করুন</h3>

        <p id="appLocationBlockerMsg">
            এই অ্যাপ ব্যবহার করতে আপনার ডিভাইসের Location এবং ব্রাউজারের Location Access চালু করতে হবে।
        </p>

        <button type="button" id="appLocationRetryBtn" class="btn btn-primary">

            Location চালু করেছি
        </button>
    </div>
</div>
