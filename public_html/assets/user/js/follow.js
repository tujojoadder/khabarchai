(function ($) {
    'use strict';
    $(document).on('submit', '.js-follow-form', function (event) {
        event.preventDefault();
        const $form = $(this);
        const $button = $form.find('button');
        if ($button.prop('disabled')) return;
        $button.prop('disabled', true).attr('aria-busy', 'true');
        $.ajax({url: this.action, method: 'POST', data: $form.serialize(), dataType: 'json'})
            .done(function (result) {
                $button.toggleClass('is-following', result.following).attr('aria-pressed', String(result.following));
                const followers = result.followers >= 1000 ? (result.followers / 1000).toFixed(1).replace(/\.0$/, '') + 'k' : String(result.followers);
                $('#followersCount').text(followers);
                // Refresh the following list so its total, empty state and pagination stay accurate.
                if ($form.closest('.follow-card').length && !result.following) {
                    window.location.reload();
                }
            })
            .fail(function (xhr) {
                const message = xhr.status === 429 ? 'একটু পরে আবার চেষ্টা করুন।' :
                    (xhr.status === 401 || xhr.status === 419 ? 'সেশন শেষ হয়েছে। পেজ রিলোড করে আবার লগইন করুন।' : 'পরিবর্তন সংরক্ষণ হয়নি। আবার চেষ্টা করুন।');
                Swal.fire({icon: 'error', title: message, confirmButtonText: 'ঠিক আছে'});
            })
            .always(function () { $button.prop('disabled', false).removeAttr('aria-busy'); });
    });
})(jQuery);
