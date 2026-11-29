(function () {
    'use strict';

    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var money = function (n) {
        return 'GH₵' + Number(n).toLocaleString('en-GH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };

    var swalDark = {
        background: '#1A1A1A',
        color: '#FFFFFF',
        confirmButtonColor: '#FFFFFF',
        cancelButtonColor: '#333333',
        customClass: {
            confirmButton: 'swal-confirm',
            cancelButton: 'swal-cancel',
            popup: 'swal-ask'
        }
    };

    function askSwal(opts) {
        if (typeof Swal === 'undefined') {
            return Promise.resolve({ isConfirmed: window.confirm(opts.text || opts.title || 'Continue?') });
        }
        return Swal.fire(Object.assign({}, swalDark, opts, {
            confirmButtonText: opts.confirmButtonText || 'Confirm',
            cancelButtonText: opts.cancelButtonText || 'Cancel',
            showCancelButton: opts.showCancelButton !== false
        }));
    }

    /* ---------- Toast ---------- */
    var toastEl = document.querySelector('[data-toast]');
    var toastTimer;
    function toast(message) {
        if (!message) return;
        if (typeof Swal !== 'undefined') {
            Swal.fire(Object.assign({}, swalDark, {
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                showCancelButton: false,
                timer: 3200,
                timerProgressBar: true,
                title: message
            }));
            return;
        }
        if (!toastEl) return;
        toastEl.textContent = message;
        toastEl.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toastEl.hidden = true; }, 3500);
    }

    /* ---------- SweetAlert confirms for data-confirm forms ---------- */
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) return;
        if (form.getAttribute('data-confirmed') === '1') {
            form.removeAttribute('data-confirmed');
            return;
        }
        e.preventDefault();
        e.stopImmediatePropagation();
        var msg = form.getAttribute('data-confirm') || 'Are you sure?';
        askSwal({
            title: 'Please confirm',
            text: msg,
            icon: 'warning',
            confirmButtonText: 'Yes, continue',
            confirmButtonColor: '#FFFFFF'
        }).then(function (res) {
            if (!res.isConfirmed) return;
            form.setAttribute('data-confirmed', '1');
            if (typeof form.requestSubmit === 'function') form.requestSubmit();
            else form.submit();
        });
    }, true);

    function post(form) {
        var data = new FormData(form);
        if (!data.has('csrf_token')) data.append('csrf_token', csrf);
        return fetch(form.action, {
            method: 'POST',
            body: data,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            credentials: 'same-origin'
        }).then(function (r) { return r.json(); });
    }

    function clearErrors(form) {
        form.querySelectorAll('.field-error').forEach(function (el) { el.remove(); });
        form.querySelectorAll('.has-error').forEach(function (el) { el.classList.remove('has-error'); });
    }

    function showErrors(form, errors) {
        Object.keys(errors || {}).forEach(function (name) {
            var input = form.querySelector('[name="' + name + '"]');
            var label = input && input.closest('label');
            if (!label) return;
            label.classList.add('has-error');
            var msg = document.createElement('span');
            msg.className = 'field-error';
            msg.textContent = errors[name];
            label.appendChild(msg);
        });
    }

    /* JS validation first; HTML required/type stay as no-JS fallback. */
    document.querySelectorAll('form').forEach(function (form) {
        form.setAttribute('novalidate', 'novalidate');
    });

    function fieldLabel(el) {
        var label = el.closest('label');
        if (!label) return 'This field';
        var text = (label.childNodes[0] && label.childNodes[0].textContent || '').trim();
        return text || 'This field';
    }

    function clientValidate(form) {
        var errors = {};
        var seenRadio = {};
        form.querySelectorAll('input, select, textarea').forEach(function (el) {
            if (el.disabled || el.type === 'hidden' || el.type === 'submit' || el.type === 'button' || el.type === 'file') return;
            var name = el.name;
            if (!name || name === 'csrf_token') return;

            if (el.type === 'radio') {
                if (seenRadio[name]) return;
                seenRadio[name] = true;
                var group = form.querySelectorAll('[name="' + name + '"]');
                var needed = Array.prototype.some.call(group, function (r) { return r.hasAttribute('required'); });
                var checked = Array.prototype.some.call(group, function (r) { return r.checked; });
                if (needed && !checked) errors[name] = 'Please choose an option.';
                return;
            }

            if (el.type === 'checkbox') {
                if (el.hasAttribute('required') && !el.checked) {
                    errors[name] = 'Please confirm this before continuing.';
                }
                return;
            }

            var val = String(el.value || '').trim();
            if (el.hasAttribute('required') && !val) {
                errors[name] = 'Please enter your ' + fieldLabel(el).toLowerCase() + '.';
            }
            if (val && (el.type === 'email' || name === 'email') && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
                errors[name] = 'Please enter a valid email address.';
            }
            var min = parseInt(el.getAttribute('minlength') || '0', 10);
            if (val && min > 0 && val.length < min) {
                errors[name] = 'Please enter at least ' + min + ' characters.';
            }
            if (name === 'phone' && val && !/^\+?[0-9 ]{7,16}$/.test(val)) {
                errors[name] = 'Please enter a phone number, e.g. 024 123 4567.';
            }
            if ((el.hasAttribute('data-password') || name === 'password') && val) {
                if (val.length < 8 || !/[A-Za-z]/.test(val) || !/[0-9]/.test(val)) {
                    errors[name] = 'Use at least 8 characters, with a letter and a number.';
                }
            }
            if (el.hasAttribute('data-password-confirm')) {
                var pw = form.querySelector('[data-password]');
                if (pw && val !== pw.value) {
                    errors[name] = 'The two passwords don\'t match.';
                }
            }
        });
        return errors;
    }

    /* ---------- Admin: show image as soon as a file is chosen ---------- */
    document.addEventListener('change', function (e) {
        var input = e.target;
        if (!input.matches('input[type="file"][data-preview], input[type="file"][accept*="image"]')) return;
        var file = input.files && input.files[0];
        if (!file || !file.type.match(/^image\//)) return;
        var box = input.parentElement.querySelector('[data-file-preview]')
            || input.previousElementSibling;
        if (!box || box.tagName !== 'IMG') {
            box = document.createElement('img');
            box.className = 'hero-preview';
            box.setAttribute('data-file-preview', '');
            input.parentElement.insertBefore(box, input);
        }
        var current = input.parentElement.querySelector('[data-preview-current]');
        if (current) current.hidden = true;
        box.hidden = false;
        box.alt = 'Preview';
        var reader = new FileReader();
        reader.onload = function () { box.src = reader.result; };
        reader.readAsDataURL(file);
    });

    /* ---------- Admin: Menu button on small screens ---------- */
    var adminToggle = document.querySelector('[data-admin-toggle]');
    function setAdminMenu(open) {
        document.body.classList.toggle('admin-menu-open', open);
        if (adminToggle) {
            adminToggle.setAttribute('aria-expanded', open);
            adminToggle.textContent = open ? 'Close' : 'Menu';
        }
    }
    if (adminToggle) {
        adminToggle.addEventListener('click', function () {
            setAdminMenu(!document.body.classList.contains('admin-menu-open'));
        });
    }

    /* ---------- Admin: save forms and switch pages without a full reload ---------- */
    var adminMain = document.querySelector('.admin-body .admin-main');
    if (adminMain) {
        var loadAdminPage = function (url, push) {
            adminMain.classList.add('is-loading');
            return fetch(url, { credentials: 'same-origin' }).then(function (r) {
                if (!r.ok || r.url.indexOf('/views/admin/') === -1) throw new Error('reload');
                return r.text().then(function (html) { return [r.url, html]; });
            }).then(function (res) {
                var doc = new DOMParser().parseFromString(res[1], 'text/html');
                var main = doc.querySelector('.admin-main');
                var nav = doc.querySelector('.admin-nav');
                if (!main) throw new Error('reload');
                adminMain.innerHTML = main.innerHTML;
                if (nav) document.querySelector('.admin-nav').innerHTML = nav.innerHTML;
                document.title = doc.title;
                if (push) history.pushState({ admin: true }, '', res[0]);
                adminMain.classList.remove('is-loading');
                setAdminMenu(false);
                window.scrollTo(0, 0);
                initAvailabilityCalendar();
            }).catch(function () { window.location.href = url; });
        };

        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (e.defaultPrevented || form.hasAttribute('data-ajax-form') || form.hasAttribute('data-calendar-save')
                || (form.hasAttribute('data-confirm') && form.getAttribute('data-confirmed') !== '1')
                || form.method.toLowerCase() !== 'post' || !form.closest('.admin-main')) return;
            e.preventDefault();
            clearErrors(form);
            var localErrors = clientValidate(form);
            if (Object.keys(localErrors).length) {
                showErrors(form, localErrors);
                toast('Please check the highlighted fields.');
                return;
            }
            var data = new FormData(form, e.submitter || undefined);
            if (!data.has('csrf_token')) data.append('csrf_token', csrf);
            adminMain.classList.add('is-loading');
            fetch(form.action, {
                method: 'POST', body: data, credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (res.ok) {
                    loadAdminPage(res.redirect || window.location.href, res.redirect && res.redirect !== window.location.href);
                    return;
                }
                adminMain.classList.remove('is-loading');
                showErrors(form, res.errors);
                toast(res.message || 'Please check the highlighted fields.');
            }).catch(function () {
                adminMain.classList.remove('is-loading');
                form.submit();
            });
        });

        document.addEventListener('click', function (e) {
            var a = e.target.closest('a');
            if (!a || e.metaKey || e.ctrlKey || e.shiftKey || a.target || a.hasAttribute('download')) return;
            var url = new URL(a.href, window.location.href);
            if (url.origin !== window.location.origin || url.pathname.indexOf('/views/admin/') === -1 || url.hash) return;
            e.preventDefault();
            loadAdminPage(url.href, true);
        });

        window.addEventListener('popstate', function () { loadAdminPage(window.location.href, false); });
    }

    /* ---------- Admin order: rider fields only for "Out for delivery" ---------- */
    document.addEventListener('change', function (e) {
        if (e.target.name !== 'status') return;
        var rider = e.target.form && e.target.form.querySelector('[data-rider-fields]');
        if (rider) rider.hidden = e.target.value !== 'shipped';
    });
    function syncRider() {
        var rider = document.querySelector('[data-rider-fields]');
        if (rider) rider.hidden = rider.closest('form').querySelector('[name="status"]').value !== 'shipped';
    }
    syncRider();
    if (adminMain) new MutationObserver(syncRider).observe(adminMain, { childList: true });

    /* ---------- Customer order page: follow status changes live ---------- */
    var liveOrder = document.querySelector('[data-live-order]');
    if (liveOrder) {
        setInterval(function () {
            if (document.hidden) return;
            fetch(window.location.href, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
                var fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-live-order]');
                if (fresh && fresh.innerHTML !== liveOrder.innerHTML) {
                    liveOrder.innerHTML = fresh.innerHTML;
                    toast('Your order has been updated.');
                }
            }).catch(function () {});
        }, 15000);
    }

    /* ---------- Sign-up password hint (visual only; submit uses JS validate) ---------- */
    var regForm = document.querySelector('form[data-register-form]');
    if (regForm) {
        var pw = regForm.querySelector('[data-password]');
        var rules = regForm.querySelector('[data-password-rules]');
        if (pw && rules) {
            pw.addEventListener('input', function () {
                var ok = pw.value.length >= 8 && /[A-Za-z]/.test(pw.value) && /[0-9]/.test(pw.value);
                rules.classList.toggle('rule-ok', ok);
            });
        }
    }

    function applyWishlistHeart(form, on) {
        var op = form.querySelector('[data-wish-op]');
        var btn = form.querySelector('.wish-heart, .wish-heart-inline');
        if (op) op.value = on ? 'remove' : 'add';
        if (btn) {
            btn.classList.toggle('is-on', !!on);
            var label = on ? 'Remove from wishlist' : 'Save to wishlist';
            btn.setAttribute('aria-label', label);
            btn.setAttribute('title', on ? 'Saved' : 'Save');
            if (btn.classList.contains('wish-heart-inline')) {
                var text = btn.querySelector('[data-wish-label]');
                if (text) text.textContent = on ? 'Saved' : 'Save to wishlist';
            }
        }
    }

    /* ---------- Forms sent without reloading ---------- */
    document.querySelectorAll('form[data-ajax-form]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var btn = form.querySelector('[type="submit"]');
            if (btn) btn.disabled = true;
            clearErrors(form);
            var localErrors = clientValidate(form);
            if (Object.keys(localErrors).length) {
                showErrors(form, localErrors);
                toast('Please check the highlighted fields.');
                if (btn) btn.disabled = false;
                return;
            }
            post(form).then(function (res) {
                if (res.ok && form.hasAttribute('data-wishlist-heart')) {
                    applyWishlistHeart(form, !!res.on_wishlist);
                    toast(res.message || (res.on_wishlist ? 'Saved.' : 'Removed.'));
                    if (btn) btn.disabled = false;
                    return;
                }
                if (res.ok && res.redirect) {
                    window.location.href = res.redirect;
                    return;
                }
                showErrors(form, res.errors);
                toast(res.message || 'Please check the highlighted fields.');
                if (btn) btn.disabled = false;
            }).catch(function () {
                form.submit();
            });
        });
    });

    /* Non-ajax storefront forms: same JS validation (HTML required is fallback only). */
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-ajax-form') || form.hasAttribute('data-calendar-save')) return;
        if (form.closest('.admin-body')) return;
        if (form.getAttribute('data-confirmed') === '1') return;
        clearErrors(form);
        var errors = clientValidate(form);
        if (!Object.keys(errors).length) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        showErrors(form, errors);
        toast('Please check the highlighted fields.');
    }, true);

    /* ---------- Cart confirm modal (reference layout, ASK colours) ---------- */
    var cartModal = document.querySelector('[data-cart-modal]');
    var QUIET_KEY = 'ask_cart_quiet';
    var NUDGED_KEY = 'ask_cart_nudged';
    if (window.location.pathname.indexOf('/cart.php') !== -1 || window.location.pathname.indexOf('/checkout.php') !== -1) {
        sessionStorage.removeItem(QUIET_KEY);
        sessionStorage.removeItem(NUDGED_KEY);
    }

    function updateCartBadge(count) {
        var badge = document.querySelector('[data-cart-count]');
        var cartLink = document.querySelector('.cart-link');
        if (badge && count !== undefined) {
            badge.textContent = count;
            badge.hidden = count < 1;
        }
        if (cartLink && count > 0) {
            cartLink.classList.remove('cart-pulse');
            void cartLink.offsetWidth;
            cartLink.classList.add('cart-pulse');
        }
        var inCart = document.querySelector('[data-qty-in-cart]');
        if (inCart) {
            if (count > 0) {
                inCart.hidden = false;
                inCart.textContent = '(' + count + ' in cart)';
            } else {
                inCart.hidden = true;
            }
        }
    }

    function openCartModal(res) {
        if (!cartModal || !res || !res.ok) return;
        var item = res.item || {};
        var msg = cartModal.querySelector('[data-cart-modal-msg]');
        var title = cartModal.querySelector('[data-cart-modal-title]');
        var variant = cartModal.querySelector('[data-cart-modal-variant]');
        var img = cartModal.querySelector('[data-cart-modal-img]');
        var view = cartModal.querySelector('[data-cart-modal-view]');
        var checkout = cartModal.querySelector('[data-cart-modal-checkout]');
        if (msg) msg.textContent = res.message || 'Item added to your cart.';
        if (title) title.textContent = item.title || 'Print';
        if (variant) {
            var bits = [item.variant_label, item.frame_label].filter(Boolean);
            if (item.qty && item.qty > 1) bits.push('Qty ' + item.qty);
            variant.textContent = bits.join(' · ');
        }
        if (img) {
            if (item.image) {
                img.src = item.image;
                img.alt = item.title || '';
                img.hidden = false;
            } else {
                img.hidden = true;
            }
        }
        if (view) view.href = (window.ASK_BASE || '/') + 'views/cart.php';
        if (checkout) checkout.href = (window.ASK_BASE || '/') + 'views/checkout.php';
        if (typeof cartModal.showModal === 'function') cartModal.showModal();
        else cartModal.setAttribute('open', '');
    }

    function closeCartModal() {
        if (!cartModal) return;
        if (typeof cartModal.close === 'function') cartModal.close();
        else cartModal.removeAttribute('open');
    }

    function shouldShowCartModal(count) {
        var quiet = sessionStorage.getItem(QUIET_KEY) === '1';
        if (!quiet) return true;
        /* After Continue shopping: stay quiet until 2 items, then nudge once */
        if (count >= 2 && sessionStorage.getItem(NUDGED_KEY) !== '1') {
            sessionStorage.setItem(NUDGED_KEY, '1');
            return true;
        }
        return false;
    }

    if (cartModal) {
        cartModal.querySelectorAll('[data-cart-modal-close], [data-cart-modal-continue]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                sessionStorage.setItem(QUIET_KEY, '1');
                closeCartModal();
            });
        });
        cartModal.addEventListener('click', function (e) {
            if (e.target === cartModal) {
                sessionStorage.setItem(QUIET_KEY, '1');
                closeCartModal();
            }
        });
        cartModal.querySelectorAll('[data-cart-modal-view], [data-cart-modal-checkout]').forEach(function (a) {
            a.addEventListener('click', function () {
                sessionStorage.removeItem(QUIET_KEY);
                sessionStorage.removeItem(NUDGED_KEY);
            });
        });
    }

    /* ---------- Qty steppers ---------- */
    document.querySelectorAll('[data-qty-stepper]').forEach(function (wrap) {
        var input = wrap.querySelector('input[name="qty"]');
        if (!input) return;
        var form = wrap.closest('form[data-qty-form]');
        var minus = wrap.querySelector('[data-qty-minus]');
        var plus = wrap.querySelector('[data-qty-plus]');
        function clamp() {
            var min = parseInt(input.min || '1', 10);
            var max = parseInt(input.max || '99', 10);
            var v = parseInt(input.value || '1', 10);
            if (isNaN(v)) v = min;
            input.value = Math.min(max, Math.max(min, v));
        }
        function bump(delta) {
            input.value = parseInt(input.value || '1', 10) + delta;
            clamp();
            if (form) form.submit();
        }
        if (minus) minus.addEventListener('click', function () { bump(-1); });
        if (plus) plus.addEventListener('click', function () { bump(1); });
        if (form) {
            input.addEventListener('change', function () { clamp(); form.submit(); });
        }
    });

    /* ---------- Add to cart / Buy it now ---------- */
    var cartForm = document.querySelector('form[data-cart-form]');
    if (cartForm) {
        var buyIntent = 'add';
        var licenseModal = document.querySelector('[data-license-modal]');
        var licenseAgreed = cartForm.querySelector('[data-license-agreed]');
        var pendingSubmit = false;

        cartForm.querySelectorAll('[data-buy-now], button[value="buy_now"]').forEach(function (btn) {
            btn.addEventListener('click', function () { buyIntent = 'buy_now'; });
        });
        cartForm.querySelectorAll('button[value="add"], button[type="submit"]:not([data-buy-now]):not([value="buy_now"])').forEach(function (btn) {
            btn.addEventListener('click', function () { buyIntent = 'add'; });
        });

        function selectedMedium() {
            var el = cartForm.querySelector('input[name="medium"]:checked');
            return el ? el.value : '';
        }

        function submitCart() {
            var data = new FormData(cartForm);
            if (!data.has('csrf_token')) data.append('csrf_token', csrf);
            if (buyIntent === 'buy_now') {
                data.set('op', 'buy_now');
                data.set('buy_now', '1');
            } else {
                data.set('op', 'add');
            }
            fetch(cartForm.action, {
                method: 'POST',
                body: data,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                credentials: 'same-origin'
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (!res.ok) {
                    toast(res.message || 'Could not add to cart.');
                    return;
                }
                updateCartBadge(res.count);
                if (res.buy_now && res.redirect) {
                    window.location.href = res.redirect;
                    return;
                }
                if (shouldShowCartModal(res.count)) openCartModal(res);
            }).catch(function () { cartForm.submit(); });
        }

        function openLicenseModal() {
            if (!licenseModal) {
                submitCart();
                return;
            }
            var body = licenseModal.querySelector('[data-license-body]');
            var check = licenseModal.querySelector('[data-license-check]');
            var go = licenseModal.querySelector('[data-license-continue]');
            if (body) body.textContent = cartForm.getAttribute('data-license-text') || '';
            if (check) check.checked = false;
            if (go) go.disabled = true;
            pendingSubmit = true;
            if (typeof licenseModal.showModal === 'function') licenseModal.showModal();
            else licenseModal.removeAttribute('hidden');
        }

        if (licenseModal) {
            var check = licenseModal.querySelector('[data-license-check]');
            var go = licenseModal.querySelector('[data-license-continue]');
            if (check && go) {
                check.addEventListener('change', function () { go.disabled = !check.checked; });
            }
            if (go) {
                go.addEventListener('click', function () {
                    if (!check || !check.checked) return;
                    if (licenseAgreed) licenseAgreed.value = '1';
                    pendingSubmit = false;
                    licenseModal.close();
                    submitCart();
                });
            }
            licenseModal.querySelectorAll('[data-license-close]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    pendingSubmit = false;
                    licenseModal.close();
                });
            });
        }

        cartForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (selectedMedium() === 'softcopy' && (!licenseAgreed || licenseAgreed.value !== '1')) {
                openLicenseModal();
                return;
            }
            submitCart();
        });
        initVariantPicker(cartForm);
        initStageZoom();
    }

    /* ---------- Variant picker with live price and preview ---------- */
    function initVariantPicker(form) {
        var variants = JSON.parse(form.getAttribute('data-variants') || '[]');
        if (!variants.length) return;

        var sizeBox = form.querySelector('[data-size-options]');
        var idInput = form.querySelector('[data-variant-id]');
        var priceEl = form.querySelector('[data-price]');
        var noteEl = form.querySelector('[data-price-note]');
        var frameField = form.querySelector('[data-frame-field]');
        var frameHint = form.querySelector('[data-frame-hint]');
        var stageFrame = document.querySelector('[data-stage-frame]');
        var caption = document.querySelector('[data-stage-caption]');

        function checked(name) {
            var el = form.querySelector('input[name="' + name + '"]:checked');
            return el ? el.value : null;
        }

        function renderSizes() {
            var medium = checked('medium');
            var previous = sizeBox.querySelector('input:checked');
            var prevSize = previous ? previous.value : null;
            var list = variants.filter(function (v) { return v.medium === medium; });
            sizeBox.innerHTML = '';
            list.forEach(function (v, i) {
                var label = document.createElement('label');
                label.className = 'option';
                label.innerHTML = '<input type="radio" name="size" value=""><span></span>';
                label.querySelector('input').value = v.size;
                label.querySelector('span').textContent = v.size;
                if (v.size === prevSize || (!prevSize && i === 0)) label.querySelector('input').checked = true;
                sizeBox.appendChild(label);
            });
            if (!sizeBox.querySelector('input:checked') && sizeBox.querySelector('input')) {
                sizeBox.querySelector('input').checked = true;
            }
        }

        function update() {
            var medium = checked('medium');
            var size = checked('size');
            var v = variants.filter(function (x) { return x.medium === medium && x.size === size; })[0];
            var noFramePreview = medium === 'acrylic' || medium === 'softcopy';

            if (frameField) {
                frameField.querySelectorAll('input[name="preview_frame"]').forEach(function (i) {
                    i.disabled = noFramePreview && i.value !== 'none';
                });
                if (noFramePreview) {
                    var noneInput = frameField.querySelector('input[value="none"]');
                    if (noneInput) noneInput.checked = true;
                }
                if (frameHint) frameHint.hidden = !noFramePreview;
            }

            var frameEl = form.querySelector('input[name="preview_frame"]:checked');
            var frame = frameEl ? frameEl.value : 'none';
            if (!v) { priceEl.textContent = '-'; idInput.value = ''; return; }

            idInput.value = v.id;
            priceEl.textContent = money(v.price);
            noteEl.textContent = medium === 'softcopy' ? 'Digital download · same size as print' : 'Ships unframed';

            if (stageFrame) {
                var sizeScale = { A1: 20, A2: 16, A4: 10 };
                var longest = sizeScale[size] || ((size.match(/\d+/g) || [10]).map(Number).sort(function (a, b) { return b - a; })[0]);
                var width = Math.min(68, Math.max(38, 28 + longest * 1.35));
                stageFrame.style.setProperty('--stage-w', width + '%');
                var showFrame = !noFramePreview && frame !== 'none';
                stageFrame.className = 'stage-frame medium-' + medium + (showFrame ? ' frame-' + frame : '');
                if (caption) {
                    caption.textContent = size + ' · ' + medium + (showFrame ? ' · ' + frame + ' frame preview' : ' · unframed');
                }
            }
        }

        var firstMedium = form.querySelector('input[name="medium"]');
        if (firstMedium) firstMedium.checked = true;
        renderSizes();
        update();

        form.addEventListener('change', function (e) {
            if (e.target.name === 'medium') renderSizes();
            update();
        });
    }

    /* ---------- Print stage: zoom + pan ---------- */
    function initStageZoom() {
        var zoomEl = document.querySelector('[data-stage-zoom]');
        if (!zoomEl) return;
        var scale = 1;
        var x = 0;
        var y = 0;
        var dragging = false;
        var lastX = 0;
        var lastY = 0;
        var resetBtn = document.querySelector('[data-zoom-reset]');

        function apply() {
            zoomEl.style.transform = 'translate(' + x + 'px,' + y + 'px) scale(' + scale + ')';
            if (resetBtn) resetBtn.textContent = Math.round(scale * 100) + '%';
        }

        function setScale(next) {
            scale = Math.min(3, Math.max(1, next));
            if (scale === 1) { x = 0; y = 0; }
            apply();
        }

        var zin = document.querySelector('[data-zoom-in]');
        var zout = document.querySelector('[data-zoom-out]');
        if (zin) zin.addEventListener('click', function () { setScale(scale + 0.25); });
        if (zout) zout.addEventListener('click', function () { setScale(scale - 0.25); });
        if (resetBtn) resetBtn.addEventListener('click', function () { setScale(1); });

        zoomEl.addEventListener('wheel', function (e) {
            if (!e.ctrlKey && !e.metaKey) return;
            e.preventDefault();
            setScale(scale + (e.deltaY < 0 ? 0.15 : -0.15));
        }, { passive: false });

        zoomEl.addEventListener('pointerdown', function (e) {
            if (scale <= 1) return;
            dragging = true;
            lastX = e.clientX;
            lastY = e.clientY;
            zoomEl.classList.add('is-panning');
            zoomEl.setPointerCapture(e.pointerId);
        });
        zoomEl.addEventListener('pointermove', function (e) {
            if (!dragging) return;
            x += e.clientX - lastX;
            y += e.clientY - lastY;
            lastX = e.clientX;
            lastY = e.clientY;
            apply();
        });
        function endPan() {
            dragging = false;
            zoomEl.classList.remove('is-panning');
        }
        zoomEl.addEventListener('pointerup', endPan);
        zoomEl.addEventListener('pointercancel', endPan);
        apply();
    }

    /* ---------- Portfolio flipbook — stacked pages, flip from left spine ---------- */
    var flipbook = document.querySelector('[data-flipbook]');
    if (flipbook) {
        var book = flipbook.querySelector('[data-st-book]');
        var pages = Array.prototype.slice.call(flipbook.querySelectorAll('[data-st-page]'))
            .sort(function (a, b) {
                return Number(a.getAttribute('data-st-page')) - Number(b.getAttribute('data-st-page'));
            });
        var prevBtn = flipbook.querySelector('[data-flip-prev]');
        var nextBtn = flipbook.querySelector('[data-flip-next]');
        var currentEl = flipbook.querySelector('[data-flip-current]');
        var index = 0;
        var busy = false;
        var total = pages.length;

        var syncNav = function () {
            if (currentEl) currentEl.textContent = String(index + 1);
            if (prevBtn) prevBtn.disabled = index <= 0 || busy;
            if (nextBtn) nextBtn.disabled = index >= total - 1 || busy;
        };

        var syncLayers = function () {
            pages.forEach(function (page, i) {
                var flipped = i < index;
                page.classList.toggle('is-flipped', flipped);
                /* Flipped pages sit under the stack on the left; active page stays on top */
                page.style.zIndex = flipped ? String(i + 1) : String(total - i + total);
            });
        };

        var go = function (next) {
            if (busy || next === index || next < 0 || next >= total) return;
            busy = true;
            syncNav();

            var forward = next > index;
            var page = forward ? pages[index] : pages[next];
            if (!page) {
                busy = false;
                syncNav();
                return;
            }

            if (forward) {
                page.classList.add('is-flipping');
                page.classList.add('is-flipped');
            } else {
                page.style.zIndex = String(total * 2);
                page.classList.add('is-flipping');
                page.classList.remove('is-flipped');
            }

            var settled = false;
            var done = function () {
                if (settled) return;
                settled = true;
                page.removeEventListener('transitionend', onEnd);
                page.classList.remove('is-flipping');
                index = next;
                syncLayers();
                busy = false;
                syncNav();
            };
            var onEnd = function (e) {
                if (e.target !== page || e.propertyName !== 'transform') return;
                done();
            };
            page.addEventListener('transitionend', onEnd);
            window.setTimeout(done, 1000);
        };

        if (prevBtn) prevBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            go(index - 1);
        });
        if (nextBtn) nextBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            go(index + 1);
        });
        if (book) {
            book.addEventListener('click', function (e) {
                if (e.target.closest('a, button, iframe')) return;
                if (index < total - 1) go(index + 1);
            });
        }
        document.addEventListener('keydown', function (e) {
            if (!flipbook.offsetParent) return;
            if (e.key === 'ArrowLeft') go(index - 1);
            if (e.key === 'ArrowRight') go(index + 1);
        });

        syncLayers();
        syncNav();
    }

    /* ---------- Portfolio archive: filter by category ---------- */
    document.querySelectorAll('[data-filter]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var slug = btn.getAttribute('data-filter');
            document.querySelectorAll('[data-filter]').forEach(function (b) { b.classList.toggle('active', b === btn); });
            document.querySelectorAll('.archive-tile').forEach(function (tile) {
                tile.hidden = slug !== '' && tile.getAttribute('data-category') !== slug;
            });
        });
    });

    /* ---------- Portfolio archive: open a work large ---------- */
    var box = document.querySelector('[data-lightbox-box]');
    if (box) {
        var boxMedia = box.querySelector('[data-lightbox-media]');
        var closeBox = function () {
            box.hidden = true;
            boxMedia.innerHTML = '';
            document.body.style.overflow = '';
        };
        document.querySelectorAll('[data-lightbox]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var embed = btn.getAttribute('data-embed');
                var src = btn.getAttribute('data-src');
                boxMedia.innerHTML = '';
                if (embed) {
                    var frame = document.createElement('div');
                    frame.className = 'video-frame';
                    var iframe = document.createElement('iframe');
                    iframe.src = embed;
                    iframe.allow = 'autoplay; fullscreen; picture-in-picture';
                    iframe.allowFullscreen = true;
                    frame.appendChild(iframe);
                    boxMedia.appendChild(frame);
                } else if (src) {
                    var img = document.createElement('img');
                    img.src = src;
                    img.alt = btn.getAttribute('data-title');
                    boxMedia.appendChild(img);
                } else {
                    boxMedia.innerHTML = btn.innerHTML;
                }
                box.querySelector('[data-lightbox-title]').textContent = btn.getAttribute('data-title');
                box.querySelector('[data-lightbox-meta]').textContent = btn.getAttribute('data-meta');
                box.querySelector('[data-lightbox-desc]').textContent = btn.getAttribute('data-text');
                box.hidden = false;
                document.body.style.overflow = 'hidden';
            });
        });
        box.querySelector('[data-lightbox-close]').addEventListener('click', closeBox);
        box.addEventListener('click', function (e) { if (e.target === box) closeBox(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !box.hidden) closeBox(); });
    }

    /* ---------- Services form: availability calendar (same look as admin) ---------- */
    var serviceSelect = document.querySelector('[data-service-select]');
    if (serviceSelect) {
        var submit = document.querySelector('[data-booking-submit]');
        var msgLabel = document.querySelector('[data-message-label]');
        var slotSelect = document.querySelector('[data-slot-select]');
        var slotField = document.querySelector('[data-slot-field]');
        var dateField = document.querySelector('[data-date-field]');
        var bookCal = document.querySelector('[data-book-cal]');
        var panelBody = document.querySelector('[data-book-panel-body]');
        var panelTitle = document.querySelector('[data-book-panel-title]');
        var panelText = document.querySelector('[data-book-panel-text]');
        var bookingDate = document.querySelector('[data-booking-date]');
        var bookingTime = document.querySelector('[data-booking-time]');
        var slotsBox = document.querySelector('[data-booking-slots]');
        var calGrid = document.querySelector('[data-book-cal-grid]');
        var calTitle = document.querySelector('[data-book-cal-title]');
        var calPrev = document.querySelector('[data-book-cal-prev]');
        var calNext = document.querySelector('[data-book-cal-next]');
        var tzInput = document.querySelector('[data-client-tz]');
        var baseUrl = (document.querySelector('meta[name="base-url"]') || {}).content || '/';
        var weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        var monthDays = {};
        var viewMonth = '';
        var firstBookable = bookCal ? (bookCal.getAttribute('data-first') || '') : '';
        var lastBookable = bookCal ? (bookCal.getAttribute('data-last') || '') : '';

        try {
            if (tzInput) tzInput.value = Intl.DateTimeFormat().resolvedOptions().timeZone || tzInput.value;
        } catch (e) {}

        var pad = function (n) { return (n < 10 ? '0' : '') + n; };
        var monthKey = function (d) {
            return d.getFullYear() + '-' + pad(d.getMonth() + 1);
        };
        var ymd = function (d) {
            return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
        };
        var parseYmd = function (s) {
            var p = (s || '').split('-');
            if (p.length !== 3) return null;
            return new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
        };
        var monthLabel = function (ym) {
            var d = parseYmd(ym + '-01');
            return d ? d.toLocaleDateString('en-GB', { month: 'long', year: 'numeric' }) : ym;
        };
        var niceDate = function (d) {
            return new Date(d + 'T12:00:00').toLocaleDateString('en-GB', {
                weekday: 'long', day: 'numeric', month: 'long'
            });
        };

        var resetPanel = function (note) {
            if (bookingTime) bookingTime.value = '';
            if (panelBody) panelBody.hidden = true;
            if (panelTitle) panelTitle.textContent = 'Choose a date';
            if (panelText) panelText.textContent = note || 'Tap an open day on the calendar to see times.';
            if (slotsBox) slotsBox.innerHTML = '';
        };

        var renderSlots = function (options) {
            if (!slotsBox || !panelBody) return;
            slotsBox.innerHTML = '';
            if (!options || !options.length) {
                panelBody.hidden = true;
                if (panelText) panelText.textContent = 'No open times that day. Pick another date.';
                return;
            }
            panelBody.hidden = false;
            var selected = bookingTime ? bookingTime.value : '';
            options.forEach(function (o) {
                var label = document.createElement('label');
                label.className = 'ask-chip';
                var checked = o.value === selected ? ' checked' : '';
                label.innerHTML = '<input type="radio" name="booking_time_pick" value="' + o.value + '"' + checked + '>'
                    + '<span>' + (o.label || o.value) + '</span>';
                slotsBox.appendChild(label);
            });
            slotsBox.querySelectorAll('input').forEach(function (input) {
                input.addEventListener('change', function () {
                    if (bookingTime) bookingTime.value = input.value;
                });
            });
            if (selected && !slotsBox.querySelector('input:checked') && bookingTime) {
                bookingTime.value = '';
            }
        };

        var loadTimes = function () {
            if (!bookingDate || !bookingDate.value) {
                resetPanel();
                return;
            }
            if (panelTitle) panelTitle.textContent = niceDate(bookingDate.value);
            if (panelText) panelText.textContent = 'Loading times…';
            if (panelBody) panelBody.hidden = true;
            fetch(baseUrl + 'actions/availability_times_action.php?service_id=' + encodeURIComponent(serviceSelect.value)
                + '&date=' + encodeURIComponent(bookingDate.value), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (!res.ok || !res.options || !res.options.length) {
                    if (panelText) panelText.textContent = 'No open times that day. Pick another date.';
                    if (panelBody) panelBody.hidden = true;
                    if (bookingTime) bookingTime.value = '';
                    return;
                }
                if (panelText) panelText.textContent = 'Pick a time to continue.';
                renderSlots(res.options);
            }).catch(function () {
                if (panelText) panelText.textContent = 'Could not load times.';
                if (panelBody) panelBody.hidden = true;
            });
        };

        var paintCalendar = function () {
            if (!calGrid || !viewMonth) return;
            var start = parseYmd(viewMonth + '-01');
            if (!start) return;
            if (calTitle) calTitle.textContent = monthLabel(viewMonth);

            var firstIso = start.getDay() === 0 ? 7 : start.getDay();
            var gridStart = new Date(start);
            gridStart.setDate(start.getDate() - (firstIso - 1));
            var end = new Date(start.getFullYear(), start.getMonth() + 1, 0);
            var lastIso = end.getDay() === 0 ? 7 : end.getDay();
            var gridEnd = new Date(end);
            gridEnd.setDate(end.getDate() + (7 - lastIso));

            var selected = bookingDate ? bookingDate.value : '';
            var today = ymd(new Date());
            var html = '';
            weekdays.forEach(function (name) {
                html += '<div class="ask-calendar-weekday" role="columnheader">' + name + '</div>';
            });
            for (var cur = new Date(gridStart); cur <= gridEnd; cur.setDate(cur.getDate() + 1)) {
                var key = ymd(cur);
                var inMonth = cur.getMonth() === start.getMonth();
                if (!inMonth) {
                    html += '<div class="ask-day is-outside" aria-hidden="true"></div>';
                    continue;
                }
                var info = monthDays[key];
                var past = (firstBookable && key < firstBookable) || (lastBookable && key > lastBookable);
                var open = !!(info && info.open);
                var count = open ? (info.count || 0) : 0;
                var classes = ['ask-day'];
                if (past) classes.push('is-past');
                if (key === today) classes.push('is-today');
                if (open) classes.push('is-custom');
                else classes.push('is-closed');
                if (key === selected) classes.push('is-selected');
                var disabled = past || !open;
                var status = open ? (count + (count === 1 ? ' time' : ' times')) : 'unavailable';
                html += '<button type="button" class="' + classes.join(' ') + '" data-day="' + key + '"'
                    + (disabled ? ' disabled' : '')
                    + ' aria-pressed="' + (key === selected ? 'true' : 'false') + '"'
                    + ' aria-label="' + key + ', ' + status + '">'
                    + '<span class="ask-day-number">' + cur.getDate() + '</span>'
                    + '<span class="ask-day-hours">'
                    + (open
                        ? (count + '<span class="ask-day-word">' + (count === 1 ? ' time' : ' times') + '</span>')
                        : '—')
                    + '</span></button>';
            }
            calGrid.innerHTML = html;

            if (calPrev) {
                var prev = parseYmd(viewMonth + '-01');
                prev.setMonth(prev.getMonth() - 1);
                calPrev.disabled = !!(firstBookable && monthKey(prev) < firstBookable.slice(0, 7));
            }
            if (calNext) {
                var next = parseYmd(viewMonth + '-01');
                next.setMonth(next.getMonth() + 1);
                calNext.disabled = !!(lastBookable && monthKey(next) > lastBookable.slice(0, 7));
            }
        };

        var loadMonth = function (ym, keepDate) {
            viewMonth = ym;
            monthDays = {};
            paintCalendar();
            if (!serviceSelect.value || serviceSelect.value === '0') return;
            fetch(baseUrl + 'actions/availability_month_action.php?service_id=' + encodeURIComponent(serviceSelect.value)
                + '&month=' + encodeURIComponent(ym), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (!res.ok) return;
                if (res.first) firstBookable = res.first;
                if (res.last) lastBookable = res.last;
                monthDays = res.days || {};
                paintCalendar();
                if (keepDate && bookingDate && bookingDate.value && monthDays[bookingDate.value] && monthDays[bookingDate.value].open) {
                    loadTimes();
                } else if (!keepDate) {
                    resetPanel();
                }
            }).catch(function () {});
        };

        if (calGrid) {
            calGrid.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-day]');
                if (!btn || btn.disabled) return;
                if (bookingDate) bookingDate.value = btn.getAttribute('data-day');
                if (bookingTime) bookingTime.value = '';
                paintCalendar();
                loadTimes();
            });
        }
        if (calPrev) {
            calPrev.addEventListener('click', function () {
                var d = parseYmd(viewMonth + '-01');
                d.setMonth(d.getMonth() - 1);
                if (bookingDate) bookingDate.value = '';
                if (bookingTime) bookingTime.value = '';
                loadMonth(monthKey(d), false);
            });
        }
        if (calNext) {
            calNext.addEventListener('click', function () {
                var d = parseYmd(viewMonth + '-01');
                d.setMonth(d.getMonth() + 1);
                if (bookingDate) bookingDate.value = '';
                if (bookingTime) bookingTime.value = '';
                loadMonth(monthKey(d), false);
            });
        }

        var updateService = function () {
            var opt = serviceSelect.selectedOptions[0];
            var fixed = opt.getAttribute('data-fixed') === '1';
            var sid = opt.value;
            /* Always use the availability calendar for a real service (not General enquiry). */
            var useCalendar = parseInt(sid, 10) > 0;
            if (submit) submit.textContent = fixed ? 'Book and pay ' + (opt.getAttribute('data-price') || '') : 'Send enquiry';
            if (msgLabel) msgLabel.textContent = fixed ? 'Anything we should know? (optional)' : 'Tell us about the project';
            if (slotSelect) {
                Array.prototype.forEach.call(slotSelect.options, function (o) {
                    if (!o.value || o.value === '0') return;
                    o.hidden = true;
                });
                slotSelect.value = '0';
            }
            if (bookCal) bookCal.hidden = !useCalendar;
            if (slotField) slotField.hidden = true;
            if (dateField) dateField.hidden = useCalendar;
            if (useCalendar) {
                var seed = (bookingDate && bookingDate.value) || firstBookable || ymd(new Date());
                var ym = seed.slice(0, 7);
                if (firstBookable && ym < firstBookable.slice(0, 7)) ym = firstBookable.slice(0, 7);
                loadMonth(ym, !!(bookingDate && bookingDate.value));
            } else {
                if (bookingDate) bookingDate.value = '';
                resetPanel();
            }
        };
        serviceSelect.addEventListener('change', function () {
            if (bookingDate) bookingDate.value = '';
            if (bookingTime) bookingTime.value = '';
            updateService();
        });
        updateService();
    }

    /* ---------- Service details modal ---------- */
    var serviceModal = document.querySelector('[data-service-modal]');
    if (serviceModal) {
        var openServiceModal = function (btn) {
            serviceModal.querySelector('[data-service-modal-title]').textContent = btn.getAttribute('data-name') || '';
            serviceModal.querySelector('[data-service-modal-body]').textContent = btn.getAttribute('data-detail') || '';
            var consult = serviceModal.querySelector('[data-service-modal-consult]');
            if (btn.getAttribute('data-consult') === '1') {
                consult.hidden = false;
                consult.textContent = 'First ' + (btn.getAttribute('data-free') || '20') + ' minutes free · then ' + (btn.getAttribute('data-price') || '');
            } else {
                consult.hidden = true;
            }
            var link = serviceModal.querySelector('[data-service-modal-link]');
            var href = btn.getAttribute('data-link') || '';
            if (href) {
                link.href = href;
                link.hidden = false;
            } else {
                link.hidden = true;
            }
            serviceModal.hidden = false;
            document.body.style.overflow = 'hidden';
        };
        var closeServiceModal = function () {
            serviceModal.hidden = true;
            document.body.style.overflow = '';
        };
        document.querySelectorAll('[data-service-detail]').forEach(function (btn) {
            btn.addEventListener('click', function () { openServiceModal(btn); });
        });
        serviceModal.querySelector('[data-service-modal-close]').addEventListener('click', closeServiceModal);
        serviceModal.addEventListener('click', function (e) { if (e.target === serviceModal) closeServiceModal(); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !serviceModal.hidden) closeServiceModal();
        });
    }

    /* ---------- Admin availability calendar ---------- */
    function initAvailabilityCalendar() {
        var root = document.querySelector('[data-availability-cal]');
        var form = document.querySelector('[data-calendar-save]');
        var dataEl = document.getElementById('calendar-data');
        if (!root || !form || !dataEl || form.dataset.bound === '1') return;
        form.dataset.bound = '1';

        var data = {};
        try { data = JSON.parse(dataEl.textContent); } catch (err) { data = {}; }
        var preEl = document.getElementById('calendar-preselect');
        var preselect = [];
        try { preselect = preEl ? JSON.parse(preEl.textContent) : []; } catch (err) {}

        var body = form.querySelector('[data-panel-body]');
        var title = form.querySelector('[data-panel-title]');
        var text = form.querySelector('[data-panel-text]');
        var bookedNote = form.querySelector('[data-panel-booked]');
        var flash = form.querySelector('[data-panel-flash]');
        var dateInputs = form.querySelector('[data-date-inputs]');
        var timesBox = form.querySelector('[data-times]');
        var resetButton = form.querySelector('[data-reset-button]');
        var opField = form.querySelector('[data-op-field]');
        var saveBtn = form.querySelector('[data-save-btn]');
        var selected = [];

        function niceTime(t) {
            var h = parseInt(t, 10);
            return (h % 12 || 12) + ':' + t.slice(3) + (h < 12 ? ' am' : ' pm');
        }
        function niceDate(d, long) {
            return new Date(d + 'T12:00:00').toLocaleDateString('en-GB', long
                ? { weekday: 'long', day: 'numeric', month: 'long' }
                : { day: 'numeric', month: 'short' });
        }
        function setMode(mode) {
            var radio = form.querySelector('input[name="mode"][value="' + mode + '"]');
            if (radio) radio.checked = true;
            timesBox.hidden = mode !== 'open';
        }
        function paintCell(date, info) {
            var cell = root.querySelector('.ask-day[data-date="' + date + '"]');
            if (!cell || !info) return;
            data[date] = info;
            var count = (info.times || []).length;
            var isClosed = !!info.custom && !count;
            var isUnset = !info.custom;
            cell.classList.toggle('is-custom', !!info.custom && count > 0);
            cell.classList.toggle('is-closed', isClosed);
            cell.classList.toggle('is-unset', isUnset);
            var hours = cell.querySelector('[data-day-hours]');
            if (hours) {
                if (isUnset) hours.innerHTML = 'Set';
                else if (count) hours.innerHTML = count + '<span class="ask-day-word">' + (count === 1 ? ' time' : ' times') + '</span>';
                else hours.innerHTML = 'Closed';
            }
            var bookedEl = cell.querySelector('[data-day-booked]');
            if (bookedEl) {
                var n = (info.booked || []).length;
                if (n) {
                    bookedEl.hidden = false;
                    bookedEl.innerHTML = n + '<span class="ask-day-word"> booked</span>';
                } else {
                    bookedEl.hidden = true;
                    bookedEl.textContent = '';
                }
            }
            var status = isUnset ? 'not set' : (count ? count + ' times' : 'closed');
            cell.setAttribute('aria-label', niceDate(date, true) + ', ' + status);
        }
        function render() {
            root.querySelectorAll('.ask-day[data-date]').forEach(function (cell) {
                var on = selected.indexOf(cell.dataset.date) !== -1;
                cell.classList.toggle('is-selected', on);
                cell.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            dateInputs.innerHTML = '';
            selected.forEach(function (d) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'dates[]';
                input.value = d;
                dateInputs.appendChild(input);
            });
            if (flash) flash.hidden = true;

            if (!selected.length) {
                body.hidden = true;
                title.textContent = 'Choose dates';
                text.textContent = 'Tap one or more dates, then set the times clients can book.';
                return;
            }

            body.hidden = false;
            var sorted = selected.slice().sort();
            var first = data[sorted[0]] || { times: [], custom: false, note: '', booked: [] };

            if (sorted.length === 1) {
                title.textContent = niceDate(sorted[0], true);
                text.textContent = first.custom
                    ? 'These times were set for this date.'
                    : 'No times yet — pick open times below, then save.';
            } else {
                title.textContent = sorted.length + ' dates selected';
                text.textContent = sorted.map(function (d) { return niceDate(d); }).join(', ') + '. Saved times apply to all of them.';
            }

            timesBox.querySelectorAll('input').forEach(function (input) {
                input.checked = first.times.indexOf(input.value) !== -1;
            });
            if (first.custom && !first.times.length) setMode('closed');
            else setMode('open');
            resetButton.hidden = !sorted.some(function (d) { return data[d] && data[d].custom; });

            var booked = [];
            sorted.forEach(function (d) {
                ((data[d] && data[d].booked) || []).forEach(function (t) {
                    booked.push((sorted.length > 1 ? niceDate(d) + ' ' : '') + niceTime(t));
                });
            });
            bookedNote.hidden = !booked.length;
            bookedNote.textContent = booked.length
                ? 'Already booked: ' + booked.join(', ') + '. These stay booked.'
                : '';
        }

        root.addEventListener('click', function (e) {
            var cell = e.target.closest('.ask-day[data-date]');
            if (!cell || cell.disabled) return;
            var d = cell.dataset.date;
            var i = selected.indexOf(d);
            if (i === -1) selected.push(d); else selected.splice(i, 1);
            render();
        });

        form.querySelectorAll('input[name="mode"]').forEach(function (radio) {
            radio.addEventListener('change', function () { setMode(radio.value); });
        });
        form.querySelector('[data-clear-selection]').addEventListener('click', function () {
            selected = [];
            render();
        });
        timesBox.addEventListener('change', function () { timesBox.classList.remove('is-invalid'); });

        resetButton.addEventListener('click', function () {
            if (opField) opField.value = 'reset_dates';
        });
        if (saveBtn) {
            saveBtn.addEventListener('click', function () {
                if (opField) opField.value = 'save_dates';
            });
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var isReset = opField && opField.value === 'reset_dates';
            var open = form.querySelector('input[name="mode"]:checked').value === 'open';
            if (!isReset && open && !timesBox.querySelector('input:checked')) {
                timesBox.classList.add('is-invalid');
                bookedNote.hidden = false;
                bookedNote.textContent = 'Choose at least one time, or choose Closed all day.';
                return;
            }
            if (!selected.length) {
                toast('Tap a date on the calendar first.');
                return;
            }

            var payload = new FormData(form);
            if (!payload.has('csrf_token')) payload.append('csrf_token', csrf);
            if (saveBtn) saveBtn.disabled = true;
            resetButton.disabled = true;

            fetch(form.action, {
                method: 'POST',
                body: payload,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (saveBtn) saveBtn.disabled = false;
                resetButton.disabled = false;
                if (!res.ok) {
                    toast(res.message || 'Could not save.');
                    return;
                }
                Object.keys(res.days || {}).forEach(function (d) { paintCell(d, res.days[d]); });
                toast(res.message || 'Saved.');
                if (flash) {
                    flash.hidden = false;
                    flash.textContent = res.message || 'Saved.';
                }
                render();
                if (opField) opField.value = 'save_dates';
            }).catch(function () {
                if (saveBtn) saveBtn.disabled = false;
                resetButton.disabled = false;
                toast('Could not save. Try again.');
            });
        });

        preselect.forEach(function (d) { if (data[d]) selected.push(d); });
        render();
    }
    initAvailabilityCalendar();

    /* ---------- Account: password-gated delete (SweetAlert) ---------- */
    var deleteBtn = document.querySelector('[data-delete-account]');
    if (deleteBtn) {
        deleteBtn.addEventListener('click', function () {
            askSwal({
                title: 'Delete your account?',
                html: 'This cannot be undone. Enter your password to confirm.',
                input: 'password',
                inputPlaceholder: 'Your password',
                inputAttributes: { autocomplete: 'current-password' },
                icon: 'warning',
                confirmButtonText: 'Delete account',
                confirmButtonColor: '#FFFFFF',
                preConfirm: function (value) {
                    if (!value) {
                        Swal.showValidationMessage('Password is required');
                        return false;
                    }
                    return value;
                }
            }).then(function (res) {
                if (!res.isConfirmed || !res.value) return;
                var form = document.getElementById('delete-account-form');
                var field = form && form.querySelector('[data-delete-password]');
                if (!form || !field) return;
                field.value = res.value;
                var data = new FormData(form);
                if (!data.has('csrf_token')) data.append('csrf_token', csrf);
                fetch(form.action, {
                    method: 'POST',
                    body: data,
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                }).then(function (r) { return r.json(); }).then(function (out) {
                    if (out.ok && out.redirect) {
                        window.location.href = out.redirect;
                        return;
                    }
                    toast(out.message || 'Could not delete account.');
                }).catch(function () {
                    toast('Could not delete account.');
                });
            });
        });
    }

    /* ---------- Landing home: slow crossfade + Menu ---------- */
    (function () {
        var root = document.querySelector('[data-landing]');
        if (!root) return;

        var slides = root.querySelectorAll('.landing-slide');
        if (slides.length > 1) {
            var i = 0;
            setInterval(function () {
                slides[i].classList.remove('is-active');
                i = (i + 1) % slides.length;
                slides[i].classList.add('is-active');
            }, 5500);
        }

        var menu = document.querySelector('[data-landing-menu]');
        var openBtn = document.querySelector('[data-landing-menu-open]');
        var closeBtn = document.querySelector('[data-landing-menu-close]');
        if (!menu || !openBtn) return;

        var openMenu = function () {
            menu.hidden = false;
            openBtn.setAttribute('aria-expanded', 'true');
            document.body.style.overflow = 'hidden';
        };
        var closeMenu = function () {
            menu.hidden = true;
            openBtn.setAttribute('aria-expanded', 'false');
            document.body.style.overflow = '';
        };
        openBtn.addEventListener('click', openMenu);
        if (closeBtn) closeBtn.addEventListener('click', closeMenu);
        menu.addEventListener('click', function (e) {
            if (e.target === menu) closeMenu();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !menu.hidden) closeMenu();
        });
    })();
})();
