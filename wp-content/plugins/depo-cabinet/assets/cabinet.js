(function () {
    'use strict';
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-confirm'))) e.preventDefault();
        });
    });
    document.querySelectorAll('input[type=file][data-max]').forEach(function (input) {
        input.addEventListener('change', function () {
            var max = parseInt(input.getAttribute('data-max'), 10);
            var field = input.closest('.field');
            var err = field && field.querySelector('.field__error');
            var bad = input.files[0] && input.files[0].size > max;
            if (field) field.classList.toggle('has-error', !!bad);
            if (err) err.textContent = bad ? 'Файл слишком большой: не больше ' + Math.round(max / 1048576) + ' МБ.' : '';
            if (bad) input.value = '';
        });
    });
    document.querySelectorAll('.cab-form').forEach(function (form) {
        var p1 = form.querySelector('input[name=password]');
        var p2 = form.querySelector('input[name=password2]');
        if (!p1 || !p2) return;
        form.addEventListener('submit', function (e) {
            var field = p2.closest('.field');
            var err = field.querySelector('.field__error');
            if (p1.value !== p2.value) {
                e.preventDefault();
                field.classList.add('has-error');
                err.textContent = 'Пароли не совпадают.';
                p2.focus();
            }
        });
    });
    document.querySelectorAll('.cab-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (e.defaultPrevented) return;
            var btn = form.querySelector('button[type=submit]');
            if (btn) setTimeout(function () { btn.disabled = true; }, 0);
        });
    });
})();
