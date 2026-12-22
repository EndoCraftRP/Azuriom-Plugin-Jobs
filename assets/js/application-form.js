document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('ecjForm');

    if (!form) {
        return;
    }

    const summary = document.getElementById('ecjErrors');
    const submit = form.querySelector('[type="submit"]');

    const setError = (field, message) => {
        const error = field.querySelector('.ecj-error');
        error.textContent = message;
        error.hidden = message === '';
        field.classList.toggle('ecj-field--error', message !== '');
    };

    const focusField = (field) => {
        const target = field.querySelector('input:not([type="hidden"]), select, textarea');
        field.scrollIntoView({ block: 'center' });
        target?.focus({ preventScroll: true });
    };

    const showSummary = () => {
        summary.hidden = false;
        summary.scrollIntoView({ block: 'center' });
        summary.focus({ preventScroll: true });
    };

    form.querySelectorAll('[data-counter]').forEach((counter) => {
        const input = counter.parentElement.querySelector('.ecj-input');
        const isLong = input.tagName === 'TEXTAREA';
        const refresh = () => {
            counter.textContent = `${input.value.length} / ${input.maxLength}`;
            counter.hidden = !isLong && input.value.length < input.maxLength * 0.8;
        };
        input.addEventListener('input', refresh);
        refresh();
    });

    form.querySelectorAll('[data-other]').forEach((other) => {
        const field = other.closest('[data-field]');
        const refresh = () => {
            other.hidden = field.querySelector('select')?.value !== 'other'
                && !field.querySelector('[value="other"]:checked');
        };
        field.addEventListener('change', refresh);
        refresh();
    });

    form.querySelectorAll('[data-files]').forEach((box) => {
        const field = box.closest('[data-field]');
        const fileInput = box.querySelector('input[type="file"]');
        const list = box.querySelector('[data-items]');
        const toggle = box.querySelector('[data-link-toggle]');
        const linkBox = box.querySelector('[data-link-box]');
        const linkInput = box.querySelector('[data-link-input]');
        const extensions = box.dataset.extensions.split(',');
        const maxFiles = Number(box.dataset.maxFiles);
        const maxBytes = Number(box.dataset.maxSize) * 1024 * 1024;
        const urls = JSON.parse(box.dataset.urls);
        let files = [];

        const addItem = (icon, name, remove) => {
            const item = document.createElement('li');
            const symbol = document.createElement('i');
            const text = document.createElement('span');
            const button = document.createElement('button');
            const cross = document.createElement('i');
            symbol.className = `bi bi-${icon}`;
            symbol.setAttribute('aria-hidden', 'true');
            cross.className = 'bi bi-x-lg';
            cross.setAttribute('aria-hidden', 'true');
            text.textContent = name;
            text.title = name;
            button.type = 'button';
            button.setAttribute('aria-label', box.dataset.msgRemove.replace(':name', () => name));
            button.append(cross);
            button.addEventListener('click', () => {
                remove();
                setError(field, '');
                render();
                fileInput.focus();
            });
            item.append(symbol, text, button);
            list.append(item);
            return item;
        };

        const render = () => {
            const transfer = new DataTransfer();
            files.forEach((file) => transfer.items.add(file));
            fileInput.files = transfer.files;
            list.replaceChildren();
            files.forEach((file, index) => addItem('file-earmark-image', file.name, () => files.splice(index, 1)));
            urls.forEach((url, index) => {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = box.dataset.urlName;
                hidden.value = url;
                addItem('link-45deg', url, () => urls.splice(index, 1)).append(hidden);
            });
            list.hidden = list.children.length === 0;
        };

        fileInput.addEventListener('change', () => {
            let message = '';
            for (const file of fileInput.files) {
                const size = files.reduce((total, current) => total + current.size, file.size);
                if (!extensions.includes(file.name.split('.').pop().toLowerCase())) {
                    message = box.dataset.msgExtension;
                } else if (files.length + urls.length >= maxFiles) {
                    message = box.dataset.msgLimit;
                } else if (size > maxBytes) {
                    message = box.dataset.msgSize;
                } else {
                    files.push(file);
                }
            }
            setError(field, message);
            render();
        });

        const addLink = () => {
            const value = linkInput.value.trim();
            const url = /^[a-z][a-z\d+.-]*:/i.test(value) ? value : `https://${value}`;
            let host = '';
            try {
                const parsed = new URL(url);
                host = ['http:', 'https:'].includes(parsed.protocol) ? parsed.hostname : '';
            } catch {
                host = '';
            }
            if (!host.includes('.')) {
                setError(field, box.dataset.msgUrl);
                return;
            }
            if (files.length + urls.length >= maxFiles) {
                setError(field, box.dataset.msgLimit);
                return;
            }
            urls.push(url);
            linkInput.value = '';
            setError(field, '');
            render();
        };

        toggle?.addEventListener('click', () => {
            linkBox.hidden = !linkBox.hidden;
            toggle.setAttribute('aria-expanded', String(!linkBox.hidden));
            if (!linkBox.hidden) {
                linkInput.focus();
            }
        });
        box.querySelector('[data-link-add]')?.addEventListener('click', addLink);
        linkInput?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                addLink();
            }
        });

        render();
    });

    const isEmpty = (field) => {
        switch (field.dataset.field) {
            case 'checkbox':
            case 'radio':
                return !field.querySelector(':checked');
            case 'attachment':
                return field.querySelector('[data-items]').children.length === 0;
            default:
                return [...field.querySelectorAll('.ecj-input:not([data-other])')].some((input) => input.value.trim() === '' && !input.validity.badInput);
        }
    };

    summary.addEventListener('click', (event) => {
        const link = event.target.closest('a');
        if (link) {
            event.preventDefault();
            focusField(document.querySelector(link.hash));
        }
    });

    form.noValidate = true;
    form.addEventListener('submit', (event) => {
        const missing = [...form.querySelectorAll('[data-required]')].filter(isEmpty);

        form.querySelectorAll('[data-field]').forEach((field) => setError(field, ''));

        if (missing.length === 0) {
            submit.disabled = true;
            return;
        }

        event.preventDefault();
        summary.querySelector('.ecj-hint')?.remove();
        summary.querySelector('ul').replaceChildren(...missing.map((field) => {
            setError(field, form.dataset.msgRequired);
            const item = document.createElement('li');
            const link = document.createElement('a');
            link.href = `#${field.id}`;
            link.textContent = field.querySelector('[data-label]').textContent;
            item.append(link);
            return item;
        }));
        showSummary();
    });

    window.addEventListener('pageshow', () => {
        submit.disabled = false;
    });

    if (!summary.hidden) {
        showSummary();
    }
});
