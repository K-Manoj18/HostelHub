/**
 * HostelHub Frontend Validation, jQuery Interactions & AJAX Handlers
 */
(function ($) {
    'use strict';

    const cfg = window.HOSTELHUB_CONFIG || { baseUrl: '', csrfToken: '' };

    function appUrl(path) {
        const clean = String(path || '').replace(/^\/+/, '');
        return (cfg.baseUrl || '') + '/' + clean;
    }

    function showToast(message, type) {
        const bgClass = type === 'danger' ? 'text-bg-danger'
            : type === 'warning' ? 'text-bg-warning'
            : 'text-bg-success';
        const html = `
            <div class="toast align-items-center ${bgClass} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">${$('<div>').text(message).html()}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>`;
        const $toast = $(html);
        $('#globalToastContainer').append($toast);
        const toast = new bootstrap.Toast($toast[0], { delay: 4000 });
        toast.show();
        $toast.on('hidden.bs.toast', function () { $(this).remove(); });
    }

    window.HostelHub = {
        url: appUrl,
        toast: showToast
    };

    $(function () {
        // 0. Light / Dark Theme Toggle
        function syncThemeButtons(theme) {
            const isDark = theme === 'dark';
            $('.js-theme-toggle').each(function () {
                const $btn = $(this);
                $btn.find('i').toggleClass('bi-moon', !isDark).toggleClass('bi-sun', isDark);
                const label = isDark ? 'Switch to light theme' : 'Switch to dark theme';
                $btn.attr('aria-label', label).attr('title', label);
            });
        }

        const initialTheme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
        syncThemeButtons(initialTheme);

        $(document).on('click', '.js-theme-toggle', function () {
            const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            const next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            document.documentElement.setAttribute('data-bs-theme', next);
            try {
                localStorage.setItem('hostelhub_theme', next);
            } catch (e) {}
            syncThemeButtons(next);
        });

        // 1. Mobile Sidebar Toggle
        $('#sidebarToggle').on('click', function () {
            $('#appSidebar, #sidebarBackdrop').addClass('show');
        });
        $('#sidebarClose, #sidebarBackdrop').on('click', function () {
            $('#appSidebar, #sidebarBackdrop').removeClass('show');
        });

        // 2. Confirmation Prompts for links/buttons/forms
        $(document).on('click', '[data-confirm]', function (e) {
            const msg = $(this).data('confirm');
            if (msg && !window.confirm(msg)) {
                e.preventDefault();
                return false;
            }
        });

        $(document).on('submit', 'form[data-confirm-submit]', function (e) {
            const msg = $(this).data('confirm-submit');
            if (msg && !window.confirm(msg)) {
                e.preventDefault();
                return false;
            }
        });

        // 3. Generic Client-Side Validation Helpers
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        const mobileRegex = /^[6-9][0-9]{9}$/;

        function setFieldError($input, message) {
            $input.addClass('is-invalid').removeClass('is-valid');
            const $parent = $input.parent();
            let $fb = $input.siblings('.invalid-feedback');
            if ($fb.length === 0) {
                $fb = $('<div class="invalid-feedback"></div>');
                if ($parent.hasClass('input-group')) {
                    $parent.append($fb);
                } else {
                    $fb.insertAfter($input);
                }
            }
            $fb.text(message);
        }

        // Password Show/Hide Toggle
        $(document).on('click', '.js-toggle-password', function () {
            const $btn = $(this);
            const $input = $btn.closest('.input-group').find('input');
            const $icon = $btn.find('i');
            if (!$input.length) return;

            const show = $input.attr('type') === 'password';
            $input.attr('type', show ? 'text' : 'password');
            $icon.toggleClass('bi-eye', !show).toggleClass('bi-eye-slash', show);
            $btn.attr('aria-label', show ? 'Hide password' : 'Show password');
        });

        function clearFieldError($input) {
            $input.removeClass('is-invalid');
        }

        $(document).on('input change', '.js-validate-form input, .js-validate-form select, .js-validate-form textarea', function () {
            clearFieldError($(this));
        });

        $(document).on('submit', '.js-validate-form', function (e) {
            let valid = true;
            const $form = $(this);

            $form.find('[required]').each(function () {
                const $el = $(this);
                const val = $.trim($el.val() || '');
                if (!val) {
                    setFieldError($el, 'This field is required.');
                    valid = false;
                }
            });

            $form.find('input[type="email"]').each(function () {
                const $el = $(this);
                const val = $.trim($el.val() || '');
                if (val && !emailRegex.test(val)) {
                    setFieldError($el, 'Please enter a valid email address.');
                    valid = false;
                }
            });

            $form.find('.js-mobile').each(function () {
                const $el = $(this);
                const val = $.trim($el.val() || '');
                if (val && !mobileRegex.test(val)) {
                    setFieldError($el, 'Enter a valid 10-digit mobile number starting with 6-9.');
                    valid = false;
                }
            });

            $form.find('.js-score').each(function () {
                const $el = $(this);
                const num = parseFloat($el.val());
                if (isNaN(num) || num <= 0 || num > 100) {
                    setFieldError($el, 'Enter a valid percentage (0.1 - 100) or CGPA.');
                    valid = false;
                }
            });

            // Password confirmation check
            const $pass = $form.find('#regPassword');
            const $confirm = $form.find('#regConfirmPassword');
            if ($pass.length && $confirm.length) {
                if ($pass.val().length < 6) {
                    setFieldError($pass, 'Password must be at least 6 characters.');
                    valid = false;
                }
                if ($pass.val() !== $confirm.val()) {
                    setFieldError($confirm, 'Passwords do not match.');
                    valid = false;
                }
            }

            // Leave date validation: end_date >= start_date
            const $startDate = $form.find('#leaveStartDate');
            const $endDate = $form.find('#leaveEndDate');
            if ($startDate.length && $endDate.length && $startDate.val() && $endDate.val()) {
                if ($endDate.val() < $startDate.val()) {
                    setFieldError($endDate, 'End date cannot be earlier than start date.');
                    valid = false;
                }
            }

            // Payment amount validation
            const $payAmount = $form.find('#paymentAmount');
            if ($payAmount.length) {
                const maxPending = parseFloat($payAmount.data('max-pending') || 0);
                const amt = parseFloat($payAmount.val());
                if (isNaN(amt) || amt <= 0) {
                    setFieldError($payAmount, 'Enter a payment amount greater than zero.');
                    valid = false;
                } else if (amt > maxPending) {
                    setFieldError($payAmount, 'Payment amount cannot exceed pending fee of ₹' + maxPending.toFixed(2) + '.');
                    valid = false;
                }
            }

            if (!valid) {
                e.preventDefault();
                showToast('Please correct the highlighted form errors.', 'danger');
            }
        });

        // 4. Admission Form: Dynamic Course Fee Preview
        $('#admissionCourse').on('change', function () {
            const fee = parseFloat($(this).find(':selected').data('fee') || 0);
            if (fee > 0) {
                $('#courseFeePreview').text('₹' + fee.toLocaleString('en-IN', { minimumFractionDigits: 2 }));
                $('#courseFeeBox').slideDown(150);
            } else {
                $('#courseFeeBox').slideUp(150);
            }
        });

        // 5. Fee Payment: Dynamic Remaining Balance Calculation
        $('#paymentAmount').on('input', function () {
            const maxPending = parseFloat($(this).data('max-pending') || 0);
            const amt = parseFloat($(this).val());
            const $rem = $('#remainingAfterPay');
            if (isNaN(amt) || amt < 0) {
                $rem.text('₹' + maxPending.toFixed(2));
                return;
            }
            const remaining = Math.max(0, maxPending - amt);
            $rem.text('₹' + remaining.toLocaleString('en-IN', { minimumFractionDigits: 2 }));
        });

        $('#payFullPendingBtn').on('click', function () {
            const maxPending = parseFloat($('#paymentAmount').data('max-pending') || 0);
            if (maxPending > 0) {
                $('#paymentAmount').val(maxPending.toFixed(2)).trigger('input');
            }
        });

        // 6. AJAX Room Filtering (Student Rooms Browser & Hostel Application Availability)
        function fetchRoomsAjax(targetContainerSelector, params) {
            const $container = $(targetContainerSelector);
            if (!$container.length) return;

            $container.html('<div class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading rooms...</div>');
            $.ajax({
                url: appUrl('actions/ajax-rooms.php'),
                method: 'GET',
                dataType: 'json',
                data: params
            }).done(function (res) {
                if (!res.success || !res.rooms || res.rooms.length === 0) {
                    $container.html('<div class="alert alert-light border text-muted mb-0">No hostel rooms match the selected filter.</div>');
                    return;
                }
                let html = '<div class="row g-3">';
                res.rooms.forEach(function (r) {
                    const free = Math.max(0, parseInt(r.capacity, 10) - parseInt(r.occupied_beds, 10));
                    const pct = r.capacity > 0 ? Math.round((r.occupied_beds / r.capacity) * 100) : 0;
                    const badge = r.status === 'Available'
                        ? '<span class="badge bg-success-subtle text-success border border-success-subtle">Available</span>'
                        : r.status === 'Maintenance'
                            ? '<span class="badge bg-secondary-subtle text-secondary border">Maintenance</span>'
                            : '<span class="badge bg-danger-subtle text-danger border border-danger-subtle">Full</span>';

                    html += `
                    <div class="col-md-6 col-xl-4">
                        <div class="card h-100 shadow-xs">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h6 class="fw-bold mb-0">Room ${$('<div>').text(r.room_number).html()}</h6>
                                        <small class="text-muted">${$('<div>').text(r.block_name).html()}</small>
                                    </div>
                                    ${badge}
                                </div>
                                <div class="d-flex justify-content-between small my-2">
                                    <span class="text-muted">Type: <strong class="text-dark">${$('<div>').text(r.room_type).html()}</strong></span>
                                    <span class="text-muted">Fee: <strong class="text-primary">₹${parseFloat(r.hostel_fee).toLocaleString('en-IN')}</strong></span>
                                </div>
                                <div class="small text-muted mb-1">Occupancy: ${r.occupied_beds} / ${r.capacity} beds (${free} free)</div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar ${free > 0 ? 'bg-success' : 'bg-danger'}" style="width: ${pct}%"></div>
                                </div>
                            </div>
                        </div>
                    </div>`;
                });
                html += '</div>';
                $container.html(html);
            }).fail(function () {
                $container.html('<div class="alert alert-danger mb-0">Could not retrieve room availability. Please try again.</div>');
            });
        }

        if ($('#ajaxRoomsGrid').length) {
            const loadFilteredRooms = function () {
                fetchRoomsAjax('#ajaxRoomsGrid', {
                    block: $('#filterBlock').val(),
                    room_type: $('#filterRoomType').val(),
                    status: $('#filterStatus').val()
                });
            };
            $('#filterBlock, #filterRoomType, #filterStatus').on('change', loadFilteredRooms);
            loadFilteredRooms();
        }

        // Hostel Application: Check live availability for chosen room type via AJAX
        $('#preferredRoomType').on('change', function () {
            const type = $(this).val();
            const $box = $('#roomTypeAvailabilityBox');
            if (!type) {
                $box.html('<span class="text-muted small">Select a room type to inspect live availability and fee rates.</span>');
                return;
            }
            $box.html('<span class="text-muted small"><span class="spinner-border spinner-border-sm me-1"></span>Checking live availability...</span>');
            $.getJSON(appUrl('actions/ajax-rooms.php'), { room_type: type, status: 'Available' })
                .done(function (res) {
                    if (res.success && res.rooms.length > 0) {
                        const totalFree = res.rooms.reduce((acc, r) => acc + Math.max(0, r.capacity - r.occupied_beds), 0);
                        const sampleFee = parseFloat(res.rooms[0].hostel_fee).toLocaleString('en-IN');
                        $box.html(`
                            <div class="alert alert-success py-2 px-3 mb-0 small">
                                <i class="bi bi-check-circle-fill me-1"></i>
                                <strong>${res.rooms.length}</strong> ${type} room(s) currently available (${totalFree} vacant bed(s)).
                                Standard annual fee from <strong>₹${sampleFee}</strong>.
                            </div>
                        `);
                    } else {
                        $box.html(`
                            <div class="alert alert-warning py-2 px-3 mb-0 small">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                No ${type} rooms have vacant beds right now. You may still submit a request or choose another type.
                            </div>
                        `);
                    }
                });
        });

        // 7. AJAX Student Profile Update
        $('#ajaxProfileForm').on('submit', function (e) {
            const $form = $(this);
            // If native/client validation already failed, abort
            if ($form.find('.is-invalid').length > 0) {
                e.preventDefault();
                return;
            }
            e.preventDefault();
            const $btn = $form.find('button[type="submit"]');
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                data: $form.serialize()
            }).done(function (res) {
                showToast(res.message || 'Profile updated.', res.success ? 'success' : 'danger');
            }).fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to update profile.';
                showToast(msg, 'danger');
            }).always(function () {
                $btn.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i> Save Changes');
            });
        });
    });
})(jQuery);
