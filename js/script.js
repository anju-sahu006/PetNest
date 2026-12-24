/**
 * PetNest - Frontend Interactivity (jQuery + Vanilla JS)
 */

(function ($) {
    'use strict';

    $(function () {
        // 1. Auto-dismiss flash alerts gently after 6 seconds
        setTimeout(function () {
            $('.pn-alert.alert-success, .pn-alert.alert-info').each(function () {
                const alertEl = bootstrap.Alert.getOrCreateInstance(this);
                alertEl.close();
            });
        }, 6000);

        // 2. Admin sidebar drawer on mobile
        const $sidebar = $('#adminSidebar');
        const $backdrop = $('#sidebarBackdrop');

        $('#openSidebarBtn').on('click', function () {
            $sidebar.addClass('open');
            $backdrop.addClass('show');
        });

        $('#closeSidebarBtn, #sidebarBackdrop').on('click', function () {
            $sidebar.removeClass('open');
            $backdrop.removeClass('show');
        });

        // 3. Toggle "Other pets details" field on adoption form
        const $otherPetsToggle = $('#has_other_pets');
        const $otherPetsWrap = $('#otherPetsDetailsWrap');
        if ($otherPetsToggle.length && $otherPetsWrap.length) {
            const syncOtherPets = function () {
                if ($otherPetsToggle.is(':checked')) {
                    $otherPetsWrap.slideDown(180);
                } else {
                    $otherPetsWrap.slideUp(180);
                }
            };
            syncOtherPets();
            $otherPetsToggle.on('change', syncOtherPets);
        }

        // 4. Interactive pet image upload preview
        $('.js-photo-input').on('change', function () {
            const input = this;
            const previewSelector = $(this).data('preview');
            if (!previewSelector || !input.files || !input.files[0]) {
                return;
            }
            const file = input.files[0];
            if (file.size > 2 * 1024 * 1024) {
                alert('Please choose an image smaller than 2 MB.');
                $(this).val('');
                return;
            }
            const reader = new FileReader();
            reader.onload = function (ev) {
                $(previewSelector).attr('src', String(ev.target.result)).removeClass('d-none');
            };
            reader.readAsDataURL(file);
        });

        // 5. Interactive Star Rating Picker
        const $picker = $('.pn-star-picker');
        if ($picker.length) {
            const paintStars = function (val) {
                $picker.find('label').each(function () {
                    const starVal = Number($(this).data('value'));
                    $(this).toggleClass('is-filled', starVal <= val);
                });
            };
            const initial = Number($picker.find('input:checked').val() || 5);
            paintStars(initial);

            $picker.on('click', 'label', function () {
                const val = Number($(this).data('value'));
                $picker.find('input[value="' + val + '"]').prop('checked', true);
                paintStars(val);
            });
        }

        // 6. Confirm destructive actions
        $(document).on('submit', 'form.js-confirm-form', function (e) {
            const msg = $(this).data('confirm') || 'Are you sure you want to continue?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });

        // 7. Password confirmation & client-side validation feedback
        $('#registerForm').on('submit', function (e) {
            const pwd = String($('#password').val() || '');
            const confirm = String($('#password_confirm').val() || '');
            const $mismatch = $('#passwordMismatch');
            if (pwd.length < 8) {
                e.preventDefault();
                $mismatch.text('Password must be at least 8 characters long.').removeClass('d-none');
                return;
            }
            if (pwd !== confirm) {
                e.preventDefault();
                $mismatch.text('Passwords do not match. Please double-check.').removeClass('d-none');
                return;
            }
            $mismatch.addClass('d-none');
        });

        // 8. Instant category chip highlight on adopt page
        $('.js-filter-auto').on('change', function () {
            const $form = $(this).closest('form');
            if ($form.length) {
                $form.trigger('submit');
            }
        });

        // 9. Prevent selecting past dates in vet appointment booking
        const $apptDate = $('#appointment_date');
        if ($apptDate.length && !$apptDate.attr('min')) {
            const today = new Date();
            const yyyy = today.getFullYear();
            const mm = String(today.getMonth() + 1).padStart(2, '0');
            const dd = String(today.getDate()).padStart(2, '0');
            $apptDate.attr('min', yyyy + '-' + mm + '-' + dd);
        }

        // 10. Password show/hide toggle
        $('.js-toggle-password').on('click', function () {
            const target = $($(this).data('target'));
            if (!target.length) return;
            const isPwd = target.attr('type') === 'password';
            target.attr('type', isPwd ? 'text' : 'password');
            $(this).find('i').toggleClass('bi-eye', !isPwd).toggleClass('bi-eye-slash', isPwd);
        });

        // 11. Graceful fallback for any pet image that failed before JS finished loading
        $('img[data-fallback]').each(function () {
            const img = this;
            const applyFallback = function () {
                if (!img.dataset.fbTried && img.dataset.fallback) {
                    img.dataset.fbTried = '1';
                    img.src = img.dataset.fallback;
                }
            };
            $(img).on('error', applyFallback);
            if (img.complete && img.naturalWidth === 0) {
                applyFallback();
            }
        });
    });
})(jQuery);
