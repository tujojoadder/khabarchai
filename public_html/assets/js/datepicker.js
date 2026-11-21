/* Shared calendar: display DD-MM-YYYY, submit the original ISO value. */
(function ($) {
    'use strict';
    if (!$ || !$.datepicker) return;

    $.datepicker.setDefaults({
        dateFormat: 'dd-mm-yy', firstDay: 0,
        showOtherMonths: true, selectOtherMonths: true,
        showOn: 'focus',
        prevText: 'আগের মাস', nextText: 'পরের মাস',
        monthNames: ['জানুয়ারি','ফেব্রুয়ারি','মার্চ','এপ্রিল','মে','জুন','জুলাই','আগস্ট','সেপ্টেম্বর','অক্টোবর','নভেম্বর','ডিসেম্বর'],
        monthNamesShort: ['জানু','ফেব্রু','মার্চ','এপ্রিল','মে','জুন','জুলাই','আগস্ট','সেপ্টে','অক্টো','নভে','ডিসে'],
        dayNamesMin: ['রবি','সোম','মঙ্গল','বুধ','বৃহ','শুক্র','শনি']
    });

    function date(value) {
        if (!value) return null;
        try { return $.datepicker.parseDate('yy-mm-dd', value.slice(0, 10)); }
        catch (_) { return null; }
    }

    function enhance(original, index) {
        const withTime = original.type === 'datetime-local';
        const value = original.value;
        const wrapper = document.createElement('span');
        wrapper.className = 'kc-date-control';
        original.before(wrapper);
        wrapper.append(original);
        const visible = original.cloneNode(false);
        original.type = 'hidden';
        original.removeAttribute('required');
        visible.type = 'text';
        visible.removeAttribute('name');
        visible.removeAttribute('min');
        visible.removeAttribute('max');
        visible.removeAttribute('step');
        visible.id = (original.id || 'kc-date-' + index) + '-picker';
        visible.autocomplete = 'off';
        visible.placeholder = 'দিন-মাস-বছর';
        visible.setAttribute('inputmode', 'numeric');
        visible.classList.add('kc-date-input');
        visible.value = date(value) ? $.datepicker.formatDate('dd-mm-yy', date(value)) : '';
        let labelled = false;
        if (original.id) {
            document.querySelectorAll('label').forEach(label => {
                if (label.htmlFor === original.id) { label.htmlFor = visible.id; labelled = true; }
            });
        }
        if (!labelled && !visible.getAttribute('aria-label')) visible.setAttribute('aria-label', 'তারিখ (দিন-মাস-বছর)');
        wrapper.append(visible);
        let time;
        if (withTime) {
            time = document.createElement('input');
            time.type = 'time'; time.className = 'form-control kc-date-time';
            time.setAttribute('aria-label', 'সময়');
            time.required = visible.required;
            time.value = value.slice(11, 16) || '00:00';
        }

        function sync() {
            let iso = '', message = '';
            if (visible.value.trim()) {
                try {
                    const picked = $.datepicker.parseDate('dd-mm-yy', visible.value.trim());
                    iso = $.datepicker.formatDate('yy-mm-dd', picked);
                    if ((original.min && iso < original.min.slice(0, 10)) || (original.max && iso > original.max.slice(0, 10))) {
                        message = 'অনুমোদিত সীমার মধ্যে তারিখ দিন।';
                    }
                } catch (_) { message = 'সঠিক তারিখ দিন (দিন-মাস-বছর)।'; }
            }
            visible.setCustomValidity(message);
            original.value = message || !iso ? '' : iso + (withTime ? 'T' + time.value : '');
            original.dispatchEvent(new Event('change', {bubbles:true}));
            return !message;
        }

        $(visible).datepicker({
            minDate: date(original.min), maxDate: date(original.max),
            changeMonth: !original.closest('.modal'), changeYear: !original.closest('.modal'),
            onSelect: sync
        });
        visible.addEventListener('change', sync);
        visible.addEventListener('input', sync);
        if (time) { wrapper.append(time); time.addEventListener('change', sync); }
        if (original.form) original.form.addEventListener('reset', function () {
            requestAnimationFrame(function () {
                visible.value = date(original.value) ? $.datepicker.formatDate('dd-mm-yy', date(original.value)) : '';
                visible.setCustomValidity('');
                if (time) time.value = original.value.slice(11, 16) || '00:00';
            });
        });
    }

    $(function () {
        document.querySelectorAll('input[type="date"],input[type="datetime-local"]').forEach(enhance);
    });
})(window.jQuery);
