/**
 * SMCstylus_Reviews – photo viewer for the customer photos (Reviews tab and widget): a native <dialog> (focus kept
 * inside, Esc closes, focus returns to the thumbnail), ← → between the photos of the same review, a click outside
 * the photo closes it. Loads its own CSS the first time.
 * Usage: lightbox(galleryElement, startIndex, {close, prev, next, of}); the gallery holds [data-smcr-photo] buttons
 * (full-size URL) with an <img alt> inside.
 */
define(['require'], function (require) {
    'use strict';

    var dialog, img, cap, prev, next, items = [], cur = 0, labels = {};

    function show(i) {
        cur = (i + items.length) % items.length;
        img.src = items[cur].url;
        img.alt = items[cur].alt;
        cap.textContent = items.length > 1 ? String(labels.of || '%1 / %2').replace('%1', cur + 1).replace('%2', items.length) : '';
        prev.hidden = next.hidden = items.length < 2;
    }

    function build() {
        var css = document.createElement('link');

        css.rel = 'stylesheet';
        css.href = require.toUrl('SMCstylus_Reviews/css/lightbox.css');
        document.head.appendChild(css);
        dialog = document.createElement('dialog');
        dialog.className = 'smcr-viewer';
        dialog.innerHTML = '<figure class="smcr-viewer-fig"><img alt=""/><figcaption class="smcr-viewer-cap" aria-live="polite"></figcaption></figure>'
            + '<button type="button" class="smcr-viewer-prev">‹</button><button type="button" class="smcr-viewer-next">›</button>'
            + '<button type="button" class="smcr-viewer-x">×</button>';
        img = dialog.querySelector('img');
        cap = dialog.querySelector('.smcr-viewer-cap');
        prev = dialog.querySelector('.smcr-viewer-prev');
        next = dialog.querySelector('.smcr-viewer-next');
        prev.addEventListener('click', function () { show(cur - 1); });
        next.addEventListener('click', function () { show(cur + 1); });
        dialog.querySelector('.smcr-viewer-x').addEventListener('click', function () { dialog.close(); });
        // a click on the backdrop (the dialog itself, outside the photo and the buttons) closes it
        dialog.addEventListener('click', function (e) {
            if (e.target === dialog) {
                dialog.close();
            }
        });
        dialog.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
                e.preventDefault();
                show(cur + (e.key === 'ArrowRight' ? 1 : -1));
            } else if (e.key === 'Escape') {
                // ours: other document handlers (popups) must not move the focus again
                e.stopPropagation();
            }
        });
        document.body.appendChild(dialog);
    }

    return function (gallery, start, texts) {
        var opener = document.activeElement;

        labels = texts || {};
        if (!dialog) {
            build();
        }
        items = Array.prototype.map.call(gallery.querySelectorAll('[data-smcr-photo]'), function (b) {
            var thumb = b.querySelector('img');

            return {url: b.getAttribute('data-smcr-photo'), alt: thumb ? thumb.alt : ''};
        });
        if (!items.length || typeof dialog.showModal !== 'function') {
            // no <dialog> support: the photo in a new tab
            window.open(items[start] ? items[start].url : '', '_blank', 'noopener');
            return;
        }
        prev.setAttribute('aria-label', labels.prev || 'Previous');
        next.setAttribute('aria-label', labels.next || 'Next');
        dialog.querySelector('.smcr-viewer-x').setAttribute('aria-label', labels.close || 'Close');
        dialog.onclose = function () {
            if (opener && opener.focus) {
                opener.focus();
            }
        };
        show(start);
        dialog.showModal();
    };
});
