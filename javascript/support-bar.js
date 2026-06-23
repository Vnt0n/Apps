/* Subtle, dismissible "tip" bar.
   Persistent but polite: slides in after a short delay, and once dismissed it
   stays hidden for a couple of weeks (remembered in localStorage). */
(function () {
    var KEY = 'vnton.tipbar.dismissed';
    var REMIND_AFTER_DAYS = 14;

    try {
        var ts = parseInt(localStorage.getItem(KEY) || '0', 10);
        if (ts && (Date.now() - ts) < REMIND_AFTER_DAYS * 86400000) return;
    } catch (e) { /* localStorage unavailable — show the bar anyway */ }

    function init() {
        var bar = document.createElement('aside');
        bar.className = 'tip-bar';
        bar.setAttribute('aria-label', 'Support Vnt0n');
        bar.innerHTML =
            '<div class="tip-bar-inner">' +
                '<p class="tip-bar-text">Every app here is <strong>free, ad-free and private</strong>, built by ' +
                'one person. A small tip keeps me independent — and funds what\'s next.</p>' +
                '<form class="donate-form" action="https://www.paypal.com/donate" method="post" target="_top">' +
                    '<input type="hidden" name="hosted_button_id" value="75S3323QV6G7Q">' +
                    '<button type="submit" class="btn tip-bar-btn">Leave a tip ❤️</button>' +
                '</form>' +
                '<button type="button" class="tip-bar-close" aria-label="Dismiss">×</button>' +
            '</div>';

        document.body.appendChild(bar);
        document.body.classList.add('has-tip-bar');

        requestAnimationFrame(function () {
            setTimeout(function () { bar.classList.add('is-visible'); }, 900);
        });

        bar.querySelector('.tip-bar-close').addEventListener('click', function () {
            bar.classList.remove('is-visible');
            document.body.classList.remove('has-tip-bar');
            try { localStorage.setItem(KEY, String(Date.now())); } catch (e) {}
            setTimeout(function () { bar.remove(); }, 450);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
