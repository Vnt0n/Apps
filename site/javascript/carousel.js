/* Screenshot carousel — progressive enhancement.
   The markup alone is already a usable scroll-snapping strip: swipe, trackpad
   and shift-wheel all work with JS disabled. This adds arrows, dots and
   arrow-key control, and only reveals those controls once they can work. */
(function () {

    function setup(root) {
        var viewport = root.querySelector('.carousel-viewport');
        if (!viewport) return;

        var slides = [].slice.call(root.querySelectorAll('.carousel-slide'));
        if (slides.length < 2) return;

        var controls = root.querySelector('.carousel-controls');
        var prev = root.querySelector('[data-carousel-prev]');
        var next = root.querySelector('[data-carousel-next]');
        var dotsBox = root.querySelector('.carousel-dots');
        var dots = [];
        var index = 0;

        function maxScroll() {
            return viewport.scrollWidth - viewport.clientWidth;
        }

        /* Slide offsets are measured against the first slide so the container's
           own padding and border never skew the target position. */
        function offsetOf(i) {
            return slides[i].offsetLeft - slides[0].offsetLeft;
        }

        function nearestIndex() {
            var x = viewport.scrollLeft;
            var best = 0;
            var bestGap = Infinity;
            for (var i = 0; i < slides.length; i++) {
                var gap = Math.abs(offsetOf(i) - x);
                if (gap < bestGap) { bestGap = gap; best = i; }
            }
            return best;
        }

        function goTo(i) {
            var clamped = Math.max(0, Math.min(slides.length - 1, i));
            viewport.scrollTo({
                left: offsetOf(clamped),
                behavior: prefersReducedMotion() ? 'auto' : 'smooth'
            });
        }

        function prefersReducedMotion() {
            return window.matchMedia
                && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        }

        function render() {
            index = nearestIndex();
            var atStart = viewport.scrollLeft <= 1;
            var atEnd = viewport.scrollLeft >= maxScroll() - 1;
            if (prev) prev.disabled = atStart;
            if (next) next.disabled = atEnd;
            for (var i = 0; i < dots.length; i++) {
                dots[i].setAttribute('aria-current', i === index ? 'true' : 'false');
            }
        }

        for (var i = 0; i < slides.length; i++) {
            slides[i].setAttribute('aria-roledescription', 'slide');
            slides[i].setAttribute('aria-label', (i + 1) + ' of ' + slides.length);

            if (dotsBox) {
                var dot = document.createElement('button');
                dot.type = 'button';
                dot.className = 'carousel-dot';
                dot.setAttribute('aria-label', 'Screenshot ' + (i + 1));
                dot.addEventListener('click', (function (n) {
                    return function () { goTo(n); };
                })(i));
                dotsBox.appendChild(dot);
                dots.push(dot);
            }
        }

        if (prev) prev.addEventListener('click', function () { goTo(nearestIndex() - 1); });
        if (next) next.addEventListener('click', function () { goTo(nearestIndex() + 1); });

        viewport.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowRight') { e.preventDefault(); goTo(nearestIndex() + 1); }
            else if (e.key === 'ArrowLeft') { e.preventDefault(); goTo(nearestIndex() - 1); }
        });

        var ticking = false;
        viewport.addEventListener('scroll', function () {
            if (ticking) return;
            ticking = true;
            requestAnimationFrame(function () { ticking = false; render(); });
        }, { passive: true });

        window.addEventListener('resize', render);

        if (controls) controls.hidden = false;
        render();
    }

    function init() {
        var roots = document.querySelectorAll('[data-carousel]');
        for (var i = 0; i < roots.length; i++) setup(roots[i]);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
