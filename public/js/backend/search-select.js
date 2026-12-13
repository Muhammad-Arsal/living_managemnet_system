document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-search-select]').forEach(function (select) {
        if (!(select instanceof HTMLSelectElement) || select.dataset.searchReady === '1') {
            return;
        }

        select.dataset.searchReady = '1';

        var wrap = document.createElement('div');
        wrap.className = 'lms-combo';
        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);
        select.classList.add('lms-combo__native');

        var toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'form-select lms-combo__toggle';
        toggle.setAttribute('aria-haspopup', 'listbox');
        toggle.setAttribute('aria-expanded', 'false');
        if (select.classList.contains('is-invalid')) {
            toggle.classList.add('is-invalid');
        }
        wrap.appendChild(toggle);

        var panel = document.createElement('div');
        panel.className = 'lms-combo__panel';
        panel.hidden = true;
        wrap.appendChild(panel);

        var search = document.createElement('input');
        search.type = 'search';
        search.className = 'form-control';
        search.placeholder = select.getAttribute('data-search-placeholder') || 'Search';
        search.autocomplete = 'off';
        search.setAttribute('aria-label', search.placeholder);
        panel.appendChild(search);

        var list = document.createElement('ul');
        list.className = 'lms-combo__list';
        list.setAttribute('role', 'listbox');
        panel.appendChild(list);

        var empty = document.createElement('p');
        empty.className = 'lms-combo__empty';
        empty.textContent = 'No matches.';
        empty.hidden = true;
        panel.appendChild(empty);

        function detail(option) {
            return option.getAttribute('data-detail') || '';
        }

        function label() {
            var option = select.options[select.selectedIndex];
            if (!option) {
                return '';
            }

            var text = option.textContent.trim();
            var extra = detail(option);

            return extra ? text + ' — ' + extra : text;
        }

        function paint() {
            toggle.textContent = label();
        }

        function close() {
            panel.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
            wrap.classList.remove('is-open');
        }

        function render(query) {
            var needle = query.trim().toLowerCase();
            list.innerHTML = '';
            var shown = 0;

            Array.prototype.forEach.call(select.options, function (option) {
                var text = option.textContent.trim();
                var extra = detail(option);
                var haystack = (text + ' ' + extra).toLowerCase();
                if (needle !== '' && haystack.indexOf(needle) === -1) {
                    return;
                }

                shown += 1;
                var item = document.createElement('li');
                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'lms-combo__option';
                button.setAttribute('role', 'option');

                var name = document.createElement('span');
                name.className = 'lms-combo__option-name';
                name.textContent = text;
                button.appendChild(name);

                if (extra) {
                    var meta = document.createElement('span');
                    meta.className = 'lms-combo__option-meta';
                    meta.textContent = extra;
                    button.appendChild(meta);
                }
                if (option.value === select.value) {
                    button.classList.add('is-active');
                    button.setAttribute('aria-selected', 'true');
                }
                button.addEventListener('click', function () {
                    select.value = option.value;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    paint();
                    close();
                });
                item.appendChild(button);
                list.appendChild(item);
            });

            empty.hidden = shown !== 0;
        }

        function open() {
            document.querySelectorAll('.lms-combo.is-open').forEach(function (other) {
                if (other !== wrap) {
                    var otherPanel = other.querySelector('.lms-combo__panel');
                    var otherToggle = other.querySelector('.lms-combo__toggle');
                    if (otherPanel) {
                        otherPanel.hidden = true;
                    }
                    if (otherToggle) {
                        otherToggle.setAttribute('aria-expanded', 'false');
                    }
                    other.classList.remove('is-open');
                }
            });

            search.value = '';
            render('');
            panel.hidden = false;
            toggle.setAttribute('aria-expanded', 'true');
            wrap.classList.add('is-open');
            search.focus();
        }

        toggle.addEventListener('click', function () {
            if (panel.hidden) {
                open();
            } else {
                close();
            }
        });

        search.addEventListener('input', function () {
            render(search.value);
        });

        search.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                event.preventDefault();
                close();
                toggle.focus();
                return;
            }

            if (event.key !== 'ArrowDown' && event.key !== 'Enter') {
                return;
            }

            var current = list.querySelector('.lms-combo__option.is-active') || list.querySelector('.lms-combo__option');
            if (!current) {
                return;
            }

            if (event.key === 'Enter') {
                event.preventDefault();
                current.click();
                return;
            }

            event.preventDefault();
            var next = current.parentElement.nextElementSibling;
            var target = next ? next.querySelector('.lms-combo__option') : current;
            if (!target) {
                return;
            }
            list.querySelectorAll('.lms-combo__option').forEach(function (button) {
                button.classList.remove('is-active');
            });
            target.classList.add('is-active');
            target.scrollIntoView({ block: 'nearest' });
        });

        document.addEventListener('click', function (event) {
            if (!wrap.contains(event.target)) {
                close();
            }
        });

        paint();
    });
});
