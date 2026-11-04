/**
 * SMCstylus_Reviews – reviews widget: the carousel ([data-smcr-carousel]: scroll snap, ‹ › buttons, dots, ← → keys on
 * the track, optional autoplay that pauses under the mouse or focus and never runs for reduced motion) and the photo
 * viewer for the customer photos.
 */
define(['SMCstylus_Reviews/js/lightbox'], function (lightbox) {
    'use strict';

    var AUTOPLAY_MS = 5000;

    function carousel(car, autoplay) {
        var track = car.querySelector('.smcr-track'),
            slides = Array.prototype.slice.call(track.children),
            dots = Array.prototype.slice.call(car.querySelectorAll('[data-smcr-dot]')),
            reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches,
            paused = false;

        function step() {
            return slides.length > 1 ? slides[1].offsetLeft - slides[0].offsetLeft : track.clientWidth || 1;
        }

        function idx() {
            return Math.round(track.scrollLeft / step());
        }

        function last() {
            return Math.max(0, Math.round((track.scrollWidth - track.clientWidth) / step()));
        }

        function go(i) {
            var m = last();

            i = i > m ? 0 : (i < 0 ? m : i);
            track.scrollTo({left: i * step(), behavior: reduced ? 'auto' : 'smooth'});
        }

        function paint() {
            var i = Math.min(idx(), slides.length - 1);

            dots.forEach(function (d, k) {
                d.setAttribute('aria-current', k === i ? 'true' : 'false');
            });
        }

        car.addEventListener('click', function (e) {
            var b = e.target.closest && e.target.closest('[data-smcr-prev], [data-smcr-next], [data-smcr-dot]');

            if (!b) {
                return;
            }
            if (b.hasAttribute('data-smcr-dot')) {
                go(+b.getAttribute('data-smcr-dot'));
            } else {
                go(idx() + (b.hasAttribute('data-smcr-next') ? 1 : -1));
            }
        });
        track.addEventListener('scroll', paint, {passive: true});
        track.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                e.preventDefault();
                go(idx() + (e.key === 'ArrowRight' ? 1 : -1));
            }
        });
        if (autoplay && !reduced && slides.length > 1) {
            car.addEventListener('mouseenter', function () { paused = true; });
            car.addEventListener('mouseleave', function () { paused = false; });
            car.addEventListener('focusin', function () { paused = true; });
            car.addEventListener('focusout', function () { paused = false; });
            setInterval(function () {
                if (!paused && !document.hidden) {
                    go(idx() + 1);
                }
            }, AUTOPLAY_MS);
        }
    }

    return function (config, element) {
        Array.prototype.forEach.call(element.querySelectorAll('[data-smcr-carousel]'), function (car) {
            carousel(car, !!config.autoplay);
        });
        element.addEventListener('click', function (e) {
            var b = e.target.closest && e.target.closest('[data-smcr-photo]'),
                gallery;

            if (b) {
                gallery = b.closest('[data-smcr-gallery]');
                lightbox(gallery, Array.prototype.indexOf.call(gallery.querySelectorAll('[data-smcr-photo]'), b), config.photos);
            }
        });
    };
});
