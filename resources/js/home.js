document.addEventListener('DOMContentLoaded', () => {
    const supportRoot = document.querySelector('[data-whatsapp-support]');

    if (supportRoot) {
        const number = supportRoot.dataset.whatsappNumber ?? '';
        const panel = supportRoot.querySelector('[data-whatsapp-panel]');
        const toggle = supportRoot.querySelector('[data-whatsapp-toggle]');
        const close = supportRoot.querySelector('[data-whatsapp-close]');
        const messageField = supportRoot.querySelector('[data-whatsapp-message]');
        const sendLink = supportRoot.querySelector('[data-whatsapp-send]');
        const topics = supportRoot.querySelectorAll('[data-whatsapp-topic]');

        const buildUrl = (text) => {
            const message = text.trim() || (supportRoot.dataset.defaultMessage ?? '');

            return `https://wa.me/${number}?text=${encodeURIComponent(message)}`;
        };

        const syncSendLink = () => {
            if (sendLink && messageField) {
                sendLink.href = buildUrl(messageField.value);
            }
        };

        const setOpen = (open) => {
            if (! panel || ! toggle) {
                return;
            }

            panel.classList.toggle('hidden', ! open);
            panel.setAttribute('aria-hidden', open ? 'false' : 'true');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        };

        toggle?.addEventListener('click', () => {
            const isOpen = panel?.classList.contains('hidden') === false;
            setOpen(! isOpen);

            if (! isOpen) {
                syncSendLink();
            }
        });

        close?.addEventListener('click', () => {
            setOpen(false);
        });

        document.addEventListener('click', (event) => {
            if (! panel || panel.classList.contains('hidden')) {
                return;
            }

            if (event.target instanceof Node && ! supportRoot.contains(event.target)) {
                setOpen(false);
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        });

        messageField?.addEventListener('input', syncSendLink);

        topics.forEach((button) => {
            button.addEventListener('click', () => {
                if (!(messageField instanceof HTMLTextAreaElement)) {
                    return;
                }

                messageField.value = button.dataset.whatsappTopic ?? '';
                syncSendLink();
                messageField.focus();
            });
        });

        syncSendLink();
    }

    const root = document.querySelector('[data-pricing-root]');

    if (! root) {
        return;
    }

    const loginUrl = root.dataset.loginUrl ?? '/user/login';
    const summaryTemplate = root.dataset.summaryTemplate ?? 'You pay :price for :duration';
    const subscribeButton = root.querySelector('[data-subscribe-button]');
    const summary = root.querySelector('[data-pricing-summary]');
    const options = root.querySelectorAll('[data-duration-option]');

    const formatMoney = (amount) => {
        const value = Number(amount);

        return `৳${value.toLocaleString('en-US', { maximumFractionDigits: 2 })}`;
    };

    const updateSelection = (option) => {
        const price = option.dataset.price ?? '0';
        const durationId = option.dataset.durationId ?? '';
        const label = option.dataset.label ?? '';

        if (summary) {
            summary.textContent = summaryTemplate
                .replace(':price', formatMoney(price))
                .replace(':duration', label);
        }

        if (subscribeButton) {
            subscribeButton.dataset.plan = durationId;
            const url = new URL(loginUrl, window.location.origin);
            url.searchParams.set('plan', durationId);
            subscribeButton.href = url.toString();
        }
    };

    options.forEach((option) => {
        const input = option.querySelector('input[type="radio"]');

        option.addEventListener('click', () => {
            if (input) {
                input.checked = true;
            }

            updateSelection(option);
        });

        input?.addEventListener('change', () => {
            if (input.checked) {
                updateSelection(option);
            }
        });
    });

    const checked = root.querySelector('input[type="radio"]:checked')?.closest('[data-duration-option]');

    if (checked) {
        updateSelection(checked);
    }
});