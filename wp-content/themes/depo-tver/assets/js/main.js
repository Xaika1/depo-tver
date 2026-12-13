(function () {
    'use strict';

    var $ = function (s, c) { return (c || document).querySelector(s); };
    var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
    var loadedAt = Date.now();
    var root = document.documentElement;

    var header = $('[data-header]');
    function setHeaderHeight() {
        if (header) {
            root.style.setProperty('--header-h', header.getBoundingClientRect().bottom + 'px');
        }
    }
    if (header) {
        var onScroll = function () {
            header.classList.toggle('is-scrolled', window.scrollY > 40);
        };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', setHeaderHeight);
        setHeaderHeight();
    }

    var navToggle = $('[data-nav-toggle]');
    function closeNav() {
        if (!header) return;
        header.classList.remove('nav-open');
        document.body.classList.remove('nav-locked');
        if (navToggle) navToggle.setAttribute('aria-expanded', 'false');
    }
    if (navToggle && header) {
        navToggle.addEventListener('click', function () {
            setHeaderHeight();
            var open = !header.classList.contains('nav-open');
            header.classList.toggle('nav-open', open);
            document.body.classList.toggle('nav-locked', open);
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }
    $$('.sub-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var li = btn.closest('li');
            var open = !li.classList.contains('sub-open');
            li.classList.toggle('sub-open', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });

    var search = $('[data-search]');
    $$('[data-search-open]').forEach(function (b) {
        b.addEventListener('click', function () {
            if (!search) return;
            search.hidden = false;
            var input = $('input[type=search]', search);
            if (input) input.focus();
        });
    });
    $$('[data-search-close]').forEach(function (b) {
        b.addEventListener('click', function () { if (search) search.hidden = true; });
    });

    var modal = $('#depo-modal');
    var lastTrigger = null;
    function openModal(type) {
        if (!modal) return;
        var pane = null;
        $$('[data-modal-pane]', modal).forEach(function (p) {
            var match = p.getAttribute('data-modal-pane') === type;
            p.hidden = !match;
            if (match) pane = p;
        });
        if (!pane) return;
        var title = $('.modal__title', pane);
        if (title) modal.setAttribute('aria-labelledby', title.id);
        closeNav();
        if (typeof modal.showModal === 'function') {
            modal.showModal();
        } else {
            modal.setAttribute('open', '');
        }
        var first = $('input:not([type=hidden]):not([tabindex="-1"])', pane);
        if (first) setTimeout(function () { first.focus(); }, 50);
    }
    function closeModal() {
        if (!modal) return;
        if (typeof modal.close === 'function') modal.close(); else modal.removeAttribute('open');
        if (lastTrigger) lastTrigger.focus();
    }
    document.addEventListener('click', function (e) {
        var t = e.target.closest('[data-modal-open]');
        if (t) {
            e.preventDefault();
            lastTrigger = t;
            openModal(t.getAttribute('data-modal-open'));
        }
        if (e.target.closest('[data-modal-close]')) closeModal();
    });
    if (modal) {
        modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (search && !search.hidden) search.hidden = true;
            closeNav();
        }
    });

    function formatPhone(value) {
        var d = value.replace(/\D/g, '');
        if (!d) return '';
        if (d[0] === '8') d = '7' + d.slice(1);
        if (d[0] !== '7') d = '7' + d;
        d = d.slice(0, 11);
        var out = '+7';
        if (d.length > 1) out += ' (' + d.slice(1, 4);
        if (d.length >= 4) out += ')';
        if (d.length > 4) out += ' ' + d.slice(4, 7);
        if (d.length > 7) out += '-' + d.slice(7, 9);
        if (d.length > 9) out += '-' + d.slice(9, 11);
        return out;
    }
    document.addEventListener('input', function (e) {
        if (e.target.matches('[data-phone-mask]')) {
            var pos = e.target.value.length;
            e.target.value = formatPhone(e.target.value);
            if (pos >= e.target.value.length) e.target.setSelectionRange(e.target.value.length, e.target.value.length);
        }
    });

    function setError(form, name, msg) {
        var input = form.elements[name];
        if (!input) return;
        var field = input.closest('.field');
        if (!field) return;
        field.classList.toggle('has-error', !!msg);
        var err = $('.field__error', field);
        if (err) err.textContent = msg || '';
        input.setAttribute('aria-invalid', msg ? 'true' : 'false');
    }
    function validate(form) {
        var errors = {};
        var name = form.elements.name ? form.elements.name.value.trim() : '';
        var phone = form.elements.phone ? form.elements.phone.value.replace(/\D/g, '') : '';
        var email = form.elements.email ? form.elements.email.value.trim() : '';
        if (name.length < 2) errors.name = 'Укажите имя.';
        if (phone.length < 11) errors.phone = 'Укажите телефон полностью.';
        if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) errors.email = 'Проверьте адрес почты.';
        if (form.elements.comment && form.elements.comment.required && form.elements.comment.value.trim().length < 20) errors.comment = 'Напишите отзыв подробнее (от 20 символов).';
        if (form.elements.consent && !form.elements.consent.checked) errors.consent = 'Необходимо согласие на обработку персональных данных.';
        return errors;
    }
    $$('[data-depo-form]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var status = $('.depo-form__status', form);
            ['name', 'phone', 'email', 'comment', 'consent'].forEach(function (n) { setError(form, n, ''); });
            var errors = validate(form);
            var keys = Object.keys(errors);
            if (keys.length) {
                keys.forEach(function (k) { setError(form, k, errors[k]); });
                var firstBad = form.elements[keys[0]];
                if (firstBad) firstBad.focus();
                return;
            }
            form.elements.elapsed.value = Math.round((Date.now() - loadedAt) / 1000);
            form.elements.page_url.value = location.href;
            form.classList.add('is-sending');
            status.className = 'depo-form__status';
            status.textContent = 'Отправляем…';
            var data = new FormData(form);
            fetch(window.DEPO ? DEPO.ajax : form.action, { method: 'POST', body: data, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    form.classList.remove('is-sending');
                    if (res && res.ok) {
                        status.className = 'depo-form__status is-ok';
                        status.textContent = res.message;
                        form.classList.add('is-done');
                        document.dispatchEvent(new CustomEvent('depo:lead', { detail: form.elements.form_type.value }));
                    } else {
                        status.className = 'depo-form__status is-error';
                        status.textContent = (res && res.message) || 'Не удалось отправить форму.';
                        if (res && res.errors) Object.keys(res.errors).forEach(function (k) { setError(form, k, res.errors[k]); });
                    }
                })
                .catch(function () {
                    form.classList.remove('is-sending');
                    status.className = 'depo-form__status is-error';
                    status.textContent = 'Ошибка соединения. Позвоните нам, пожалуйста.';
                });
        });
    });
    if (modal) {
        modal.addEventListener('close', function () {
            $$('[data-depo-form].is-done', modal).forEach(function (f) {
                f.reset();
                f.classList.remove('is-done');
                var s = $('.depo-form__status', f);
                s.textContent = '';
                s.className = 'depo-form__status';
            });
        });
    }

    $$('[data-slider]').forEach(function (slider) {
        var track = $('[data-slider-track]', slider);
        if (!track) return;
        var check = function () {
            slider.classList.toggle('is-scrollable', window.innerWidth > 1024 && track.children.length > 4);
        };
        check();
        window.addEventListener('resize', check);
        var step = function (dir) {
            var card = track.children[0];
            var w = card ? card.getBoundingClientRect().width + 22 : track.clientWidth;
            track.scrollBy({ left: dir * w, behavior: 'smooth' });
        };
        var prev = $('[data-slider-prev]', slider);
        var next = $('[data-slider-next]', slider);
        if (prev) prev.addEventListener('click', function () { step(-1); });
        if (next) next.addEventListener('click', function () { step(1); });
    });

    $$('[data-carousel]').forEach(function (c) {
        var track = $('[data-carousel-track]', c);
        var slides = $$('[data-carousel-slide]', c);
        var i = 0;
        var go = function (n) {
            i = (n + slides.length) % slides.length;
            track.scrollTo({ left: slides[i].offsetLeft - track.offsetLeft, behavior: 'smooth' });
            slides.forEach(function (s, k) { s.setAttribute('aria-hidden', k === i ? 'false' : 'true'); });
        };
        if (slides.length < 2) {
            $$('.slider__nav', c).forEach(function (b) { b.hidden = true; });
            return;
        }
        go(0);
        $('[data-carousel-prev]', c).addEventListener('click', function () { go(i - 1); });
        $('[data-carousel-next]', c).addEventListener('click', function () { go(i + 1); });
        window.addEventListener('resize', function () { go(i); });
    });

    var filter = $('[data-catalog-filter]');
    if (filter) {
        $$('select', filter).forEach(function (s) {
            s.addEventListener('change', function () { filter.submit(); });
        });
    }
    var more = $('[data-load-more]');
    if (more) {
        more.addEventListener('click', function (e) {
            e.preventDefault();
            var list = $('[data-load-more-list]');
            more.textContent = 'Загружаем…';
            fetch(more.href, { credentials: 'same-origin' })
                .then(function (r) { return r.text(); })
                .then(function (html) {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var items = $$('[data-load-more-list] > *', doc);
                    items.forEach(function (it) { list.appendChild(document.importNode(it, true)); });
                    var nextLink = $('[data-load-more]', doc);
                    if (nextLink) {
                        more.href = nextLink.href;
                        more.textContent = 'Показать еще';
                    } else {
                        more.parentNode.remove();
                    }
                })
                .catch(function () { window.location.href = more.href; });
        });
    }

    $$('[data-collapse-toggle]').forEach(function (b) {
        b.addEventListener('click', function () {
            var box = b.parentElement;
            var open = !box.classList.contains('is-open');
            box.classList.toggle('is-open', open);
            b.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });

    var maps = $$('[data-map-src]');
    if (maps.length && 'IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (!en.isIntersecting) return;
                var box = en.target;
                var f = document.createElement('iframe');
                f.src = box.getAttribute('data-map-src');
                f.title = 'Карта проезда';
                f.loading = 'lazy';
                f.setAttribute('allowfullscreen', '');
                box.appendChild(f);
                box.classList.add('is-loaded');
                io.unobserve(box);
            });
        }, { rootMargin: '200px' });
        maps.forEach(function (m) { io.observe(m); });
    }

    var panel = $('#a11y-panel');
    var a11yBtn = $('[data-a11y-toggle]');
    var defaults = { on: false, fs: 1, c: 'wb', lh: 1, img: 1 };
    var state = Object.assign({}, defaults);
    try {
        var saved = JSON.parse(localStorage.getItem('depoA11y') || 'null');
        if (saved) state = Object.assign(state, saved);
    } catch (e) {}
    if (panel) {
        document.body.insertBefore(panel, document.body.firstChild);
    }
    function applyA11y() {
        root.className = root.className.replace(/\ba11y[\w-]*/g, '').trim();
        if (state.on) {
            root.classList.add('a11y', 'a11y-fs-' + state.fs, 'a11y-c-' + state.c, 'a11y-lh-' + state.lh);
            if (+state.img === 0) root.classList.add('a11y-noimg');
        }
        if (panel) {
            panel.hidden = !state.on;
            $$('[data-a11y]', panel).forEach(function (b) {
                var key = b.getAttribute('data-a11y');
                b.setAttribute('aria-pressed', String(state[key]) === b.getAttribute('data-value') ? 'true' : 'false');
            });
        }
        if (a11yBtn) a11yBtn.setAttribute('aria-expanded', state.on ? 'true' : 'false');
        try { localStorage.setItem('depoA11y', JSON.stringify(state)); } catch (e) {}
        setHeaderHeight();
    }
    if (a11yBtn) {
        a11yBtn.addEventListener('click', function () {
            state.on = !state.on;
            applyA11y();
            if (state.on && panel) {
                var b = $('button', panel);
                if (b) b.focus();
            }
        });
    }
    if (panel) {
        $$('[data-a11y]', panel).forEach(function (b) {
            b.addEventListener('click', function () {
                var key = b.getAttribute('data-a11y');
                var v = b.getAttribute('data-value');
                state[key] = /^\d+$/.test(v) ? +v : v;
                applyA11y();
            });
        });
        var reset = $('[data-a11y-reset]', panel);
        if (reset) reset.addEventListener('click', function () {
            state = Object.assign({}, defaults);
            applyA11y();
            if (a11yBtn) a11yBtn.focus();
        });
    }
    applyA11y();

    if (/[?&]form=sent/.test(location.search)) {
        var note = document.createElement('div');
        note.className = 'depo-form__status is-ok';
        note.setAttribute('role', 'status');
        note.style.cssText = 'position:fixed;left:16px;right:16px;bottom:16px;z-index:300;max-width:520px;margin:0 auto;box-shadow:0 10px 30px rgba(0,0,0,.15)';
        note.textContent = 'Спасибо! Заявка отправлена, специалист свяжется с вами.';
        document.body.appendChild(note);
        setTimeout(function () { note.remove(); }, 6000);
    }
})();
