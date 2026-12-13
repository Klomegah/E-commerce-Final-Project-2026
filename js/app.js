/*
 * AI Contribution: 65%
 * Independent Contribution: 35%
 *
 * AI-assisted sections:
 * - Theme toggle, toasts, forms that submit without a reload, cart and wishlist, the print zoom, the portfolio cover flow, both calendars, the country picker, and the homepage crossfade.
 *
 * Independent thought and direction:
 * - The sun and moon stay on the browser. The theme change on the homepage felt harsher than on the other pages, so I sent that back. The arrows also disappeared in one theme, and I sent those back too.
 * - Alerts were opening cut in half. Toasts stay still and fully on screen. A wrong field has to be obvious. I asked for that before the highlight was added.
 * - The portfolio is the cover flow I picked. The visitor swipes through the photographs, and the colour around the picture comes from the picture. I removed the line that told people to click.
 * - The public booking calendar uses the same days and times as the admin calendar. I checked it after saved times never appeared, and again when the calendar had become too small.
 * - Prices follow the country. I used 1nri.store for the idea, then rejected a header that copied that site. The symbol and the amount come from the country already chosen at sign-up.
 * - The homepage is a full-bleed crossfade of her photographs, with the header sitting on the picture. I rejected a second hero and the extra sentences.
 */
