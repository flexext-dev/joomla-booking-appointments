(function () {
    'use strict';

    function initBooking(root) {
        if (!root || root.dataset.flxInit === '1') {
            return;
        }
        root.dataset.flxInit = '1';

        var slotsUrl = root.getAttribute('data-slots-url') || '';
        var submitUrl = root.getAttribute('data-submit-url') || '';
        var dateInput = root.querySelector('[data-flx-bk-date]');
        var timeInput = root.querySelector('[data-flx-bk-time]');
        var slotsBox = root.querySelector('[data-flx-bk-slots]');
        var form = root.querySelector('[data-flx-bk-form]');
        var feedback = root.querySelector('[data-flx-bk-feedback]');
        var submitBtn = root.querySelector('[data-flx-bk-submit]');

        var lblLoading = root.getAttribute('data-lbl-loading') || 'Loading available times...';
        var lblNoSlots = root.getAttribute('data-lbl-noslots') || 'No available time slots for this date.';
        var lblSelectSlot = root.getAttribute('data-lbl-select-slot') || 'Please select an available time slot.';
        var lblIcs = root.getAttribute('data-lbl-ics') || 'Download .ICS Calendar Invite';

        function showFeedback(kind, message, icsUrl) {
            if (!feedback) {
                return;
            }
            feedback.className = 'flx-bk-feedback ' + (kind === 'ok' ? 'flx-bk-alert-ok' : 'flx-bk-alert-err');
            feedback.textContent = '';
            var p = document.createElement('div');
            p.textContent = message;
            feedback.appendChild(p);
            if (icsUrl) {
                var a = document.createElement('a');
                a.className = 'flx-bk-ics-link';
                a.href = icsUrl;
                a.textContent = lblIcs;
                feedback.appendChild(a);
            }
            feedback.hidden = false;
            feedback.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        function renderSlots(slots) {
            if (!slotsBox || !timeInput) {
                return;
            }
            slotsBox.textContent = '';
            timeInput.value = '';

            if (!slots || !slots.length) {
                var msg = document.createElement('p');
                msg.className = 'flx-bk-slot-msg';
                msg.textContent = lblNoSlots;
                slotsBox.appendChild(msg);
                return;
            }

            for (var i = 0; i < slots.length; i++) {
                (function (slot) {
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'flx-bk-slot-btn';
                    btn.setAttribute('role', 'radio');
                    btn.setAttribute('aria-checked', 'false');
                    btn.textContent = slot.start;
                    btn.addEventListener('click', function () {
                        var all = slotsBox.querySelectorAll('.flx-bk-slot-btn');
                        for (var j = 0; j < all.length; j++) {
                            all[j].classList.remove('is-selected');
                            all[j].setAttribute('aria-checked', 'false');
                        }
                        btn.classList.add('is-selected');
                        btn.setAttribute('aria-checked', 'true');
                        timeInput.value = slot.start;
                    });
                    slotsBox.appendChild(btn);
                })(slots[i]);
            }
        }

        function loadSlots() {
            if (!dateInput || !slotsBox || !slotsUrl) {
                return;
            }
            var date = dateInput.value;
            if (!date) {
                return;
            }
            slotsBox.textContent = '';
            var loading = document.createElement('p');
            loading.className = 'flx-bk-slot-msg';
            loading.textContent = lblLoading;
            slotsBox.appendChild(loading);

            var sep = slotsUrl.indexOf('?') === -1 ? '?' : '&';
            window.fetch(slotsUrl + sep + 'date=' + encodeURIComponent(date), { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    renderSlots(data && data.slots ? data.slots : []);
                })
                .catch(function () {
                    renderSlots([]);
                });
        }

        if (dateInput) {
            dateInput.addEventListener('change', loadSlots);
            loadSlots();
        }

        if (form && submitUrl) {
            form.addEventListener('submit', function (ev) {
                ev.preventDefault();
                if (!timeInput || !timeInput.value) {
                    showFeedback('err', lblSelectSlot, '');
                    return;
                }
                if (submitBtn) {
                    submitBtn.disabled = true;
                }
                var fd = new window.FormData(form);
                window.fetch(submitUrl, {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin'
                })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (res && res.ok) {
                            showFeedback('ok', res.message + ' (' + res.booking_ref + ' · ' + res.booking_date + ' ' + res.start_time + ')', res.ics_url || '');
                            form.reset();
                            if (dateInput && res.booking_date) {
                                dateInput.value = res.booking_date;
                            }
                            loadSlots();
                        } else {
                            showFeedback('err', (res && res.error) ? res.error : 'Booking failed.', '');
                        }
                    })
                    .catch(function () {
                        showFeedback('err', 'Network error while submitting booking.', '');
                    })
                    .finally(function () {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                        }
                    });
            });
        }
    }

    function boot() {
        var nodes = document.querySelectorAll('[data-flx-booking="1"]');
        for (var i = 0; i < nodes.length; i++) {
            initBooking(nodes[i]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
