/* Restaurant partner panel — shared behaviour */
(function () {
    "use strict";

    /* ---------- toast ---------- */
    window.restToast = function (msg) {
        var t = document.getElementById("restToast");
        if (!t) return;
        t.textContent = msg;
        t.classList.add("show");
        clearTimeout(window.__restToastTimer);
        window.__restToastTimer = setTimeout(function () {
            t.classList.remove("show");
        }, 2400);
    };

    /* ---------- mobile drawer ---------- */
    function closeNav() {
        document.body.classList.remove("nav-open");
    }
    document.addEventListener("click", function (e) {
        if (e.target.closest("[data-nav-open]")) {
            document.body.classList.add("nav-open");
        }
        if (
            e.target.closest("[data-nav-close]") ||
            e.target.classList.contains("side-scrim")
        ) {
            closeNav();
        }
    });
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") closeNav();
    });

    /* ---------- segmented filters ---------- */
    document.addEventListener("click", function (e) {
        var btn = e.target.closest(".seg button, .rest-filter-chip");
        if (!btn) return;
        var scope =
            btn.closest(".seg") ||
            btn.closest("[data-filter-scope]") ||
            document;
        scope
            .querySelectorAll(".seg button, .rest-filter-chip")
            .forEach(function (b) {
                b.classList.remove("active");
            });
        btn.classList.add("active");
        var key = btn.getAttribute("data-filter");
        if (!key) return;
        document.querySelectorAll("[data-status]").forEach(function (card) {
            var show =
                key === "all" || card.getAttribute("data-status") === key;
            card.style.display = show ? "" : "none";
        });
        var list = document.querySelector("[data-list]");
        if (list) {
            var visible = list.querySelectorAll(
                '[data-status]:not([style*="display: none"])',
            ).length;
            var empty = document.querySelector("[data-empty]");
            if (empty) empty.style.display = visible ? "none" : "";
        }
    });

    /* ---------- numerals (kept as plain English digits) ---------- */
    function bn(n) {
        return String(n);
    }

    /* ---------- pickup countdowns ---------- */
    function tick() {
        var now = new Date();
        document.querySelectorAll("[data-until]").forEach(function (el) {
            var parts = el.getAttribute("data-until").split(":");
            var target = new Date(now);
            target.setHours(+parts[0], +parts[1], 0, 0);
            var mins = Math.round((target - now) / 60000);
            if (mins <= 0) {
                el.classList.add("done");
                el.innerHTML =
                    '<i class="fa-solid fa-flag-checkered"></i> সময় শেষ';
                return;
            }
            el.classList.toggle("soon", mins <= 30);
            var h = Math.floor(mins / 60),
                m = mins % 60;
            el.innerHTML =
                '<i class="fa-regular fa-clock"></i> ' +
                (h ? bn(h) + " ঘণ্টা " : "") +
                bn(m) +
                " মিনিট বাকি";
        });

        var hero = document.querySelector("[data-window]");
        if (hero) {
            var w = hero.getAttribute("data-window").split("-");
            var s = w[0].split(":"),
                e = w[1].split(":");
            var start = new Date(now);
            start.setHours(+s[0], +s[1], 0, 0);
            var end = new Date(now);
            end.setHours(+e[0], +e[1], 0, 0);
            var pct = Math.min(
                100,
                Math.max(0, ((now - start) / (end - start)) * 100),
            );
            var bar = hero.querySelector(".track i");
            if (bar) bar.style.width = pct + "%";
            var left = Math.round((end - now) / 60000);
            var big = hero.querySelector("[data-remain]");
            if (big) {
                if (left <= 0) big.innerHTML = "উইন্ডো শেষ";
                else if (left >= 60)
                    big.innerHTML =
                        bn(Math.floor(left / 60)) +
                        " ঘ " +
                        bn(left % 60) +
                        " মি <span>বাকি</span>";
                else big.innerHTML = bn(left) + " <span>মিনিট বাকি</span>";
            }
        }
    }
    tick();
    setInterval(tick, 30000);

    /* ---------- stock meters ---------- */
    document.querySelectorAll("[data-stock]").forEach(function (el) {
        var v = el.getAttribute("data-stock").split("/");
        var left = +v[0],
            total = +v[1];
        var pct = total ? (left / total) * 100 : 0;
        el.classList.toggle("low", pct > 0 && pct <= 35);
        el.classList.toggle("out", pct === 0);
        var bar = el.querySelector(".track i");
        if (bar)
            setTimeout(function () {
                bar.style.width = pct + "%";
            }, 60);
    });

    /* ---------- pickup code inputs ---------- */
    document.addEventListener("input", function (e) {
        var i = e.target.closest(".rest-code-boxes input");
        if (!i) return;
        i.value = i.value.replace(/[^0-9]/g, "");
        if (i.value && i.nextElementSibling) i.nextElementSibling.focus();
    });
    document.addEventListener("keydown", function (e) {
        var i = e.target.closest(".rest-code-boxes input");
        if (i && e.key === "Backspace" && !i.value && i.previousElementSibling)
            i.previousElementSibling.focus();
    });

    /* ---------- offline / online ---------- */
    function net() {
        document.body.classList.toggle("is-offline", !navigator.onLine);
    }
    window.addEventListener("online", net);
    window.addEventListener("offline", net);
    net();

})();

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
