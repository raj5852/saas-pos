document.addEventListener('DOMContentLoaded', () => {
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