(function () {
    'use strict';

    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var currencyCfg = (function () {
        try {
            return JSON.parse((document.querySelector('meta[name="ask-currency"]') || {}).content || '{}') || {};
        } catch (err) {
            return {};
        }
    })();
    var roundAmount = function (n, decimals) {
        var factor = Math.pow(10, decimals);
        return Math.round((Number(n) + Number.EPSILON) * factor) / factor;
    };
    /* Match money_fmt() in core/currency.php: comma groups, symbol in front,
       except XOF and AED where the code follows the amount. */
    var formatMoney = function (value, cfg) {
        cfg = cfg || currencyCfg;
        var decimals = cfg.decimals != null ? Number(cfg.decimals) : 2;
        var number = roundAmount(value, decimals);
        if (!isFinite(number)) return '';
        var fixed = Math.abs(number).toFixed(decimals);
        var parts = fixed.split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        var formatted = parts.join('.');
        if (number < 0) formatted = '-' + formatted;
        var symbol = cfg.symbol || 'GH₵';
        if ((cfg.code || '') === 'XOF' || (cfg.code || '') === 'AED') {
            return formatted + ' ' + symbol;
        }
        return symbol + formatted;
    };
    var convertGhs = function (value, cfg) {
        cfg = cfg || currencyCfg;
        var rate = Number(cfg.rate);
        if (!isFinite(rate) || rate <= 0) rate = 1;
        var decimals = cfg.decimals != null ? Number(cfg.decimals) : 2;
        return roundAmount(Number(value) * rate, decimals);
    };
    /* Re-price everything the server rendered from a GHS catalog amount. */
    function repricePage(cfg) {
        currencyCfg = cfg || currencyCfg;
        var meta = document.querySelector('meta[name="ask-currency"]');
        if (meta) meta.setAttribute('content', JSON.stringify(currencyCfg));

        document.querySelectorAll('[data-money-ghs]').forEach(function (el) {
            var ghs = parseFloat(el.getAttribute('data-money-ghs'));
            if (!isFinite(ghs)) return;
            el.textContent = formatMoney(convertGhs(ghs, currencyCfg), currencyCfg);
        });
        document.querySelectorAll('[data-price-ghs]').forEach(function (el) {
            var ghs = parseFloat(el.getAttribute('data-price-ghs'));
            if (!isFinite(ghs)) {
                el.removeAttribute('data-price');
                return;
            }
            el.setAttribute('data-price', formatMoney(convertGhs(ghs, currencyCfg), currencyCfg));
        });

        var serviceSelect = document.querySelector('[data-service-select]');
        var serviceSubmit = document.querySelector('[data-booking-submit]');
        if (serviceSelect && serviceSubmit) {
            var opt = serviceSelect.selectedOptions[0];
            if (opt) {
                serviceSubmit.textContent = opt.getAttribute('data-fixed') === '1'
                    ? 'Book and pay ' + (opt.getAttribute('data-price') || '')
                    : 'Send enquiry';
            }
        }

        var hint = document.querySelector('[data-currency-hint]');
        if (hint) {
            hint.textContent = 'Delivery country. Shop prices stay in '
                + (currencyCfg.label || currencyCfg.code) + ' (' + currencyCfg.code + ') from your account country.';
        }

        /* The print page recalculates its selected size/medium price. */
        document.querySelectorAll('form[data-cart-form]').forEach(function (form) {
            form.dispatchEvent(new CustomEvent('ask:currency'));
        });
    }

    var swalDark = {
        heightAuto: false,
        background: '#2A2A2A',
        color: '#FFFFFF',
        confirmButtonColor: '#FFFFFF',
        cancelButtonColor: '#333333',
        customClass: {
            confirmButton: 'swal-confirm',
            cancelButton: 'swal-cancel',
            popup: 'swal-ask'
        }
    };

    function syncThemeToggle() {
        var light = document.documentElement.getAttribute('data-theme') === 'light';
        document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
            btn.setAttribute('aria-pressed', light ? 'true' : 'false');
            btn.setAttribute('aria-label', light ? 'Switch to dark mode' : 'Switch to light mode');
        });
        var meta = document.querySelector('meta[name="theme-color"]');
        if (meta) meta.setAttribute('content', light ? '#F4F1EB' : '#1E1E1E');
    }
    function applyTheme(next) {
        var root = document.documentElement;
        var commit = function () {
            root.setAttribute('data-theme', next);
            try { localStorage.setItem('ask-theme', next); } catch (err) {}
            syncThemeToggle();
        };
        var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        /* The homepage is a still photograph. Fading the header across it looks muddy. */
        var home = document.body.classList.contains('is-home');
        if (!reduce && !home) {
            root.classList.add('theme-swap');
            void root.offsetWidth;
            window.setTimeout(function () { root.classList.remove('theme-swap'); }, 520);
        }
        commit();
    }
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-theme-toggle]');
        if (!btn) return;
        var next = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
        applyTheme(next);
    });
    syncThemeToggle();

    (function () {
        var label = document.body.getAttribute('data-page-label') || '';
        var url = location.pathname + location.search;
        var here = { label: label, url: url };
        var stored = null;
        var from = null;
        function deadEnd(entry) {
            if (!entry) return false;
            var name = entry.label || '';
            if (name === 'Sign in' || name === 'Create account' || name === 'Forgot password' || name === 'Reset password') return true;
            return /\/(login|register|forgot_password|reset_password)\.php(?:\?|$)/.test(entry.url || '');
        }
        try { stored = JSON.parse(sessionStorage.getItem('ask-here') || 'null'); } catch (err) {}
        try { from = JSON.parse(sessionStorage.getItem('ask-from') || 'null'); } catch (err) {}
        [stored, from].forEach(function (entry) {
            if (entry && entry.label === 'Portfolio' && /portfolio\.php/.test(entry.url || '')) {
                entry.label = 'Images';
            }
        });
        if (stored && stored.url && stored.url !== url && stored.label && stored.label !== 'Home' && !deadEnd(stored)) {
            from = stored;
            try { sessionStorage.setItem('ask-from', JSON.stringify(from)); } catch (err) {}
        }
        if (deadEnd(from)) {
            from = null;
            try { sessionStorage.removeItem('ask-from'); } catch (err) {}
        }
        try { sessionStorage.setItem('ask-here', JSON.stringify(here)); } catch (err) {}
        var nav = document.querySelector('[data-crumbs]');
        if (!nav || !from || !from.url || from.url === url || from.label === 'Home' || from.label === label) return;
        var crumbs = nav.querySelectorAll('a, [aria-current="page"]');
        if (crumbs.length !== 2) return;
        var current = nav.querySelector('[aria-current="page"]');
        if (!current || current.textContent.trim() === from.label) return;
        var sep = document.createElement('span');
        sep.className = 'crumb-sep';
        sep.setAttribute('aria-hidden', 'true');
        sep.textContent = '/';
        var link = document.createElement('a');
        link.href = from.url;
        link.textContent = from.label;
        link.title = from.label;
        current.parentNode.insertBefore(sep, current);
        current.parentNode.insertBefore(link, sep);
    })();

    function askSwal(opts) {
        if (typeof Swal === 'undefined') {
            return Promise.resolve({ isConfirmed: window.confirm(opts.text || opts.title || 'Continue?') });
        }
        return Swal.fire(Object.assign({}, swalDark, opts, {
            target: document.body,
            confirmButtonText: opts.confirmButtonText || 'Confirm',
            cancelButtonText: opts.cancelButtonText || 'Cancel',
            showCancelButton: opts.showCancelButton !== false
        }));
    }

    /* ---------- Notices: SweetAlert toast (one system with confirms) ---------- */
    function toast(message, type) {
        if (!message) return;
        document.querySelectorAll('[data-center-note], #probe-toast, .toast[data-toast]').forEach(function (el) {
            el.remove();
        });
        var kind = type === 'error' ? 'error' : 'success';
        if (typeof Swal === 'undefined') {
            window.alert(message);
            return;
        }
        Swal.fire({
            toast: true,
            position: 'top',
            title: message,
            icon: kind === 'error' ? 'error' : undefined,
            showConfirmButton: false,
            timer: 2800,
            timerProgressBar: false,
            heightAuto: false,
            target: document.body,
            /* Swal's slide animation parks the toast off-screen / clipped — keep it still. */
            showClass: { popup: '', backdrop: '', icon: '' },
            hideClass: { popup: '', backdrop: '', icon: '' },
            customClass: {
                container: 'ask-toast-wrap',
                popup: 'ask-toast'
            },
            didOpen: function (popup) {
                var box = popup && popup.closest ? popup.closest('.swal2-container') : null;
                if (box) {
                    box.style.setProperty('top', '20px', 'important');
                    box.style.setProperty('left', '0', 'important');
                    box.style.setProperty('right', '0', 'important');
                    box.style.setProperty('bottom', 'auto', 'important');
                    box.style.setProperty('transform', 'none', 'important');
                    box.style.setProperty('display', 'flex', 'important');
                    box.style.setProperty('justify-content', 'center', 'important');
                    box.style.setProperty('align-items', 'flex-start', 'important');
                    box.style.setProperty('overflow', 'visible', 'important');
                }
                if (popup) {
                    popup.style.setProperty('transform', 'none', 'important');
                    popup.style.setProperty('inset', 'auto', 'important');
                }
            }
        });
    }
    window.askPopup = toast;
    function takeNotices(root) {
        var list = [];
        if (!root || !root.querySelectorAll) return list;
        root.querySelectorAll('.flash, [data-page-notice], script[data-page-notices]').forEach(function (el) {
            if (el.tagName === 'SCRIPT') {
                try {
                    var parsed = JSON.parse(el.textContent || '[]');
                    if (Array.isArray(parsed)) list = list.concat(parsed);
                } catch (err) {}
            } else {
                var message = (el.textContent || '').trim();
                var type = el.getAttribute('data-page-notice')
                    || (el.classList.contains('flash-error') ? 'error' : 'success');
                if (message) list.push({ type: type, message: message });
            }
            el.remove();
        });
        return list;
    }
    function showPageNotices(root, swallow) {
        var list = takeNotices(root || document);
        if (swallow || !list.length) return;
        var pick = list[0];
        list.forEach(function (item) {
            if (item.type === 'error') pick = item;
        });
        if (pick && pick.message) toast(pick.message, pick.type);
    }

    document.addEventListener('click', function (e) {
        var el = e.target.closest('[data-copy]');
        if (!el || el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') return;
        e.preventDefault();
        var text = el.getAttribute('data-copy') || '';
        if (!text) return;
        function copied() {
            toast('Copied ' + text, 'success');
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(copied).catch(function () {
                window.prompt('Copy this address', text);
            });
        } else {
            window.prompt('Copy this address', text);
        }
    });

    /* ---------- SweetAlert confirms for data-confirm forms ---------- */
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) return;
        if (form.getAttribute('data-confirmed') === '1') {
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
        form.querySelectorAll('[aria-invalid="true"]').forEach(function (el) {
            el.removeAttribute('aria-invalid');
            var described = el.getAttribute('aria-describedby') || '';
            if (described.indexOf('field-err-') === 0) el.removeAttribute('aria-describedby');
        });
    }

    function showErrors(form, errors) {
        Object.keys(errors || {}).forEach(function (name) {
            var nodes = form.querySelectorAll('[name="' + name + '"]');
            var input = nodes[0];
            var label = input && input.closest('label');
            if (!label) return;
            label.classList.add('has-error');
            var msg = document.createElement('span');
            var id = 'field-err-' + name.replace(/[^A-Za-z0-9_-]/g, '');
            msg.className = 'field-error';
            msg.id = id;
            msg.textContent = errors[name];
            label.appendChild(msg);
            nodes.forEach(function (el) {
                el.setAttribute('aria-invalid', 'true');
                el.setAttribute('aria-describedby', id);
            });
        });
        var first = form.querySelector('.has-error input, .has-error select, .has-error textarea');
        if (!first) return;
        var box = first.closest('label') || first;
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
        window.setTimeout(function () {
            if (typeof first.focus === 'function') first.focus({ preventScroll: true });
        }, 0);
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

    /* Keep in step with ask_password_issue() in core/security.php. Sign-in is not checked. */
    function passwordIssue(password, email, name) {
        var length = String(password || '').length;
        if (length < 10) {
            return 'Use at least 10 characters, with an uppercase letter, a lowercase letter, and a number.';
        }
        if (length > 72) {
            return 'Please keep your password under 72 characters.';
        }
        if (!/[a-z]/.test(password) || !/[A-Z]/.test(password) || !/[0-9]/.test(password)) {
            return 'Use an uppercase letter, a lowercase letter, and a number.';
        }
        var lettersOnly = String(password).match(/\p{L}/gu) || [];
        if (lettersOnly.length < 4) {
            return 'Use at least four letters. A string of numbers is too easy to guess.';
        }
        var folded = String(password).toLocaleLowerCase();
        var compact = folded.replace(/\s+/g, '');
        var passLetters = (folded.match(/\p{L}/gu) || []).join('');
        var emailFold = String(email || '').trim().toLocaleLowerCase();
        var at = emailFold.indexOf('@');
        var local = at > 0 ? emailFold.slice(0, at) : '';
        var localLetters = (local.match(/\p{L}/gu) || []).join('');
        var nameLetters = (String(name || '').trim().toLocaleLowerCase().match(/\p{L}/gu) || []).join('');
        if (emailFold && (folded === emailFold || (local && compact === local))) {
            return 'Don\'t use your email address as the password.';
        }
        if (localLetters.length >= 4 && passLetters === localLetters) {
            return 'Don\'t use your email address as the password.';
        }
        if (nameLetters.length >= 3 && passLetters === nameLetters) {
            return 'Don\'t use your name as the password.';
        }
        var common = {
            'password': 1, 'password1': 1, 'password12': 1, 'password123': 1, 'password1234': 1,
            'qwerty': 1, 'qwerty1': 1, 'qwerty12': 1, 'qwerty123': 1, 'qwerty1234': 1, 'qwertyuiop': 1,
            'letmein': 1, 'letmein1': 1, 'letmein12': 1, 'welcome': 1, 'welcome1': 1, 'welcome12': 1, 'welcome123': 1,
            'iloveyou': 1, 'iloveyou1': 1, 'iloveyou12': 1, 'admin123': 1, 'admin1234': 1, 'admin12345': 1,
            'abc123': 1, 'abc12345': 1, 'changeme': 1, 'changeme1': 1, 'changeme12': 1,
            'football': 1, 'football1': 1, 'baseball': 1, 'baseball1': 1, 'monkey123': 1, 'dragon123': 1,
            'master123': 1, 'login123': 1, 'princess1': 1, 'starwars1': 1, 'trustno1': 1, 'sunshine1': 1, 'sunshine12': 1,
            'askphotos': 1, 'askphotos1': 1, 'passw0rd': 1, 'p@ssw0rd': 1
        };
        if (common[folded] || common[compact]) {
            return 'That password is too common. Choose something less obvious.';
        }
        if (passwordIsRepetitive(folded)) {
            return 'Avoid a repeated or sequential password, such as 1111111111 or abcdefghij.';
        }
        return '';
    }

    function passwordIsStraight(value) {
        if (value.length < 2) return false;
        var up = true;
        var down = true;
        for (var i = 1; i < value.length; i++) {
            var diff = value.charCodeAt(i) - value.charCodeAt(i - 1);
            if (diff !== 1) up = false;
            if (diff !== -1) down = false;
        }
        return up || down;
    }

    function passwordIsKeyboard(letters) {
        var rows = ['qwertyuiop', 'asdfghjkl', 'zxcvbnm', 'poiuytrewq', 'lkjhgfdsa', 'mnbvcxz'];
        for (var i = 0; i < rows.length; i++) {
            if (letters.length >= 6 && rows[i].indexOf(letters) !== -1) return true;
        }
        return false;
    }

    function passwordIsRepetitive(lower) {
        var alnum = String(lower).replace(/[^a-z0-9]/g, '');
        if (alnum.length < 4) return false;
        var counts = {};
        var max = 0;
        for (var i = 0; i < alnum.length; i++) {
            counts[alnum.charAt(i)] = (counts[alnum.charAt(i)] || 0) + 1;
            if (counts[alnum.charAt(i)] > max) max = counts[alnum.charAt(i)];
        }
        if (max / alnum.length >= 0.7) return true;
        if (passwordIsStraight(alnum)) return true;
        var letters = alnum.replace(/[^a-z]/g, '');
        var digits = alnum.replace(/[^0-9]/g, '');
        var lettersStraight = letters.length >= 6 && (passwordIsStraight(letters) || passwordIsKeyboard(letters));
        var digitsStraight = digits.length >= 6 && passwordIsStraight(digits);
        if (lettersStraight && digits.length <= 2) return true;
        if (digitsStraight && letters.length <= 2) return true;
        return false;
    }

    function passwordContext(form) {
        var emailEl = form.querySelector('[name="email"]');
        var nameEl = form.querySelector('[name="name"]');
        return {
            email: emailEl ? emailEl.value : (form.getAttribute('data-account-email') || ''),
            name: nameEl ? nameEl.value : (form.getAttribute('data-account-name') || '')
        };
    }

    function clientValidate(form) {
        var errors = {};
        var seenRadio = {};
        var who = passwordContext(form);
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
                var label = fieldLabel(el);
                /* Use field name — label "Name" on mediums is not a person's name. */
                var fname = String(el.name || '').toLowerCase();
                var personal = /^(name|email|phone|password|current_password|password_confirm)$/.test(fname);
                errors[name] = personal
                    ? ('Please enter your ' + label.toLowerCase() + '.')
                    : (label + ' is required.');
            }
            if (val && (el.type === 'email' || name === 'email') && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
                errors[name] = 'Please enter a valid email address.';
            }
            var min = parseInt(el.getAttribute('minlength') || '0', 10);
            if (val && min > 0 && val.length < min) {
                errors[name] = 'Please enter at least ' + min + ' characters.';
            }
            if (name === 'phone' && val && !/^\+?[0-9 ()-]{7,20}$/.test(val)) {
                errors[name] = 'Please enter a phone number.';
            }
            if (el.hasAttribute('data-password') && el.value) {
                var issue = passwordIssue(el.value, who.email, who.name);
                if (issue) errors[name] = issue;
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

    function syncPresetOrientation(form) {
        var selected = form.querySelector('input[name="orientation"]:checked');
        var ratios = { portrait: '4 / 5', landscape: '3 / 2', square: '1 / 1' };
        var ratio = selected && ratios[selected.value];
        form.querySelectorAll('[data-preview-current], [data-file-preview]').forEach(function (image) {
            image.style.aspectRatio = ratio || '';
            image.style.objectFit = ratio ? 'cover' : '';
            image.style.width = ratio ? '100%' : '';
        });
    }

    document.querySelectorAll('form').forEach(function (form) {
        if (form.querySelector('input[data-preset-orientation]')) syncPresetOrientation(form);
    });

    /* ---------- Admin: show image as soon as a file is chosen ---------- */
    document.addEventListener('change', function (e) {
        var input = e.target;
        if (input.matches('input[type="radio"][data-preset-orientation]')) {
            syncPresetOrientation(input.form);
            return;
        }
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
        syncPresetOrientation(input.form);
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
        var writerPage = function (url) {
            return String(url).indexOf('behind_write.php') !== -1 || document.body.classList.contains('writer-mode');
        };
        var loadAdminPage = function (url, push, opts) {
            opts = opts || {};
            if (writerPage(url)) {
                window.location.href = url;
                return Promise.resolve();
            }
            var savedY = window.scrollY;
            adminMain.classList.add('is-loading');
            return fetch(url, { credentials: 'same-origin' }).then(function (r) {
                if (!r.ok || r.url.indexOf('/views/admin/') === -1) throw new Error('reload');
                return r.text().then(function (html) { return [r.url, html]; });
            }).then(function (res) {
                var doc = new DOMParser().parseFromString(res[1], 'text/html');
                var main = doc.querySelector('.admin-main');
                var nav = doc.querySelector('.admin-nav');
                if (!main) throw new Error('reload');
                var notices = takeNotices(main);
                adminMain.innerHTML = main.innerHTML;
                notices = notices.concat(takeNotices(adminMain));
                if (nav) document.querySelector('.admin-nav').innerHTML = nav.innerHTML;
                document.title = doc.title;
                if (push) history.pushState({ admin: true }, '', res[0]);
                adminMain.classList.remove('is-loading');
                setAdminMenu(false);
                if (opts.keepScroll) {
                    var pin = function () {
                        window.scrollTo({ top: savedY, left: 0, behavior: 'auto' });
                    };
                    pin();
                    window.requestAnimationFrame(pin);
                    window.setTimeout(pin, 60);
                } else {
                    window.scrollTo({ top: 0, left: 0, behavior: 'auto' });
                }
                initAdminPage();
                if (!opts.swallowNotices && notices.length) {
                    var pick = notices[0];
                    notices.forEach(function (item) {
                        if (item.type === 'error') pick = item;
                    });
                    if (pick && pick.message) toast(pick.message, pick.type);
                }
            }).catch(function () { window.location.href = url; });
        };

        document.addEventListener('submit', function (e) {
            var form = e.target;
            /* Writer saves need a normal multipart post so the cover file is kept. */
            if (e.defaultPrevented || form.hasAttribute('data-ajax-form') || form.hasAttribute('data-calendar-save')
                || form.hasAttribute('data-writer') || form.id === 'delete-story'
                || (form.hasAttribute('data-confirm') && form.getAttribute('data-confirmed') !== '1')
                || form.method.toLowerCase() !== 'post' || !form.closest('.admin-main')) return;
            form.removeAttribute('data-confirmed');
            e.preventDefault();
            clearErrors(form);
            /* Admin checks run in PHP. HTML required must not block the post. */
            form.setAttribute('novalidate', 'novalidate');
            if (window.tinymce) window.tinymce.triggerSave();
            var data = new FormData(form, e.submitter || undefined);
            if (!data.has('csrf_token')) data.append('csrf_token', csrf);
            adminMain.classList.add('is-loading');
            fetch(form.action, {
                method: 'POST', body: data, credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (res.ok) {
                    var target = res.redirect || window.location.href;
                    var same = false;
                    try {
                        same = new URL(target, window.location.href).pathname === window.location.pathname;
                    } catch (err) {}
                    if (res.message) toast(res.message, 'success');
                    loadAdminPage(target, !!(res.redirect && !same), { keepScroll: same, swallowNotices: true });
                    return;
                }
                adminMain.classList.remove('is-loading');
                showErrors(form, res.errors);
                toast(res.message || 'Please check the highlighted fields.', 'error');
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
            if (writerPage(url.href)) return;
            e.preventDefault();
            loadAdminPage(url.href, true);
        });

        window.addEventListener('popstate', function () { loadAdminPage(window.location.href, false); });
    }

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

    /* ---------- Password hint (visual only; submit uses JS validate) ---------- */
    document.querySelectorAll('[data-password-rules]').forEach(function (rules) {
        var form = rules.closest('form');
        var pw = form && form.querySelector('[data-password]');
        if (!pw) return;
        pw.addEventListener('input', function () {
            var who = passwordContext(form);
            rules.classList.toggle('rule-ok', passwordIssue(pw.value, who.email, who.name) === '');
        });
    });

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
    function bindAjaxForms(root) {
        (root || document).querySelectorAll('form[data-ajax-form]').forEach(function (form) {
            if (form.getAttribute('data-ajax-bound') === '1') return;
            form.setAttribute('data-ajax-bound', '1');
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                var btn = form.querySelector('[type="submit"]');
                if (btn) btn.disabled = true;
                clearErrors(form);
                var localErrors = clientValidate(form);
                if (Object.keys(localErrors).length) {
                    showErrors(form, localErrors);
                    toast('Please check the highlighted fields.', 'error');
                    if (btn) btn.disabled = false;
                    return;
                }
                post(form).then(function (res) {
                    if (res.ok && form.hasAttribute('data-wishlist-heart')) {
                        applyWishlistHeart(form, !!res.on_wishlist);
                        toast(res.message || (res.on_wishlist ? 'Saved.' : 'Removed.'), 'success');
                        if (btn) btn.disabled = false;
                        return;
                    }
                    if (res.ok && res.redirect) {
                        window.location.href = res.redirect;
                        return;
                    }
                    showErrors(form, res.errors);
                    toast(res.message || 'Please check the highlighted fields.', 'error');
                    if (btn) btn.disabled = false;
                }).catch(function () {
                    form.submit();
                });
            });
        });
    }
    bindAjaxForms(document);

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
        toast('Please check the highlighted fields.', 'error');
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
        var line = form ? form.closest('.cart-line') : null;
        var linePrice = line ? line.querySelector('.cart-price') : null;
        var subtotalEl = document.querySelector('[data-cart-subtotal]');
        var saving = false;
        var pending = false;

        function paintLine() {
            if (!linePrice) return;
            var unit = parseFloat(linePrice.getAttribute('data-line-unit-ghs'));
            if (!isFinite(unit)) return;
            var lineGhs = unit * parseInt(input.value || '1', 10);
            linePrice.setAttribute('data-money-ghs', lineGhs);
            linePrice.textContent = formatMoney(convertGhs(lineGhs, currencyCfg), currencyCfg);
        }

        function saveQty() {
            if (!form) {
                paintLine();
                return;
            }
            if (saving) {
                pending = true;
                return;
            }
            saving = true;
            if (line) line.classList.add('is-saving');
            post(form).then(function (res) {
                if (!res.ok) {
                    toast(res.message || 'Could not update the quantity.', 'error');
                    return;
                }
                paintLine();
                updateCartBadge(res.count);
                if (subtotalEl && res.total) {
                    subtotalEl.textContent = res.total;
                    var sum = 0;
                    document.querySelectorAll('.cart-price[data-money-ghs]').forEach(function (el) {
                        var value = parseFloat(el.getAttribute('data-money-ghs'));
                        if (isFinite(value)) sum += value;
                    });
                    subtotalEl.setAttribute('data-money-ghs', sum);
                }
            }).catch(function () {
                pending = false;
                toast('Could not update the quantity.', 'error');
            }).then(function () {
                saving = false;
                if (line) line.classList.remove('is-saving');
                if (pending) {
                    pending = false;
                    saveQty();
                }
            });
        }

        function bump(delta) {
            input.value = parseInt(input.value || '1', 10) + delta;
            clamp();
            saveQty();
        }
        if (minus) minus.addEventListener('click', function () { bump(-1); });
        if (plus) plus.addEventListener('click', function () { bump(1); });
        if (form) {
            input.addEventListener('change', function () { clamp(); saveQty(); });
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                clamp();
                saveQty();
            });
        }
    });

    /* ---------- Cart: remove a line without reloading ---------- */
    document.querySelectorAll('form[data-cart-remove]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var line = form.closest('.cart-line');
            var btn = form.querySelector('button');
            if (btn) btn.disabled = true;
            post(form).then(function (res) {
                if (!res.ok) {
                    toast(res.message || 'Could not remove that print.', 'error');
                    if (btn) btn.disabled = false;
                    return;
                }
                if (line) line.remove();
                updateCartBadge(res.count);
                if (res.count < 1) {
                    window.location.reload();
                    return;
                }
                var subtotalEl = document.querySelector('[data-cart-subtotal]');
                if (subtotalEl) {
                    if (res.total) subtotalEl.textContent = res.total;
                    var sum = 0;
                    document.querySelectorAll('.cart-price[data-money-ghs]').forEach(function (el) {
                        var value = parseFloat(el.getAttribute('data-money-ghs'));
                        if (isFinite(value)) sum += value;
                    });
                    subtotalEl.setAttribute('data-money-ghs', sum);
                }
            }).catch(function () {
                toast('Could not remove that print.', 'error');
                if (btn) btn.disabled = false;
            });
        });
    });

    /* ---------- Add to cart / Buy it now ---------- */
    var cartForm = document.querySelector('form[data-cart-form]');
    if (cartForm) {
        var buyIntent = 'add';

        cartForm.querySelectorAll('[data-buy-now], button[value="buy_now"]').forEach(function (btn) {
            btn.addEventListener('click', function () { buyIntent = 'buy_now'; });
        });
        cartForm.querySelectorAll('button[value="add"], button[type="submit"]:not([data-buy-now]):not([value="buy_now"])').forEach(function (btn) {
            btn.addEventListener('click', function () { buyIntent = 'add'; });
        });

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
                    toast(res.message || 'Could not add to cart.', 'error');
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

        cartForm.addEventListener('submit', function (e) {
            e.preventDefault();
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
        var sizeField = form.querySelector('[data-size-field]');
        var idInput = form.querySelector('[data-variant-id]');
        var priceEl = form.querySelector('[data-price]');
        var noteEl = form.querySelector('[data-price-note]');
        var frameField = form.querySelector('[data-frame-field]');
        var stageFrame = document.querySelector('[data-stage-frame]');
        var stageWall = document.querySelector('[data-stage-wall]');
        var caption = document.querySelector('[data-stage-caption]');
        var frameNoted = false;
        var paper = {
            A0: [841, 1189], A1: [594, 841], A2: [420, 594], A3: [297, 420],
            A4: [210, 297], A5: [148, 210], A6: [105, 148], A7: [74, 105], A8: [52, 74]
        };

        function checked(name) {
            var el = form.querySelector('input[name="' + name + '"]:checked');
            return el ? el.value : null;
        }

        function paperSize(label) {
            var key = String(label || '').toUpperCase().replace(/\s+/g, '');
            return paper[key] || null;
        }

        function sheetWidth(label) {
            var mm = paperSize(label);
            var shortSide = mm ? mm[0] : null;
            if (!shortSide) {
                var inch = String(label || '').match(/(\d+(?:\.\d+)?)\s*x\s*(\d+(?:\.\d+)?)/i);
                if (inch) shortSide = Math.min(parseFloat(inch[1]), parseFloat(inch[2])) * 25.4;
            }
            if (!shortSide) return 42;
            return Math.max(16, Math.min(78, 72 * shortSide / 594));
        }

        function renderSizes() {
            var medium = checked('medium');
            if (sizeField) sizeField.hidden = false;
            var previous = sizeBox.querySelector('input:checked');
            var prevSize = previous ? previous.value : null;
            var list = variants.filter(function (v) { return v.medium === medium; });
            var seen = {};
            sizeBox.innerHTML = '';
            list.forEach(function (v) {
                if (seen[v.size]) return;
                seen[v.size] = true;
                var label = document.createElement('label');
                label.className = 'option';
                var span = document.createElement('span');
                span.textContent = v.size;
                var input = document.createElement('input');
                input.type = 'radio';
                input.name = 'size';
                input.value = v.size;
                if (v.size === prevSize || (!prevSize && !sizeBox.querySelector('input'))) input.checked = true;
                label.appendChild(input);
                label.appendChild(span);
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
            var frameEl = form.querySelector('input[name="preview_frame"]:checked');
            var frame = frameEl ? frameEl.value : '';
            if (!v) { priceEl.textContent = '-'; idInput.value = ''; return; }

            idInput.value = v.id;
            priceEl.textContent = formatMoney(
                v.price_ghs != null ? convertGhs(v.price_ghs, currencyCfg) : v.price,
                currencyCfg
            );
            if (noteEl) noteEl.textContent = '';

            if (stageFrame) {
                stageFrame.style.setProperty('--stage-w', sheetWidth(size) + '%');
                var showFrame = frame === 'black' || frame === 'oak';
                stageFrame.className = 'stage-frame medium-' + medium + (showFrame ? ' frame-' + frame : '');
                if (stageWall) stageWall.classList.toggle('is-room', showFrame);
                if (caption) caption.textContent = size || '';
            }
        }

        var firstMedium = form.querySelector('input[name="medium"]');
        if (firstMedium) firstMedium.checked = true;
        renderSizes();
        update();
        form.addEventListener('ask:currency', update);

        form.addEventListener('change', function (e) {
            if (e.target.name === 'medium') renderSizes();
            if (e.target.name === 'preview_frame' && e.target.checked && !frameNoted) {
                frameNoted = true;
                askSwal({
                    title: 'Sold without a frame',
                    text: '',
                    showCancelButton: false,
                    confirmButtonText: 'Continue'
                });
            }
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

    /* ---------- Portfolio cover flow ---------- */
    var coverflow = document.querySelector('[data-coverflow]');
    if (coverflow) {
        var OPEN = 5;
        var SIDE = 58;
        var FOLD = 174;
        var clamp = function (v, lo, hi) { return v < lo ? lo : v > hi ? hi : v; };
        var spreadAspect = function (sw, sh) {
            return sw < 640 && sh > sw ? 0.86 : 1.25;
        };
        var spreadWidth = function (sw, sh) {
            if (sw <= 0 || sh <= 0) return 0;
            var narrow = sw < 640;
            return Math.round(Math.min(sw * (narrow ? 0.78 : 0.62), sh * 0.86 * spreadAspect(sw, sh), 1120));
        };
        var poseFor = function (p, w) {
            var d = Math.abs(p);
            var a = d < 1 ? d : 1;
            var s = p < 0 ? -1 : 1;
            var out = d > 1 ? d - 1 : 0;
            var x = s * (a * (w * 0.5 + w * 0.03) + out * w * 0.055);
            var z = -(a * w * 0.42 + out * w * 0.06);
            var fold = a * a;
            var left = p > 0 ? OPEN + (FOLD - OPEN) * fold : OPEN + (SIDE - OPEN) * a;
            var right = p < 0 ? -(OPEN + (FOLD - OPEN) * fold) : -(OPEN + (SIDE - OPEN) * a);
            var shade = function (deg) { return clamp((Math.abs(deg) - OPEN) / 140, 0, 0.38); };
            return {
                x: x,
                z: z,
                left: left,
                right: right,
                shadeLeft: shade(left),
                shadeRight: shade(right),
                opacity: clamp(7.2 - d, 0, 1),
                hidden: d > 7.2
            };
        };
        var settle = function (pos, velocity, n) {
            return clamp(Math.round(pos + clamp(velocity * 0.18, -1.5, 1.5)), 0, Math.max(0, n - 1));
        };
        var durationFor = function (steps) {
            return steps <= 0 ? 0 : Math.round(380 * Math.sqrt(Math.min(steps, 12)));
        };
        var easeInOut = function (t) {
            return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
        };
        var easeOut = function (t) { return 1 - Math.pow(1 - t, 3); };

        var stage = coverflow.querySelector('[data-cf-stage]');
        var items = Array.prototype.slice.call(coverflow.querySelectorAll('[data-cf-item]'));
        var pageEls = Array.prototype.slice.call(coverflow.querySelectorAll('[data-cf-page]'));
        var n = items.length;
        var width = 0;
        var pos = 0;
        var target = 0;
        var index = 0;
        var tween = null;
        var raf = 0;
        var drag = null;
        var reduced = false;
        var prevBtn = coverflow.querySelector('[data-cf-prev]');
        var nextBtn = coverflow.querySelector('[data-cf-next]');

        var syncAria = function () {
            items.forEach(function (el, i) {
                el.setAttribute('aria-hidden', i === index ? 'false' : 'true');
            });
            if (prevBtn) prevBtn.disabled = index <= 0;
            if (nextBtn) nextBtn.disabled = index >= n - 1;
        };

        var paint = function () {
            var w = width;
            if (!w) return;
            for (var i = 0; i < items.length; i++) {
                var el = items[i];
                var q = poseFor(i - pos, w);
                if (q.hidden) {
                    el.style.visibility = 'hidden';
                    continue;
                }
                el.style.visibility = 'visible';
                el.style.opacity = String(q.opacity);
                el.style.transform = 'translate3d(' + q.x.toFixed(2) + 'px,0,' + q.z.toFixed(2) + 'px)';
                var l = pageEls[i * 2];
                var r = pageEls[i * 2 + 1];
                if (l) {
                    l.style.transform = 'rotateY(' + q.left.toFixed(2) + 'deg)';
                    l.style.setProperty('--cf-s', q.shadeLeft.toFixed(3));
                }
                if (r) {
                    r.style.transform = 'rotateY(' + q.right.toFixed(2) + 'deg)';
                    r.style.setProperty('--cf-s', q.shadeRight.toFixed(3));
                }
            }
            paintGrade();
        };

        var gradeLayers = [];
        var rgbToHsl = function (r, g, b) {
            r /= 255;
            g /= 255;
            b /= 255;
            var max = Math.max(r, g, b);
            var min = Math.min(r, g, b);
            var h = 0;
            var s = 0;
            var l = (max + min) / 2;
            var d = max - min;
            if (d > 1e-6) {
                s = d / (1 - Math.abs(2 * l - 1));
                if (max === r) h = ((g - b) / d) % 6;
                else if (max === g) h = (b - r) / d + 2;
                else h = (r - g) / d + 4;
                h *= 60;
                if (h < 0) h += 360;
            }
            return [h, s, l];
        };
        var hslToRgb = function (h, s, l) {
            h = ((h % 360) + 360) % 360;
            var c = (1 - Math.abs(2 * l - 1)) * s;
            var hp = h / 60;
            var x = c * (1 - Math.abs((hp % 2) - 1));
            var m = l - c / 2;
            var r = 0;
            var g = 0;
            var b = 0;
            if (hp < 1) { r = c; g = x; }
            else if (hp < 2) { r = x; g = c; }
            else if (hp < 3) { g = c; b = x; }
            else if (hp < 4) { g = x; b = c; }
            else if (hp < 5) { r = x; b = c; }
            else { r = c; b = x; }
            return [
                Math.round(clamp((r + m) * 255, 0, 255)),
                Math.round(clamp((g + m) * 255, 0, 255)),
                Math.round(clamp((b + m) * 255, 0, 255))
            ];
        };
        /* Most of the work is warm, so a plain average turns every page khaki.
           Take the most saturated pixels, then stretch the red-to-yellow band
           so a red shirt, an orange cloth, and a yellow shirt stay apart.
           Greens, blues, and purples already read clearly and stay put. */
        var sampleGrade = function (img) {
            try {
                var canvas = document.createElement('canvas');
                var w = 48;
                var h = 32;
                canvas.width = w;
                canvas.height = h;
                var ctx = canvas.getContext('2d', { willReadFrequently: true });
                ctx.drawImage(img, 0, 0, w, h);
                var data = ctx.getImageData(0, 0, w, h).data;
                var pixels = [];
                for (var p = 0; p < data.length; p += 4) {
                    var R = data[p];
                    var G = data[p + 1];
                    var B = data[p + 2];
                    var max = Math.max(R, G, B);
                    var min = Math.min(R, G, B);
                    var dch = max - min;
                    var lum = (max + min) / 2;
                    if (dch < 14 || lum < 12 || lum > 247) continue;
                    var l = lum / 255;
                    var s = (dch / 255) / (1 - Math.abs(2 * l - 1) || 1);
                    if (s < 0.18) continue;
                    var i = p / 4;
                    var dx = ((i % w) + 0.5) / w - 0.5;
                    var dy = (Math.floor(i / w) + 0.5) / h - 0.5;
                    var center = 1 - Math.min(1, Math.sqrt(dx * dx + dy * dy) / 0.75);
                    pixels.push({ score: s * (0.55 + center), r: R, g: G, b: B });
                }
                if (pixels.length < 8) return null;
                pixels.sort(function (a, b) { return b.score - a.score; });
                var take = Math.max(8, Math.round(pixels.length * 0.16));
                var r = 0;
                var g = 0;
                var b = 0;
                for (var k = 0; k < take; k++) {
                    r += pixels[k].r;
                    g += pixels[k].g;
                    b += pixels[k].b;
                }
                return [r / take, g / take, b / take];
            } catch (err) {
                return null;
            }
        };
        var separateGrade = function (rgb) {
            var hsl = rgbToHsl(rgb[0], rgb[1], rgb[2]);
            var h = hsl[0];
            var s = hsl[1];
            if (h < 72 || h > 340) {
                var hue = h > 340 ? h - 360 : h;
                var stretched = 34 + (hue - 34) * 2.05;
                if (stretched < 0) stretched = 0;
                if (stretched > 58) stretched = 58;
                h = (stretched + 360) % 360;
            }
            s = Math.min(1, Math.max(0.72, s));
            return {
                shadow: hslToRgb(h, Math.min(1, s * 0.92), 0.2),
                lifted: hslToRgb(h, s, 0.47)
            };
        };
        var gradeRoot = document.createElement('div');
        gradeRoot.className = 'grade-wash';
        gradeRoot.setAttribute('aria-hidden', 'true');
        var paintGrade = function () {
            for (var i = 0; i < gradeLayers.length; i++) {
                var layer = gradeLayers[i];
                if (layer.dataset.ready !== '1') {
                    layer.style.opacity = '0';
                    continue;
                }
                var d = Math.abs(i - pos);
                var o = d >= 1 ? 0 : 1 - d;
                o = o * o * (3 - 2 * o);
                layer.style.opacity = o < 0.004 ? '0' : o.toFixed(3);
            }
        };
        items.forEach(function (el) {
            var layer = document.createElement('div');
            layer.className = 'grade-wash-layer';
            gradeRoot.appendChild(layer);
            gradeLayers.push(layer);
            var img = el.querySelector('.cf-bg');
            if (!img) return;
            var apply = function () {
                if (!img.naturalWidth) return;
                var rgb = sampleGrade(img);
                if (!rgb) return;
                var split = separateGrade(rgb);
                var shadow = split.shadow;
                var lifted = split.lifted;
                var cssRgb = function (list) { return 'rgb(' + list.join(',') + ')'; };
                layer.style.setProperty('--grade', cssRgb(rgb.map(function (v) { return Math.round(v); })));
                layer.style.setProperty('--grade-dark', cssRgb(shadow));
                layer.style.setProperty('--grade-light', cssRgb(lifted));
                layer.dataset.ready = '1';
                paintGrade();
            };
            if (img.complete) apply();
            else img.addEventListener('load', apply);
        });
        document.body.appendChild(gradeRoot);

        var frame = function (t) {
            raf = 0;
            if (tween) {
                var k = tween.dur > 0 ? clamp((t - tween.t0) / tween.dur, 0, 1) : 1;
                pos = tween.from + (tween.to - tween.from) * tween.ease(k);
                if (k >= 1) tween = null;
            }
            paint();
            if (tween) raf = requestAnimationFrame(frame);
        };

        var kick = function () {
            if (!raf) raf = requestAnimationFrame(frame);
        };

        var openHashedWork = function () {
            var match = (location.hash || '').match(/^#work-(\d+)$/);
            if (!match) return;
            var want = -1;
            items.forEach(function (el, i) {
                if (el.id === 'work-' + match[1]) want = i;
            });
            if (want >= 0) go(want, easeOut);
        };

        var go = function (to, ease) {
            var next = clamp(to, 0, Math.max(0, n - 1));
            if (next !== target) {
                target = next;
                index = next;
                syncAria();
            }
            var dur = reduced ? 0 : durationFor(Math.abs(next - pos));
            tween = {
                from: pos,
                to: next,
                t0: performance.now(),
                dur: dur,
                ease: ease || easeInOut
            };
            kick();
        };

        openHashedWork();
        window.addEventListener('hashchange', openHashedWork);

        var mq = window.matchMedia('(prefers-reduced-motion: reduce)');
        var onMotion = function () { reduced = mq.matches; };
        onMotion();
        if (mq.addEventListener) mq.addEventListener('change', onMotion);
        else if (mq.addListener) mq.addListener(onMotion);

        if (stage && typeof ResizeObserver !== 'undefined') {
            var ro = new ResizeObserver(function (entries) {
                var entry = entries[0];
                if (!entry) return;
                var sw = entry.contentRect.width;
                var sh = entry.contentRect.height;
                var w = spreadWidth(sw, sh);
                width = w;
                coverflow.style.setProperty('--cf-w', w + 'px');
                coverflow.style.setProperty('--cf-h', Math.round(w / spreadAspect(sw, sh)) + 'px');
                paint();
            });
            ro.observe(stage);
        } else if (stage) {
            var measure = function () {
                var sw = stage.clientWidth;
                var sh = stage.clientHeight || Math.round(sw * 0.62);
                width = spreadWidth(sw, sh);
                coverflow.style.setProperty('--cf-w', width + 'px');
                coverflow.style.setProperty('--cf-h', Math.round(width / spreadAspect(sw, sh)) + 'px');
                paint();
            };
            measure();
            window.addEventListener('resize', measure);
        }

        if (stage) {
            stage.addEventListener('pointerdown', function (e) {
                if (e.button !== 0 || n < 1) return;
                if (e.target.closest('a, button')) return;
                tween = null;
                drag = {
                    id: e.pointerId,
                    x: e.clientX,
                    from: pos,
                    lastX: e.clientX,
                    lastT: e.timeStamp,
                    v: 0,
                    moved: false
                };
            });
            stage.addEventListener('pointermove', function (e) {
                if (!drag || drag.id !== e.pointerId || !width) return;
                var dx = e.clientX - drag.x;
                if (!drag.moved && Math.abs(dx) > 6) {
                    drag.moved = true;
                    stage.setAttribute('data-drag', '');
                    try { stage.setPointerCapture(e.pointerId); } catch (err) {}
                }
                if (!drag.moved) return;
                var dt = Math.max(1, e.timeStamp - drag.lastT);
                drag.v = drag.v * 0.6 + (-(e.clientX - drag.lastX) / (width * 0.42) / (dt / 1000)) * 0.4;
                drag.lastX = e.clientX;
                drag.lastT = e.timeStamp;
                pos = clamp(drag.from - dx / (width * 0.42), -0.3, n - 0.7);
                kick();
            });
            var endDrag = function (e) {
                if (!drag || drag.id !== e.pointerId) return;
                var d = drag;
                drag = null;
                stage.removeAttribute('data-drag');
                if (d.moved) {
                    go(settle(pos, d.v, n), easeOut);
                    return;
                }
                var hit = e.target.closest('[data-i]');
                var i = hit ? Number(hit.getAttribute('data-i')) : target;
                if (!Number.isFinite(i)) i = target;
                if (i === target && hit && hit.hasAttribute('data-cf-open')) {
                        if (typeof window.askOpenWorkLightbox === 'function') {
                        window.askOpenWorkLightbox(hit);
                    }
                    return;
                }
                go(i);
            };
            stage.addEventListener('pointerup', endDrag);
            stage.addEventListener('pointercancel', endDrag);

            var wheelAcc = 0;
            var wheelAt = 0;
            stage.addEventListener('wheel', function (e) {
                if (Math.abs(e.deltaX) <= Math.abs(e.deltaY)) return;
                wheelAcc += e.deltaX;
                if (Math.abs(wheelAcc) < 40 || e.timeStamp - wheelAt < 320) return;
                wheelAt = e.timeStamp;
                go(target + (wheelAcc > 0 ? 1 : -1));
                wheelAcc = 0;
            }, { passive: true });
        }

        coverflow.addEventListener('keydown', function (e) {
            if (!coverflow.contains(e.target) && document.activeElement !== coverflow) return;
            var map = { ArrowRight: 1, ArrowDown: 1, PageDown: 1, ArrowLeft: -1, ArrowUp: -1, PageUp: -1 };
            if (e.key in map) {
                e.preventDefault();
                go(target + map[e.key]);
            } else if (e.key === 'Home') {
                e.preventDefault();
                go(0);
            } else if (e.key === 'End') {
                e.preventDefault();
                go(n - 1);
            } else if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                if (items[index] && typeof window.askOpenWorkLightbox === 'function') {
                    window.askOpenWorkLightbox(items[index]);
                }
            }
        });

        syncAria();
        paint();

        if (prevBtn) prevBtn.addEventListener('click', function () { go(target - 1); });
        if (nextBtn) nextBtn.addEventListener('click', function () { go(target + 1); });
        var viewBtn = coverflow.querySelector('[data-cf-view]');
        if (viewBtn) {
            viewBtn.addEventListener('click', function () {
                if (items[index] && typeof window.askOpenWorkLightbox === 'function') {
                    window.askOpenWorkLightbox(items[index]);
                }
            });
        }

    }
    /* ---------- Portfolio work lightbox ---------- */
    var box = document.querySelector('[data-lightbox-box]');
    if (box) {
        var boxMedia = box.querySelector('[data-lightbox-media]');
        var boxActions = box.querySelector('[data-lightbox-actions]');
        var closeBox = function () {
            box.hidden = true;
            boxMedia.innerHTML = '';
            var grid = box.querySelector('[data-lightbox-set]');
            if (grid) {
                grid.innerHTML = '';
                grid.hidden = true;
            }
            if (boxActions) {
                boxActions.innerHTML = '';
                boxActions.hidden = true;
            }
            document.body.style.overflow = '';
            if (sheetReturn && typeof sheetReturn.focus === 'function') {
                sheetReturn.focus();
            }
            sheetReturn = null;
        };
        var fillActions = function (el) {
            if (!boxActions) return;
            boxActions.innerHTML = '';
            var storyUrl = el.getAttribute('data-story-url') || '';
            var storyLabel = el.getAttribute('data-story-label') || 'Read about this image';
            var pressUrl = el.getAttribute('data-press-url') || '';
            var pressLabel = el.getAttribute('data-press-label') || 'Featured elsewhere';
            var story = null;
            var press = null;
            if (storyUrl) {
                story = document.createElement('a');
                story.className = 'lightbox-story';
                story.href = storyUrl;
                story.textContent = storyLabel;
                boxActions.appendChild(story);
            }
            if (pressUrl) {
                press = document.createElement('a');
                press.className = 'lightbox-press';
                press.href = pressUrl;
                press.target = '_blank';
                press.rel = 'noopener';
                press.appendChild(document.createTextNode(pressLabel));
                var ext = document.createElement('span');
                ext.className = 'ext';
                ext.setAttribute('aria-hidden', 'true');
                ext.textContent = '↗';
                press.appendChild(ext);
            }
            if (story && press) {
                var sep = document.createElement('span');
                sep.className = 'lightbox-actions-sep';
                sep.setAttribute('aria-hidden', 'true');
                boxActions.appendChild(sep);
            }
            if (press) {
                boxActions.appendChild(press);
            }
            boxActions.hidden = !boxActions.childNodes.length;
        };
        var sheetReturn = null;
        var parseSet = function (el) {
            var set = [];
            try {
                var parsed = JSON.parse(el.getAttribute('data-frames') || '[]');
                if (Array.isArray(parsed)) set = parsed.filter(Boolean);
            } catch (err) {
                set = [];
            }
            var src = el.getAttribute('data-src') || '';
            if (src && set.indexOf(src) === -1) set.unshift(src);
            return set;
        };
        var showHero = function (el, url) {
            boxMedia.innerHTML = '';
            var embed = el.getAttribute('data-embed') || '';
            if (embed && !url) {
                var frame = document.createElement('div');
                frame.className = 'video-frame';
                var iframe = document.createElement('iframe');
                iframe.src = embed;
                iframe.title = el.getAttribute('data-title') || 'Film';
                iframe.allow = 'autoplay; fullscreen; picture-in-picture';
                iframe.allowFullscreen = true;
                frame.appendChild(iframe);
                boxMedia.appendChild(frame);
                return;
            }
            if (!url) return;
            var img = document.createElement('img');
            img.src = url;
            img.alt = el.getAttribute('data-title') || '';
            boxMedia.appendChild(img);
        };
        var showSet = function (el, set, current) {
            var grid = box.querySelector('[data-lightbox-set]');
            if (!grid) return;
            grid.innerHTML = '';
            if (set.length < 2) {
                grid.hidden = true;
                return;
            }
            grid.hidden = false;
            set.forEach(function (url, i) {
                if (url === current) return;
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'work-sheet-frame';
                btn.setAttribute('aria-label', 'Show photograph ' + (i + 1));
                var thumb = document.createElement('img');
                thumb.src = url;
                thumb.alt = '';
                btn.appendChild(thumb);
                btn.addEventListener('click', function (ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    showHero(el, url);
                    showSet(el, set, url);
                });
                grid.appendChild(btn);
            });
        };
        window.askOpenWorkLightbox = function (el) {
            if (!el) return;
            var set = parseSet(el);
            var idx = Number(el.getAttribute('data-i'));
            var layer = Number.isFinite(idx) ? document.querySelectorAll('.grade-wash-layer')[idx] : null;
            if (layer) {
                var dark = layer.style.getPropertyValue('--grade-dark').trim();
                var grade = layer.style.getPropertyValue('--grade').trim();
                if (dark) box.style.setProperty('--sheet-a', dark);
                if (grade) box.style.setProperty('--sheet-b', grade);
            }
            showHero(el, set[0] || '');
            showSet(el, set, set[0] || '');
            box.querySelector('[data-lightbox-title]').textContent = el.getAttribute('data-title') || '';
            var meta = box.querySelector('[data-lightbox-meta]');
            var metaText = el.getAttribute('data-meta') || '';
            meta.textContent = metaText;
            meta.hidden = metaText === '';
            var desc = box.querySelector('[data-lightbox-desc]');
            var descText = el.getAttribute('data-text') || '';
            desc.textContent = descText;
            desc.hidden = descText === '';
            fillActions(el);
            sheetReturn = document.activeElement;
            box.hidden = false;
            document.body.style.overflow = 'hidden';
            var closeBtn = box.querySelector('[data-lightbox-close]');
            if (closeBtn) closeBtn.focus();
        };
        document.querySelectorAll('[data-lightbox]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                window.askOpenWorkLightbox(btn);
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
            if (panelText) panelText.textContent = note || '';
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
                    if (panelText) panelText.textContent = 'No open times';
                    if (panelBody) panelBody.hidden = true;
                    if (bookingTime) bookingTime.value = '';
                    return;
                }
                if (panelText) panelText.textContent = '';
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
            if (msgLabel) msgLabel.textContent = fixed ? 'Anything we should know? (optional)' : 'Tell us about the project (at least 10 characters)';
            var msgField = msgLabel ? msgLabel.parentElement.querySelector('textarea') : null;
            if (msgField) {
                if (fixed) msgField.removeAttribute('minlength');
                else msgField.setAttribute('minlength', '10');
            }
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

    /* ---------- Admin print form: dynamic size rows ---------- */
    function initPrintForm() {
        var form = document.querySelector('[data-print-form]');
        if (!form || form.dataset.bound === '1') return;
        form.dataset.bound = '1';

        var defaultMedium = form.getAttribute('data-default-medium') || 'luster';
        var variantList = form.querySelector('[data-variant-list]');
        var addVariantBtn = form.querySelector('[data-add-variant]');
        if (!variantList) return;

        function reindexVariants() {
            Array.prototype.forEach.call(variantList.querySelectorAll('[data-variant-row]'), function (row, i) {
                row.querySelectorAll('[name]').forEach(function (el) {
                    el.name = el.name.replace(/variants\[\d+]/, 'variants[' + i + ']');
                });
            });
        }

        function clearVariantRow(row) {
            var hid = row.querySelector('input[name*="[variant_id]"]');
            if (hid) hid.value = '0';
            var size = row.querySelector('select[name*="[size_label]"]');
            if (size) size.value = '';
            var medium = row.querySelector('[data-variant-medium]');
            if (medium) medium.value = defaultMedium;
            var price = row.querySelector('input[name*="[price]"]');
            if (price) price.value = '';
        }

        function removeVariantRow(row) {
            var rows = variantList.querySelectorAll('[data-variant-row]');
            if (rows.length <= 1) {
                clearVariantRow(row);
                return;
            }
            row.remove();
            reindexVariants();
        }

        variantList.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-remove-variant]');
            if (!btn || !variantList.contains(btn)) return;
            e.preventDefault();
            var row = btn.closest('[data-variant-row]');
            if (row) removeVariantRow(row);
        });

        if (addVariantBtn) {
            addVariantBtn.addEventListener('click', function (e) {
                e.preventDefault();
                var first = variantList.querySelector('[data-variant-row]');
                if (!first) return;
                var clone = first.cloneNode(true);
                clearVariantRow(clone);
                variantList.appendChild(clone);
                reindexVariants();
            });
        }
    }

    /* ---------- Admin Home & About: socials + homepage slides ---------- */
    function initSiteForm() {
        var form = document.querySelector('[data-site-form]');
        if (!form || form.dataset.bound === '1') return;
        form.dataset.bound = '1';

        var list = form.querySelector('[data-social-list]');
        var add = form.querySelector('[data-add-social]');
        if (list && add) {
            function reindexSocials() {
                Array.prototype.forEach.call(list.querySelectorAll('[data-social-row]'), function (row, i) {
                    row.querySelectorAll('[name]').forEach(function (el) {
                        el.name = el.name.replace(/social_rows\[\d+]/, 'social_rows[' + i + ']');
                    });
                });
            }
            function clearSocialRow(row) {
                row.querySelectorAll('input').forEach(function (i) { i.value = ''; });
            }
            list.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-remove-social]');
                if (!btn || !list.contains(btn)) return;
                e.preventDefault();
                var row = btn.closest('[data-social-row]');
                if (!row) return;
                if (list.querySelectorAll('[data-social-row]').length <= 1) {
                    clearSocialRow(row);
                    return;
                }
                row.remove();
                reindexSocials();
            });
            add.addEventListener('click', function (e) {
                e.preventDefault();
                var first = list.querySelector('[data-social-row]');
                if (!first) return;
                var clone = first.cloneNode(true);
                clearSocialRow(clone);
                list.appendChild(clone);
                reindexSocials();
            });
        }

        var slides = form.querySelector('[data-home-slides]');
        if (!slides) return;

        function reindexReplace() {
            Array.prototype.forEach.call(slides.querySelectorAll('[data-slide-row]'), function (row, i) {
                var file = row.querySelector('input[type="file"]');
                if (file) file.name = 'slide_replace_' + i;
            });
        }

        function numberRows() {
            Array.prototype.forEach.call(slides.querySelectorAll('[data-slide-row]'), function (row, i) {
                var pos = row.querySelector('[data-slide-pos]');
                if (pos) pos.value = String(i + 1);
            });
        }

        function moveToIndex(row, index) {
            var rows = Array.prototype.filter.call(slides.querySelectorAll('[data-slide-row]'), function (item) {
                return item !== row;
            });
            var target = Math.max(0, Math.min(rows.length, index));
            slides.insertBefore(row, rows[target] || null);
            numberRows();
            reindexReplace();
        }

        slides.addEventListener('click', function (e) {
            var remove = e.target.closest('[data-slide-remove]');
            if (!remove || !slides.contains(remove)) return;
            e.preventDefault();
            if (typeof form.reportValidity === 'function' && !form.reportValidity()) return;
            var gone = remove.closest('[data-slide-row]');
            if (gone) gone.remove();
            numberRows();
            reindexReplace();
            if (typeof form.requestSubmit === 'function') form.requestSubmit();
            else form.submit();
        });

        var posTimer;
        function applyPosition(pos) {
            var row = pos.closest('[data-slide-row]');
            var next = parseInt(pos.value, 10);
            if (!row || !next) return;
            moveToIndex(row, next - 1);
        }
        slides.addEventListener('input', function (e) {
            var pos = e.target.closest('[data-slide-pos]');
            if (!pos || !slides.contains(pos)) return;
            clearTimeout(posTimer);
            posTimer = setTimeout(function () { applyPosition(pos); }, 250);
        });
        slides.addEventListener('change', function (e) {
            var pos = e.target.closest('[data-slide-pos]');
            if (!pos || !slides.contains(pos)) return;
            clearTimeout(posTimer);
            applyPosition(pos);
        });

        var dragRow = null;
        slides.addEventListener('dragstart', function (e) {
            var handle = e.target.closest('[data-slide-handle]');
            var row = handle && handle.closest('[data-slide-row]');
            if (!row) return;
            dragRow = row;
            row.classList.add('is-dragging');
            e.dataTransfer.effectAllowed = 'move';
        });
        slides.addEventListener('dragend', function () {
            if (dragRow) dragRow.classList.remove('is-dragging');
            dragRow = null;
            numberRows();
            reindexReplace();
        });
        slides.addEventListener('dragover', function (e) {
            e.preventDefault();
            var over = e.target.closest('[data-slide-row]');
            if (!dragRow || !over || over === dragRow) return;
            var rect = over.getBoundingClientRect();
            var before = (e.clientY - rect.top) < rect.height / 2;
            slides.insertBefore(dragRow, before ? over : over.nextSibling);
        });
        slides.querySelectorAll('[data-slide-handle]').forEach(function (handle) {
            handle.setAttribute('draggable', 'true');
        });

        function bindSlideFrame(row) {
            var frame = row.querySelector('[data-slide-frame]');
            var img = row.querySelector('[data-slide-preview]');
            var xInput = row.querySelector('[data-slide-x]');
            var yInput = row.querySelector('[data-slide-y]');
            if (!frame || !img || !xInput || !yInput || frame.dataset.bound === '1') return;
            frame.dataset.bound = '1';

            function paint() {
                var x = Math.max(0, Math.min(100, parseFloat(xInput.value) || 0));
                var y = Math.max(0, Math.min(100, parseFloat(yInput.value) || 0));
                img.style.objectPosition = x + '% ' + y + '%';
            }
            xInput.addEventListener('input', paint);
            yInput.addEventListener('input', paint);

            var pan = null;
            frame.addEventListener('pointerdown', function (e) {
                if (e.button !== undefined && e.button !== 0) return;
                pan = {
                    id: e.pointerId,
                    sx: e.clientX,
                    sy: e.clientY,
                    ox: parseFloat(xInput.value) || 50,
                    oy: parseFloat(yInput.value) || 50,
                    w: frame.clientWidth || 1,
                    h: frame.clientHeight || 1
                };
                frame.classList.add('is-panning');
                frame.setPointerCapture(e.pointerId);
            });
            frame.addEventListener('pointermove', function (e) {
                if (!pan || e.pointerId !== pan.id) return;
                var x = pan.ox - ((e.clientX - pan.sx) / pan.w) * 100;
                var y = pan.oy - ((e.clientY - pan.sy) / pan.h) * 100;
                xInput.value = String(Math.round(Math.max(0, Math.min(100, x))));
                yInput.value = String(Math.round(Math.max(0, Math.min(100, y))));
                paint();
            });
            function endPan(e) {
                if (!pan || (e && e.pointerId !== pan.id)) return;
                pan = null;
                frame.classList.remove('is-panning');
            }
            frame.addEventListener('pointerup', endPan);
            frame.addEventListener('pointercancel', endPan);

            var file = row.querySelector('[data-slide-file]');
            if (!file) return;
            file.addEventListener('change', function () {
                xInput.value = '50';
                yInput.value = '50';
                paint();
                var picked = file.files && file.files[0];
                if (!picked) return;
                var reader = new FileReader();
                reader.onload = function () { img.src = reader.result; };
                reader.readAsDataURL(picked);
            });
        }
        slides.querySelectorAll('[data-slide-row]').forEach(bindSlideFrame);
    }

    function paintServerErrors(root) {
        var node = (root || document).querySelector('script[data-server-errors]');
        if (!node) return;
        var errors = {};
        try { errors = JSON.parse(node.textContent || '{}'); } catch (err) { errors = {}; }
        node.remove();
        var names = Object.keys(errors || {});
        if (!names.length) return;
        var input = document.querySelector('[name="' + names[0] + '"]');
        var form = input && input.form;
        if (form) showErrors(form, errors);
    }

    function initAdminPage() {
        document.querySelectorAll('.admin-main form').forEach(function (form) {
            form.setAttribute('novalidate', 'novalidate');
        });
        initAvailabilityCalendar();
        initPrintForm();
        initSiteForm();
        initOrderNote();
        paintServerErrors(document);
    }

    /* Courier name and phone are required only when the order goes out for delivery. */
    function initOrderNote() {
        var input = document.querySelector('[data-order-note]');
        var select = document.querySelector('form select[name="status"]');
        var hint = document.querySelector('[data-order-note-hint]');
        if (!input || !select || !hint || input.dataset.bound === '1') return;
        input.dataset.bound = '1';
        var label = input.closest('label');
        var form = input.closest('form');
        var physical = form && form.getAttribute('data-has-physical') === '1';

        function labelText(text) {
            if (!label) return;
            var node = label.firstChild;
            if (node && node.nodeType === 3) node.nodeValue = text + ' ';
        }

        function sync() {
            var status = select.value;
            if (status === 'shipped' && physical) {
                input.required = true;
                labelText('Courier name and phone');
                input.placeholder = 'Ama Mensah, 024 000 0000';
                hint.textContent = 'Emailed to the buyer, so they have the name and number if they miss the call.';
            } else if (status === 'cancelled' || status === 'refunded') {
                input.required = false;
                labelText('Note for the buyer');
                input.placeholder = 'Optional. Included in the email if you write one.';
                hint.textContent = 'The buyer is emailed about this change. What you write here is included.';
            } else {
                input.required = false;
                labelText('Note for your records');
                input.placeholder = 'Optional. Only saved on this order.';
                hint.textContent = 'The buyer is not emailed for this step.';
            }
        }

        select.addEventListener('change', sync);
        sync();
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
                title.textContent = 'Choose a date';
                text.hidden = false;
                text.textContent = '';
                return;
            }

            body.hidden = false;
            var sorted = selected.slice().sort();
            var first = data[sorted[0]] || { times: [], custom: false, note: '', booked: [] };

            if (sorted.length === 1) {
                title.textContent = niceDate(sorted[0], true);
                text.textContent = '';
                text.hidden = true;
            } else {
                title.textContent = sorted.length + ' dates — same times for all';
                text.hidden = false;
                text.textContent = sorted.map(function (d) { return niceDate(d); }).join(', ');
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
            var keep = document.querySelector('[data-keep-selecting]');
            var multi = (keep && keep.checked) || e.metaKey || e.ctrlKey || e.shiftKey;
            if (multi) {
                var i = selected.indexOf(d);
                if (i === -1) selected.push(d); else selected.splice(i, 1);
            } else {
                selected = [d];
            }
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
            var modeEl = form.querySelector('input[name="mode"]:checked');
            var open = !modeEl || modeEl.value === 'open';
            if (!isReset && open && !timesBox.querySelector('input:checked')) {
                timesBox.classList.add('is-invalid');
                bookedNote.hidden = false;
                bookedNote.textContent = 'Choose a time.';
                return;
            }
            if (!selected.length) {
                toast('Choose a date.', 'error');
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
                    toast(res.message || 'Could not save.', 'error');
                    return;
                }
                Object.keys(res.days || {}).forEach(function (d) { paintCell(d, res.days[d]); });
                toast(res.message || 'Saved.', 'success');
                render();
                if (opField) opField.value = 'save_dates';
            }).catch(function () {
                if (saveBtn) saveBtn.disabled = false;
                resetButton.disabled = false;
                toast('Could not save. Try again.', 'error');
            });
        });

        preselect.forEach(function (d) { if (data[d]) selected.push(d); });
        render();
    }
    initAdminPage();

    /* ---------- In-page section tabs / hash links (smooth + header offset) ---------- */
    (function initSectionTabs() {
        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function headerOffset() {
            var header = document.querySelector('.site-header');
            var h = header ? header.getBoundingClientRect().height : 0;
            return Math.round(h + 16);
        }

        function scrollToId(id, behavior) {
            if (!id) return false;
            var el = document.getElementById(id);
            if (!el) return false;
            var top = el.getBoundingClientRect().top + window.pageYOffset - headerOffset();
            window.scrollTo({
                top: Math.max(0, top),
                behavior: behavior || (reduceMotion ? 'auto' : 'smooth')
            });
            return true;
        }

        function setActiveTab(id) {
            document.querySelectorAll('[data-section-tabs]').forEach(function (nav) {
                nav.querySelectorAll('[data-section-tab]').forEach(function (tab) {
                    var hash = (tab.getAttribute('href') || '').replace(/^.*#/, '');
                    tab.classList.toggle('active', hash === id);
                });
            });
        }

        function samePageHash(anchor) {
            if (!(anchor instanceof HTMLAnchorElement)) return null;
            try {
                var url = new URL(anchor.href, window.location.href);
                if (url.pathname !== window.location.pathname) return null;
                if (url.search !== window.location.search) return null;
                if (!url.hash || url.hash.length < 2) return null;
                return url.hash.slice(1);
            } catch (err) {
                return null;
            }
        }

        document.addEventListener('click', function (e) {
            var anchor = e.target.closest && e.target.closest('a[href*="#"]');
            if (!anchor) return;
            var id = samePageHash(anchor);
            if (!id) return;
            if (!document.getElementById(id)) return;
            e.preventDefault();
            if (scrollToId(id)) {
                if (history.replaceState) {
                    history.replaceState(null, '', '#' + id);
                } else {
                    location.hash = id;
                }
                setActiveTab(id);
            }
        });

        function onHashLanding() {
            var id = (location.hash || '').replace(/^#/, '');
            if (!id) return;
            setActiveTab(id);
            // Wait a tick so sticky header / late layout settle (esp. after ?service=#enquire)
            window.requestAnimationFrame(function () {
                scrollToId(id, reduceMotion ? 'auto' : 'smooth');
            });
        }

        if (document.readyState === 'complete') onHashLanding();
        else window.addEventListener('load', onHashLanding);

        var observed = [];
        document.querySelectorAll('[data-section-tabs] [data-section-tab]').forEach(function (tab) {
            var id = (tab.getAttribute('href') || '').replace(/^.*#/, '');
            var el = id && document.getElementById(id);
            if (el) observed.push(el);
        });
        if (observed.length && 'IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries) {
                var visible = entries
                    .filter(function (en) { return en.isIntersecting; })
                    .sort(function (a, b) { return b.intersectionRatio - a.intersectionRatio; });
                if (!visible.length) return;
                setActiveTab(visible[0].target.id);
            }, {
                rootMargin: '-' + headerOffset() + 'px 0px -45% 0px',
                threshold: [0.15, 0.35, 0.6]
            });
            observed.forEach(function (el) { io.observe(el); });
        }
    })();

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
                    toast(out.message || 'Could not delete account.', 'error');
                }).catch(function () {
                    toast('Could not delete account.', 'error');
                });
            });
        });
    }

    /* ---------- Country → currency picker ---------- */
    document.querySelectorAll('[data-currency-form]').forEach(function (form) {
        var trigger = form.querySelector('[data-currency-trigger]');
        var menu = form.querySelector('[data-currency-menu]');
        var countryInput = form.querySelector('[data-currency-country]');
        if (!trigger || !menu || !countryInput) return;

        var setOpen = function (open) {
            menu.hidden = !open;
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        var currencyBusy = false;

        var submitCountry = function (country, option) {
            if (currencyBusy) return;
            currencyBusy = true;
            trigger.disabled = true;
            countryInput.value = country;
            var data = new FormData(form);
            if (!data.has('csrf_token')) data.append('csrf_token', csrf);
            fetch(form.action, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            }).then(function (r) { return r.json(); }).then(function (out) {
                if (!out.ok) {
                    currencyBusy = false;
                    trigger.disabled = false;
                    toast(out.message || 'Could not update currency.', 'error');
                    return;
                }
                if (!out.currency) {
                    window.location.reload();
                    return;
                }
                if (option) {
                    menu.querySelectorAll('[data-currency-option]').forEach(function (el) {
                        var active = el === option;
                        el.classList.toggle('is-active', active);
                        el.setAttribute('aria-selected', active ? 'true' : 'false');
                    });
                    var chosenFlag = option.querySelector('.currency-option-flag');
                    var triggerFlag = trigger.querySelector('.currency-trigger-flag');
                    if (chosenFlag && triggerFlag) triggerFlag.textContent = chosenFlag.textContent;
                    var triggerPlace = trigger.querySelector('.currency-trigger-place');
                    if (triggerPlace) triggerPlace.textContent = option.getAttribute('data-place') || '';
                    var triggerCode = trigger.querySelector('.currency-trigger-code');
                    if (triggerCode) triggerCode.textContent = option.getAttribute('data-currency') || '';
                    trigger.setAttribute('title', 'Prices for ' + country + ' (' + (option.getAttribute('data-currency') || '') + ')');
                }
                repricePage(out.currency);
                toast(out.message || 'Prices updated.', 'success');
                currencyBusy = false;
                trigger.disabled = false;
            }).catch(function () {
                currencyBusy = false;
                trigger.disabled = false;
                form.submit();
            });
        };

        trigger.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            setOpen(menu.hidden);
        });

        menu.querySelectorAll('[data-currency-option]').forEach(function (option) {
            option.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var country = option.getAttribute('data-country') || '';
                if (!country || country === countryInput.value) {
                    setOpen(false);
                    return;
                }
                setOpen(false);
                submitCountry(country, option);
            });
        });

        document.addEventListener('click', function (e) {
            if (!form.contains(e.target)) setOpen(false);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') setOpen(false);
        });
    });

    /* ---------- Shop filters: swap the grid without reloading ---------- */
    document.querySelectorAll('[data-shop-filters]').forEach(function (form) {
        var results = document.querySelector('[data-shop-results]');
        if (!results) return;
        var search = form.querySelector('[data-shop-search]');
        var timer = null;
        var controller = null;
        var seq = 0;

        var load = function () {
            var mine = ++seq;
            var clean = new URLSearchParams();
            new FormData(form).forEach(function (value, key) {
                if (String(value).trim() !== '') clean.append(key, value);
            });
            var url = new URL(form.action || window.location.href, window.location.href);
            url.search = clean.toString();

            if (controller) controller.abort();
            controller = new AbortController();
            results.classList.add('is-loading');
            fetch(url.href, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal
            }).then(function (r) { return r.text(); }).then(function (html) {
                if (mine !== seq) return;
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var fresh = doc.querySelector('[data-shop-results]');
                if (!fresh) {
                    window.location.href = url.href;
                    return;
                }
                var head = document.querySelector('[data-shop-head]');
                var freshHead = doc.querySelector('[data-shop-head]');
                if (head && freshHead) head.innerHTML = freshHead.innerHTML;
                results.innerHTML = fresh.innerHTML;
                bindAjaxForms(results);
                if (doc.title) document.title = doc.title;
                window.history.replaceState({}, '', url.href);
            }).catch(function (err) {
                if (mine === seq && (!err || err.name !== 'AbortError')) window.location.href = url.href;
            }).then(function () {
                if (mine === seq) results.classList.remove('is-loading');
            });
        };

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            load();
        });
        if (search) {
            search.addEventListener('input', function () {
                window.clearTimeout(timer);
                timer = window.setTimeout(load, 260);
            });
        }
    });

    /* ---------- Landing home: full-bleed crossfade + soft header/parallax ---------- */
    (function () {
        var root = document.querySelector('[data-landing]');
        if (!root) return;

        var slides = root.querySelectorAll('.landing-slide');
        var stage = root.querySelector('.landing-stage');
        var keep = root.querySelector('.home-scroll');
        var header = document.querySelector('.site-header');
        var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var timer = null;
        var i = 0;
        var INTERVAL = 3200;
        var ticking = false;

        var advance = function () {
            if (slides.length < 2) return;
            slides[i].classList.remove('is-active');
            i = (i + 1) % slides.length;
            slides[i].classList.add('is-active');
        };
        var start = function () {
            if (reduce || slides.length < 2 || timer) return;
            timer = window.setInterval(advance, INTERVAL);
        };
        var stop = function () {
            if (!timer) return;
            window.clearInterval(timer);
            timer = null;
        };

        var syncChrome = function () {
            var heroBottom = root.getBoundingClientRect().bottom;
            var solid = heroBottom <= 72;
            if (header) header.classList.toggle('is-solid', solid);
            if (keep) {
                var fade = Math.max(0, Math.min(1, 1 - (window.scrollY / Math.max(180, window.innerHeight * 0.35))));
                keep.style.opacity = String(fade);
                keep.style.pointerEvents = fade < 0.12 ? 'none' : '';
            }
            if (stage && !reduce) {
                var shift = Math.min(12, Math.max(0, window.scrollY * 0.08));
                stage.style.transform = shift ? 'translate3d(0, ' + shift + '%, 0)' : '';
            }
            ticking = false;
        };
        var onScroll = function () {
            if (ticking) return;
            ticking = true;
            window.requestAnimationFrame(syncChrome);
        };

        start();
        syncChrome();
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll);
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) stop();
            else start();
        });
    })();

    /* ---------- Header Work / Shop menus (click to open, no parent navigation) ---------- */
    (function () {
        var items = Array.prototype.slice.call(document.querySelectorAll('[data-nav-item]'));
        if (!items.length) return;

        var closeAll = function (except) {
            items.forEach(function (item) {
                if (except && item === except) return;
                var trigger = item.querySelector('[data-nav-trigger]');
                var panel = item.querySelector('[data-nav-panel]');
                if (!trigger || !panel) return;
                panel.hidden = true;
                trigger.setAttribute('aria-expanded', 'false');
            });
        };

        items.forEach(function (item) {
            var trigger = item.querySelector('[data-nav-trigger]');
            var panel = item.querySelector('[data-nav-panel]');
            if (!trigger || !panel) return;

            trigger.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var open = panel.hidden;
                closeAll();
                if (open) {
                    panel.hidden = false;
                    trigger.setAttribute('aria-expanded', 'true');
                }
            });

            item.addEventListener('mouseenter', function () {
                if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
                    closeAll(item);
                    panel.hidden = false;
                    trigger.setAttribute('aria-expanded', 'true');
                }
            });
            item.addEventListener('mouseleave', function () {
                if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
                    panel.hidden = true;
                    trigger.setAttribute('aria-expanded', 'false');
                }
            });
        });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('[data-nav-item]')) closeAll();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeAll();
        });
    })();

    showPageNotices(document);

})();
