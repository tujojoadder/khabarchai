(function () {
    const STORAGE_KEY = "app_current_location";
    const DEBUG_PREFIX = "[LocationGuard]";

    window.AppLocation = window.AppLocation || {
        lat: null,
        lng: null,
        accuracy: null,
        ready: false,
    };

    const blocker = document.getElementById("appLocationBlocker");
    const blockerMsg = document.getElementById("appLocationBlockerMsg");
    const retryBtn = document.getElementById("appLocationRetryBtn");

    let watchId = null;
    let attemptCount = 0;
    let retryTimer = null;
    let bestAccuracy = Infinity; // মিটারে — যত কম, তত ভালো fix
    let consecutiveErrors = 0;
    const RELOCK_AFTER_N_ERRORS = 2; // location সত্যিই বন্ধ হলে এতবার lagatar error দেখেই আবার ব্লক করবে

    // network/IP ভিত্তিক location সাধারণত কয়েক কিলোমিটার পর্যন্ত ভুল হতে পারে (accuracy মান বড়)।
    // GPS ঠিকমতো lock পেলে accuracy সাধারণত ৫-৫০ মিটারের মধ্যে থাকে।
    const RETRY_DELAY_MS = 4000;
    const GOOD_ACCURACY_THRESHOLD_M = 100; // এর চেয়ে ভালো accuracy পেলে সেটাকে "confirmed" ধরা হবে

    function lockBody() {
        document.documentElement.style.overflow = "hidden";
    }

    function unlockBody() {
        document.documentElement.style.overflow = "";
    }

    function showBlocker(msg) {
        if (!blocker) return;
        blockerMsg.innerHTML = msg;
        blocker.classList.remove("d-none");
        lockBody();
        window.AppLocation.ready = false;
    }

    function hideBlocker() {
        blocker?.classList.add("d-none");
        unlockBody();
    }

    // acc = pos.coords.accuracy (মিটার এককে, radius); ছোট মান মানেই ভালো/নির্ভুল fix
    function setLocation(lat, lng, acc, source) {
        const accuracy = typeof acc === "number" ? acc : Infinity;

        // ইতিমধ্যে এর চেয়ে ভালো (ছোট accuracy value) একটা fix থাকলে, খারাপটা দিয়ে
        // ওভাররাইট করা যাবে না — এতেই "ভুল location" সমস্যাটা হচ্ছিল
        if (window.AppLocation.ready && accuracy > bestAccuracy) {
            console.log(
                DEBUG_PREFIX,
                `ignored worse fix from ${source} (accuracy ${Math.round(accuracy)}m > current best ${Math.round(bestAccuracy)}m)`,
            );
            return;
        }

        console.log(DEBUG_PREFIX, "SUCCESS via", source, {
            lat,
            lng,
            accuracy: Math.round(accuracy) + "m",
        });

        bestAccuracy = accuracy;
        attemptCount = 0;
        consecutiveErrors = 0;
        if (retryTimer) {
            clearTimeout(retryTimer);
            retryTimer = null;
        }

        window.AppLocation = { lat, lng, accuracy, ready: true };
        sessionStorage.setItem(
            STORAGE_KEY,
            JSON.stringify({ lat, lng, accuracy, ts: Date.now() }),
        );
        hideBlocker();
        document.dispatchEvent(
            new CustomEvent("app:location-ready", {
                detail: { lat, lng, accuracy },
            }),
        );

        // accuracy এখনো যথেষ্ট ভালো না হলে (network/IP ভিত্তিক rough fix), GPS থেকে
        // আরও নির্ভুল fix আসার জন্য background watch চালু-ই থাকবে — user কে block না করে।
        if (accuracy > GOOD_ACCURACY_THRESHOLD_M) {
            console.log(
                DEBUG_PREFIX,
                `accuracy is rough (${Math.round(accuracy)}m) — waiting quietly for a better GPS fix in background`,
            );
        }
    }

    function errorLabel(err) {
        const code = err && typeof err.code !== "undefined" ? err.code : "?";
        const names = {
            1: "PERMISSION_DENIED",
            2: "POSITION_UNAVAILABLE",
            3: "TIMEOUT",
        };
        const name = names[code] || "UNKNOWN";
        const message = (err && err.message) || "";
        return `[code ${code} — ${name}]${message ? " " + message : ""}`;
    }

    function handleError(err) {
        consecutiveErrors++;

        // একটা মাত্র glitch এ সাথে সাথে re-block না করে, কয়েকটা lagatar (পরপর) error
        // না দেখলে blocker দেখানো হবে না — কিন্তু location সত্যিই বন্ধ থাকলে এটা ঠিকই
        // থ্রেশহোল্ড পার করে ব্লক করবে, আগের ভালো fix থাকলেও।
        if (
            window.AppLocation.ready &&
            consecutiveErrors < RELOCK_AFTER_N_ERRORS
        ) {
            console.warn(
                DEBUG_PREFIX,
                `transient error #${consecutiveErrors} (ignored for now, already had a fix):`,
                errorLabel(err),
            );
            return;
        }

        attemptCount++;
        console.warn(
            DEBUG_PREFIX,
            "attempt",
            attemptCount,
            "failed:",
            errorLabel(err),
            err,
        );

        let baseMsg;
        if (err && err.code === 1) {
            baseMsg =
                "Location Access Deny করা আছে। ব্রাউজার/ফোনের সেটিংস থেকে এই সাইটের জন্য Location Allow করুন।";
        } else if (err && err.code === 2) {
            baseMsg =
                "GPS/Location বন্ধ আছে বা position বের করা যাচ্ছে না। ফোনের/কম্পিউটারের Location সার্ভিস (OS সেটিংস) ON আছে কিনা দেখুন।";
        } else if (err && err.code === 3) {
            baseMsg =
                "Location খুঁজে পেতে দেরি হচ্ছে। খোলা জায়গায় গিয়ে দেখুন, অথবা WiFi/data চালু আছে কিনা চেক করুন।";
        } else {
            baseMsg = "এই অ্যাপ ব্যবহার করতে Location চালু করা আবশ্যক।";
        }

        showBlocker(baseMsg);
        document.dispatchEvent(
            new CustomEvent("app:location-denied", { detail: err }),
        );

        if (!err || err.code !== 1) {
            if (retryTimer) clearTimeout(retryTimer);
            retryTimer = setTimeout(() => startWatch(true), RETRY_DELAY_MS);
        }
    }

    function startWatch(isBackgroundRetry) {
        if (!navigator.geolocation) {
            showBlocker("আপনার ব্রাউজার Location সাপোর্ট করে না।");
            return;
        }

        console.log(
            DEBUG_PREFIX,
            isBackgroundRetry ? "background retry..." : "starting fresh...",
        );

        if (!isBackgroundRetry) {
            attemptCount = 0;
            bestAccuracy = Infinity;
            if (retryTimer) {
                clearTimeout(retryTimer);
                retryTimer = null;
            }

            // ধাপ ১: দ্রুত একটা rough fix (network/IP ভিত্তিক) — শুধু UI unblock করার জন্য,
            // এটাকে চূড়ান্ত ধরা হবে না, GPS থেকে ভালো fix এলে সেটা override করবে।
            navigator.geolocation.getCurrentPosition(
                (pos) =>
                    setLocation(
                        pos.coords.latitude,
                        pos.coords.longitude,
                        pos.coords.accuracy,
                        "quick-fix",
                    ),
                (err) =>
                    console.warn(
                        DEBUG_PREFIX,
                        "quick-fix failed (normal, waiting on watch):",
                        errorLabel(err),
                    ),
                { enableHighAccuracy: false, timeout: 8000, maximumAge: 60000 },
            );
        }

        if (watchId !== null) {
            navigator.geolocation.clearWatch(watchId);
        }

        // ধাপ ২: continuous high-accuracy watch — GPS থেকে ভালো accuracy এলে quick-fix কে override করবে
        watchId = navigator.geolocation.watchPosition(
            (pos) =>
                setLocation(
                    pos.coords.latitude,
                    pos.coords.longitude,
                    pos.coords.accuracy,
                    "watch",
                ),
            handleError,
            { enableHighAccuracy: true, timeout: 25000, maximumAge: 20000 },
        );
    }

    retryBtn?.addEventListener("click", function () {
        window.location.reload();
    });

    if (navigator.permissions && navigator.permissions.query) {
        navigator.permissions
            .query({ name: "geolocation" })
            .then((status) => {
                console.log(
                    DEBUG_PREFIX,
                    "initial permission state:",
                    status.state,
                );
                status.onchange = function () {
                    console.log(
                        DEBUG_PREFIX,
                        "permission changed to:",
                        status.state,
                    );
                    if (status.state === "granted") {
                        startWatch();
                    } else if (status.state === "denied") {
                        handleError({ code: 1 });
                    }
                };
            })
            .catch((e) =>
                console.warn(
                    DEBUG_PREFIX,
                    "permissions.query not supported:",
                    e,
                ),
            );
    }

    document.addEventListener("visibilitychange", function () {
        if (
            document.visibilityState === "visible" &&
            !window.AppLocation.ready
        ) {
            startWatch();
        }
    });

    document.addEventListener("DOMContentLoaded", startWatch);
})();
