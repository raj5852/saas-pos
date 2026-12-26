<script data-navigate-once>
    window.shopInstallAppMessages = {
        title: @js(__('Install app')),
        ios: @js(__('To install on iPhone or iPad, tap Share in Safari, then choose Add to Home Screen.')),
        unavailable: @js(__('This browser cannot open the install prompt. Use the browser menu to install the app.')),
    };

    (() => {
        if (window.shopPwaInstallReady) {
            return;
        }

        window.shopPwaInstallReady = true;

        let deferredPrompt = null;

        const isStandalone = () => window.matchMedia('(display-mode: standalone)').matches
            || window.navigator.standalone === true;

        const isIos = () => /iphone|ipad|ipod/i.test(window.navigator.userAgent)
            || (window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1);

        const isSafari = () => {
            const ua = window.navigator.userAgent.toLowerCase();

            return ua.includes('safari') && ! ua.includes('chrome') && ! ua.includes('android') && ! ua.includes('crios');
        };

        const installItem = () => document.getElementById('shop-install-app');

        const syncInstallItem = () => {
            const item = installItem();

            if (! item) {
                return;
            }

            item.hidden = isStandalone();
        };

        const notify = (body) => {
            if (typeof window.FilamentNotification !== 'function') {
                window.alert(body);

                return;
            }

            new window.FilamentNotification()
                .title(window.shopInstallAppMessages.title)
                .body(body)
                .send();
        };

        window.shopInstallApp = async () => {
            if (isStandalone()) {
                syncInstallItem();

                return;
            }

            if (deferredPrompt && typeof deferredPrompt.prompt === 'function') {
                deferredPrompt.prompt();
                await deferredPrompt.userChoice;
                deferredPrompt = null;
                syncInstallItem();

                return;
            }

            if (isIos() && isSafari()) {
                notify(window.shopInstallAppMessages.ios);

                return;
            }

            notify(window.shopInstallAppMessages.unavailable);
        };

        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            deferredPrompt = event;
            syncInstallItem();
        });

        window.addEventListener('appinstalled', () => {
            deferredPrompt = null;

            const item = installItem();

            if (item) {
                item.hidden = true;
            }
        });

        window.addEventListener('load', syncInstallItem);
        document.addEventListener('livewire:navigated', syncInstallItem);
        syncInstallItem();
    })();
</script>
