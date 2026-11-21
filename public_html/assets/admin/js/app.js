/* ==========================================================================
   FOOD SURPLUS MARKETPLACE — ADMIN PANEL
   Shared script: layout behaviour + reusable helpers used across pages.
   ========================================================================== */

(function ($) {
    "use strict";

    /* ---------------- Sidebar / layout ---------------- */
    const $shell = $(".app-shell");

    function isDesktop() {
        return window.innerWidth >= 992;
    }

    // Restore collapsed state (desktop only) from storage
    const collapsedSaved =
        sessionStorage.getItem("fsm_sidebar_collapsed") === "1";
    if (collapsedSaved && isDesktop()) {
        $shell.addClass("sidebar-collapsed");
    }

    $(document).on("click", "#sidebarToggle, [data-admin-menu]", function () {
        if (isDesktop()) {
            $shell.toggleClass("sidebar-collapsed");
            sessionStorage.setItem(
                "fsm_sidebar_collapsed",
                $shell.hasClass("sidebar-collapsed") ? "1" : "0",
            );
        } else {
            $shell.addClass("sidebar-open");
            $('[data-admin-menu]').attr('aria-expanded','true');
        }
    });

    $(document).on("click", ".sidebar-backdrop", function () {
        $shell.removeClass("sidebar-open");
        $('[data-admin-menu]').attr('aria-expanded','false');
    });

    // close off-canvas sidebar after selecting a menu item on mobile
    $(document).on("click", ".sidebar-nav .nav-link", function () {
        if (!isDesktop()) {
            $shell.removeClass("sidebar-open");
            $('[data-admin-menu]').attr('aria-expanded','false');
        }
    });

    $(window).on("resize", function () {
        if (isDesktop()) {
            $shell.removeClass("sidebar-open");
            $('[data-admin-menu]').attr('aria-expanded','false');
        }
    });

    $(document).on('keydown',function(event){if(event.key==='Escape'){$shell.removeClass('sidebar-open');$('[data-admin-menu]').attr('aria-expanded','false');}});

    /* ---------------- Active menu highlight ---------------- */
    function highlightActiveMenu() {
        const path =
            window.location.pathname.split("/").pop() || "dashboard.html";
        $(".sidebar-nav .nav-link").each(function () {
            const href = $(this).attr("href");
            if (href === path) {
                $(this).addClass("active");
            }
        });
    }
    highlightActiveMenu();

    /* ---------------- Bootstrap tooltip init ---------------- */
    $(function () {
        const tooltipEls = [].slice.call(
            document.querySelectorAll('[data-bs-toggle="tooltip"]'),
        );
        tooltipEls.forEach(function (el) {
            if (window.bootstrap) new bootstrap.Tooltip(el);
        });
    });

    /* ---------------- DataTables shared defaults ---------------- */
    window.FSM = window.FSM || {};

    window.FSM.dtLanguage = {
        search: "",
        searchPlaceholder: "খুঁজুন...",
        lengthMenu: "প্রতি পাতায় _MENU_ টি দেখান",
        info: "মোট _TOTAL_ টির মধ্যে _START_–_END_ টি দেখানো হচ্ছে",
        infoEmpty: "কোনো তথ্য নেই",
        infoFiltered: "(মোট _MAX_ টি থেকে ফিল্টার করা)",
        zeroRecords: "কোনো ফলাফল পাওয়া যায়নি",
        emptyTable: "টেবিলে কোনো তথ্য নেই",
        paginate: {
            first: '<i class="fa-solid fa-angles-left"></i>',
            last: '<i class="fa-solid fa-angles-right"></i>',
            next: '<i class="fa-solid fa-chevron-right"></i>',
            previous: '<i class="fa-solid fa-chevron-left"></i>',
        },
    };

    // Standard initializer other pages can call:
    // FSM.initTable('#myTable', { order: [[0,'desc']], columnDefs: [...] })
    window.FSM.initTable = function (selector, options) {
        if (!$.fn.DataTable) return null;
        const base = {
            language: window.FSM.dtLanguage,
            pageLength: 10,
            lengthChange: true,
            lengthMenu: [
                [10, 25, 50, -1],
                [10, 25, 50, "সব"],
            ],
            pagingType: "simple_numbers",
            dom:
                "<'dt-toolbar'<'dt-toolbar-length'l>>" +
                "<'table-wrapper't>" +
                "<'dt-footer'<'dt-footer-info'i><'dt-footer-pagination'p>>",
        };
        return $(selector).DataTable($.extend(true, base, options || {}));
    };

    // External search box (topbar-style) wired to a DataTable instance
    window.FSM.bindExternalSearch = function (inputSelector, table) {
        $(inputSelector).on("keyup input", function () {
            table.search(this.value).draw();
        });
    };

    /* ---------------- SweetAlert2 helpers ---------------- */
    window.FSM.toast = function (message, icon) {
        if (!window.Swal) return;
        Swal.mixin({
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 2500,
            timerProgressBar: true,
        }).fire({
            icon: icon || "success",
            title: message,
        });
    };

    window.FSM.confirmAction = function (opts) {
        if (!window.Swal) return Promise.resolve({ isConfirmed: true });
        const settings = Object.assign(
            {
                title: "আপনি কি নিশ্চিত?",
                text: "এই কাজটি সম্পন্ন করার আগে আরেকবার নিশ্চিত করুন।",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "হ্যাঁ, নিশ্চিত করুন",
                cancelButtonText: "বাতিল",
                confirmButtonColor: "#DD5B2E",
                cancelButtonColor: "#6C6459",
                reverseButtons: true,
            },
            opts || {},
        );
        return Swal.fire(settings);
    };

    window.FSM.confirmDelete = function (name) {
        return window.FSM.confirmAction({
            title: "মুছে ফেলবেন?",
            text: name
                ? `"${name}" স্থায়ীভাবে মুছে যাবে। এটি ফিরিয়ে আনা যাবে না।`
                : "এই আইটেমটি স্থায়ীভাবে মুছে যাবে।",
            icon: "warning",
            confirmButtonText: "হ্যাঁ, মুছে ফেলুন",
        });
    };

    window.FSM.alertInfo = function (title, text) {
        if (!window.Swal) return;
        Swal.fire({
            title: title,
            text: text || "",
            icon: "info",
            confirmButtonText: "ঠিক আছে",
            confirmButtonColor: "#DD5B2E",
        });
    };

    /* Generic bind: any element with data-fsm-confirm="মুছবেন?" triggers confirm before following through */
    $(document).on("click", "[data-fsm-confirm]", function (e) {
        e.preventDefault();
        const $el = $(this);
        const msg = $el.data("fsm-confirm");
        const name = $el.data("fsm-name") || "";
        window.FSM.confirmAction({
            title: msg,
            text: name ? `"${name}"` : "",
        }).then((res) => {
            if (res.isConfirmed) {
                window.FSM.toast(
                    $el.data("fsm-success") || "কাজটি সম্পন্ন হয়েছে",
                );
                const href = $el.attr("href");
                if (href && href !== "#") window.location.href = href;
            }
        });
    });

    /* ---------------- Number formatting helper (৳) ---------------- */
    window.FSM.taka = function (n) {
        return "৳" + Number(n).toLocaleString("en-US");
    };
})(jQuery);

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
