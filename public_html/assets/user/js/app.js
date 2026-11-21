// ---- 1) শুধু English digit (0-9), বাকি সব block ----
document.addEventListener("beforeinput", function (e) {
    const el = e.target;
    if (!el.classList || !el.classList.contains("js-digits-only")) return;
    if (e.data && /\D/.test(e.data)) e.preventDefault();
});

// paste / drag-drop / IME এর জন্য fallback — non-digit (বাংলা ডিজিট সহ) মুছে ফেলে
document.addEventListener("input", function (e) {
    const el = e.target;
    if (!el.classList || !el.classList.contains("js-digits-only")) return;
    const clean = el.value.replace(/\D/g, "");
    if (clean !== el.value) el.value = clean;
});

// ---- 2) Image: সাইজ (default 2MB) ও টাইপ — select করার সাথে সাথেই check ----
// capture phase, তাই পেজের নিজস্ব preview handler এর আগেই চলে; invalid হলে সেটা আর চলে না
document.addEventListener(
    "change",
    function (e) {
        const input = e.target;
        if (!input.classList || !input.classList.contains("js-image-input"))
            return;

        const file = input.files && input.files[0];
        if (!file) return;

        const maxMb = parseFloat(input.dataset.maxMb) || 2;
        const allowedMime = ["image/jpeg", "image/png", "image/webp"];
        const allowedExt = /\.(jpe?g|png|webp)$/i;

        let msg = null;
        if (!allowedMime.includes(file.type) || !allowedExt.test(file.name)) {
            msg = "শুধু JPG, PNG বা WEBP ছবি আপলোড করা যাবে।";
        } else if (file.size > maxMb * 1024 * 1024) {
            msg =
                "ছবিটি অনেক বড় (" +
                (file.size / 1024 / 1024).toFixed(1) +
                "MB)। সর্বোচ্চ " +
                maxMb +
                "MB পর্যন্ত অনুমোদিত।";
        }

        if (!msg) return;

        e.stopImmediatePropagation();
        input.value = "";

        // আগের valid preview থাকলে সেটাও রিসেট (preview আর file input যেন না মেলার সমস্যা না হয়)
        const remove = input
            .closest(".upload-dropzone")
            ?.querySelector(".dz-remove");
        if (remove) remove.click();

        Swal.fire("ছবি গ্রহণযোগ্য নয়", msg, "error");
    },
    true,
);

/*stop mouse sroll number update   */
document.addEventListener(
    "wheel",
    function (e) {
        if (e.target.matches('input[type="number"]')) {
            e.target.blur();
        }
    },
    { passive: true },
);
