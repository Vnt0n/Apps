/* Sticky "tip" bar.
   - It slides in once the visitor has scrolled a bit (never on arrival).
   - Closing it hides it for the rest of the visit (sessionStorage), so it doesn't
     come back on every page — but it's there again on the next visit. */
(function () {
    var KEY = 'vnton.tipbar.dismissed';
    var DONATE_URL = 'https://www.paypal.com/donate/?hosted_button_id=75S3323QV6G7Q';
    var HEART = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21.35l-1.45-1.32' +
        'C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3' +
        ' 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>';

    try {
        if (sessionStorage.getItem(KEY)) return;
    } catch (e) { /* storage unavailable — show the bar anyway */ }

    function init() {
        var bar = document.createElement('aside');
        bar.className = 'tip-bar';
        bar.setAttribute('aria-label', 'Support Vnt0n');
        bar.innerHTML =
            '<div class="tip-bar-inner">' +
                '<span class="tip-bar-heart">' + HEART + '</span>' +
                '<p class="tip-bar-text"><strong>Free, ad-free and private</strong> — made by one person. ' +
                '<span class="tip-bar-long">A small tip keeps them independent.</span></p>' +
                '<a class="btn btn-heart tip-bar-btn" href="' + DONATE_URL + '" target="_blank" rel="noopener">' +
                    HEART + 'Leave a tip</a>' +
                '<button type="button" class="tip-bar-close" aria-label="Dismiss">×</button>' +
            '</div>';

        document.body.appendChild(bar);
        document.body.classList.add('has-tip-bar');
        bar.inert = true;

        function onScroll() {
            if (window.scrollY > Math.min(600, window.innerHeight * 0.6)) {
                bar.classList.add('is-visible');
                bar.inert = false;
                window.removeEventListener('scroll', onScroll);
            }
        }
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();

        bar.querySelector('.tip-bar-close').addEventListener('click', function () {
            bar.classList.remove('is-visible');
            bar.inert = true;
            document.body.classList.remove('has-tip-bar');
            window.removeEventListener('scroll', onScroll);
            try { sessionStorage.setItem(KEY, '1'); } catch (e) {}
            setTimeout(function () { bar.remove(); }, 450);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
