/**
 * SMCstylus_Reviews – Reviews tab behaviour shared by the themes:
 * - "Write a review" shows and hides the form, "Cancel" hides it, "Add your review" under the product name opens it;
 * - the chosen (or hovered) number of stars is named next to the stars;
 * - the sort control and the pages reload the list by AJAX (Magento's listAjax, the sort stays in the URL), then the
 *   page scrolls smoothly to the top of the list;
 * - "Was this helpful?" votes, with the current counts loaded apart from the cached list;
 * - theme pieces, each driven by data attributes and doing nothing where they are absent:
 *   [data-smcr-more] "More reviews" (next page of the same list appended), [data-smcr-readmore] "Read more" on cut texts,
 *   [data-smcr-filter] filter buttons (hide at once, then reload the list filtered by the server),
 *   [data-smcr-steps] the form in steps, [data-smcr-panel] the form as a side panel / bottom sheet (Esc closes it),
 *   [data-smcr-upload] "Add photos" (count, size and type checked here, the chosen photos shown and removable),
 *   [data-smcr-photo] customer photos opening in the photo viewer (js/lightbox);
 * - ?rating=1..5 in the page address (links of the review request email) opens the form with that many stars chosen.
 */
define(['jquery', 'SMCstylus_Reviews/js/lightbox', 'mage/cookies'], function ($, lightbox) {
    'use strict';

    return function (config, element) {
        var root = $(element),
            box = root.find('.smcr-form'),
            btn = root.find('.smcr-write'),
            list = root.find('#product-review-container'),
            panel = box.is('[data-smcr-panel]'),
            preset;

        function open(scroll) {
            box.prop('hidden', false);
            btn.addClass('on').attr('aria-expanded', 'true');
            // a bottom sheet is fixed on the screen: nothing to scroll to
            if (scroll && box.css('position') !== 'fixed') {
                $('html, body').animate({scrollTop: box.offset().top - 90}, 300);
            }
            setTimeout(function () {
                var votes = box.find('.review-control-vote input');

                (votes.filter(':checked').length ? votes.filter(':checked') : votes).first().trigger('focus');
            }, 350);
        }

        function close() {
            box.prop('hidden', true);
            btn.removeClass('on').attr('aria-expanded', 'false');
            if (panel) {
                btn.get(0).focus();
            }
        }

        if (panel) {
            $(document).on('keydown', function (e) {
                if (e.key === 'Escape' && !box.prop('hidden')) {
                    // this Esc is ours: other document handlers (popups) must not move the focus again
                    e.stopImmediatePropagation();
                    close();
                }
            });
        }

        btn.on('click', function () {
            if (box.prop('hidden')) {
                open(true);
            } else {
                close();
            }
        });
        box.on('click', '.smcr-cancel', function (e) {
            e.preventDefault();
            close();
        });
        // capture phase: runs before process-reviews measures where to scroll
        document.addEventListener('click', function (e) {
            if (e.target.closest && e.target.closest('.product-info-main .reviews-actions a.add')) {
                open(false);
            }
        }, true);
        if (location.hash === '#review-form') {
            open(false);
        }

        box.on('change mouseover mouseout', '.review-control-vote input, .review-control-vote label', function (e) {
            var vote = $(this).closest('.review-control-vote'),
                hint = vote.parent().find('.smcr-hint'),
                words = hint.data('words') || [],
                n = 0,
                m;

            if (e.type === 'mouseover' && $(this).is('label')) {
                m = /rating-(\d)/.exec(this.className);
                n = m ? +m[1] : 0;
            } else {
                n = vote.find('input').index(vote.find('input:checked')) + 1;
            }
            hint.text(n > 0 && words[n - 1] ? words[n - 1] : '');
        });

        // ?rating=N (the stars of the review request email; after the star words handler): N stars chosen on every rating of the form
        preset = /[?&]rating=([1-5])(?:&|$)/.exec(location.search);
        if (preset) {
            box.find('.review-control-vote').each(function () {
                $(this).find('input[type=radio]').eq(+preset[1] - 1).prop('checked', true).trigger('change');
            });
            open(false);
        }

        // ---- form in steps (theme 4): one step at a time, "Next" checks the fields of the step ----------------
        box.find('[data-smcr-steps]').each(function () {
            var wrap = $(this),
                steps = wrap.find('[data-smcr-step]'),
                labels = wrap.data('labels') || [],
                cur = 0;

            function go(i, focus) {
                cur = i;
                steps.each(function (k) {
                    $(this).toggleClass('done', k < i).toggleClass('cur', k === i);
                });
                wrap.find('[data-smcr-progress]').text(labels[i] || '');
                if (focus) {
                    steps.eq(i).find('input:not([type=hidden]), textarea').first().trigger('focus');
                }
            }

            wrap.addClass('smcr-stepping');
            go(0, false);
            wrap.on('click', '[data-smcr-next]', function () {
                var ok = true;

                steps.eq(cur).find('input:not([type=hidden]), textarea').each(function () {
                    ok = $(this).valid() && ok;
                });
                if (ok) {
                    go(Math.min(cur + 1, steps.length - 1), true);
                }
            });
            wrap.on('click', '[data-smcr-back]', function () {
                go(Math.max(cur - 1, 0), true);
            });
            // Submit checks every field: show all the steps so an error is never hidden
            wrap.on('click', '.action.submit', function () {
                wrap.removeClass('smcr-stepping');
            });
        });

        // ---- "Add photos": keep only photos within the rules, show them, let them be removed; a second choice adds to the first
        // delegated: works whatever re-renders the form
        function uploader(input) {
            var st = $(input).data('smcrUp'),
                rules,
                field,
                previews,
                settable;

            if (st) {
                return st;
            }
            rules = $(input).data('smcr-upload') || {};
            field = $(input).closest('.smcr-addph-field');
            previews = field.find('[data-smcr-previews]');
            settable = typeof window.DataTransfer === 'function';
            st = {chosen: [], msg: field.find('.smcr-upmsg')};

            st.sync = function () {
                var dt;

                if (settable) {
                    dt = new window.DataTransfer();
                    st.chosen.forEach(function (f) {
                        dt.items.add(f);
                    });
                    input.files = dt.files;
                }
                previews.empty();
                st.chosen.forEach(function (f, i) {
                    var li = $('<li>'),
                        img = $('<img>').attr({alt: String(rules.preview).replace('%1', i + 1), width: 56, height: 56}).appendTo(li),
                        reader = new FileReader();

                    // a data: URL, since the store's CSP allows data: images but not blob:
                    reader.onload = function () {
                        img.attr('src', reader.result);
                    };
                    reader.readAsDataURL(f);
                    $('<button type="button" class="smcr-unph">\u00D7</button>').attr('aria-label', String(rules.remove).replace('%1', i + 1))
                        .attr('data-i', i).appendTo(li);
                    previews.append(li);
                });
            };

            st.change = function () {
                var incoming = (settable ? st.chosen : []).concat(Array.prototype.slice.call(input.files)),
                    big = [],
                    bad = [],
                    over = false,
                    notes = [];

                st.chosen = [];
                incoming.forEach(function (f) {
                    var same = st.chosen.some(function (c) {
                        return c.name === f.name && c.size === f.size && c.lastModified === f.lastModified;
                    });

                    if (same) {
                        return; // the same photo chosen again
                    }
                    if ((rules.mime || []).indexOf(f.type) < 0) {
                        bad.push(f.name);
                    } else if (f.size > rules.bytes) {
                        big.push(f.name);
                    } else if (st.chosen.length >= rules.max) {
                        over = true;
                    } else {
                        st.chosen.push(f);
                    }
                });
                if (over) {
                    notes.push(rules.count);
                }
                if (big.length) {
                    notes.push(rules.size + ' ' + big.join(', '));
                }
                if (bad.length) {
                    notes.push(rules.type + ' ' + bad.join(', '));
                }
                if (!settable && notes.length) {
                    // the browser cannot drop single files: start again
                    st.chosen = [];
                    input.value = '';
                }
                st.msg.text(notes.join(' '));
                st.sync();
            };
            $(input).data('smcrUp', st);

            return st;
        }

        box.on('change', '[data-smcr-upload]', function () {
            uploader(this).change();
        });
        box.on('click', '.smcr-unph', function () {
            var input = $(this).closest('.smcr-addph-field').find('[data-smcr-upload]')[0],
                st = uploader(input);

            st.chosen.splice(+$(this).attr('data-i'), 1);
            st.msg.text('');
            st.sync();
            input.focus();
        });

        // ---- customer photos: the viewer ------------------------------------------------------------------
        list.on('click', '[data-smcr-photo]', function () {
            var gallery = $(this).closest('[data-smcr-gallery]');

            lightbox(gallery[0], gallery.find('[data-smcr-photo]').index(this), config.photos);
        });

        // ---- votes ----------------------------------------------------------------------------------------
        function paint(id, state) {
            var help = list.find('[data-smcr-vote="' + id + '"]');

            help.find('button[data-value="1"] b').text(state.yes);
            help.find('button[data-value="-1"] b').text(state.no);
            help.find('button').each(function () {
                $(this).attr('aria-pressed', +$(this).data('value') === state.mine ? 'true' : 'false')
                    .prop('disabled', state.mine !== 0);
            });
        }

        function refreshVotes() {
            var ids = list.find('[data-smcr-vote]').map(function () {
                return $(this).data('smcr-vote');
            }).get();

            if (!config.votes || !ids.length) {
                return;
            }
            $.ajax({url: config.stateUrl, data: {ids: ids.join(',')}, dataType: 'json', cache: false})
                .done(function (states) {
                    $.each(states, paint);
                });
        }

        list.on('click', '[data-smcr-vote] button', function () {
            var button = $(this),
                id = button.closest('[data-smcr-vote]').data('smcr-vote');

            button.closest('[data-smcr-vote]').find('button').prop('disabled', true);
            $.ajax({
                url: config.voteUrl,
                type: 'POST',
                dataType: 'json',
                data: {review_id: id, value: button.data('value'), form_key: $.mage.cookies.get('form_key')}
            }).done(function (state) {
                paint(id, state);
            }).fail(refreshVotes);
        });

        // ---- list: sort and pages ---------------------------------------------------------------------------
        function load(url, scroll, done) {
            $.ajax({url: url, cache: true, dataType: 'html'}).done(function (html) {
                list.html(html).trigger('contentUpdated');
                if (scroll) {
                    $('html, body').animate({scrollTop: list.offset().top - 100}, 400);
                }
                if (done) {
                    done();
                }
            });
        }

        // "More reviews": the next page of the same list (sort, filter, page size) appended to the items
        list.on('click', '[data-smcr-more]', function () {
            var button = $(this);

            if (button.attr('aria-busy')) {
                return;
            }
            button.attr('aria-busy', 'true');
            $.ajax({url: button.data('smcr-more'), cache: true, dataType: 'html'}).done(function (html) {
                var next = $('<div>').html(html),
                    items = next.find('[data-smcr-items]').children(),
                    more = next.find('[data-smcr-more]');

                list.find('[data-smcr-items]').append(items);
                if (more.length) {
                    button.replaceWith(more);
                } else {
                    button.remove();
                }
                items.first().attr('tabindex', '-1').trigger('focus');
                list.trigger('contentUpdated');
            }).fail(function () {
                button.removeAttr('aria-busy');
            });
        });

        // filters: hide the other reviews of this page at once, then let the server filter every page
        list.on('click', '[data-smcr-filter]', function () {
            var chip = $(this),
                f = String(chip.data('smcr-filter'));

            chip.siblings('[data-smcr-filter]').attr('aria-pressed', 'false');
            chip.attr('aria-pressed', 'true');
            list.find('[data-smcr-items] > [data-smcr-stars]').each(function () {
                var item = $(this);

                item.prop('hidden', !(f === 'all' || (f === 'vf' ? +item.data('smcr-verified') === 1
                    : f === 'ph' ? +item.data('smcr-photos') === 1 : 's' + item.data('smcr-stars') === f)));
            });
            load(chip.data('url'), false, function () {
                list.find('[data-smcr-filter="' + f + '"]').trigger('focus');
            });
        });

        // "Read more" only where the text is really cut
        function readMore() {
            list.find('[data-smcr-readmore]').each(function () {
                var text = $(this).prevAll('.smcr-text').first(),
                    cut;

                if (text.hasClass('smcr-clamp')) {
                    // measured without the clamp: browsers with the standard line-clamp report no overflow
                    cut = text[0].clientHeight;
                    text.removeClass('smcr-clamp');
                    $(this).prop('hidden', text[0].clientHeight <= cut + 1);
                    text.addClass('smcr-clamp');
                }
            });
        }

        list.on('click', '[data-smcr-readmore]', function () {
            var button = $(this),
                text = button.prevAll('.smcr-text').first(),
                opened = text.hasClass('smcr-clamp');

            if (!button.data('more')) {
                button.data('more', button.text());
            }
            text.toggleClass('smcr-clamp', !opened);
            button.text(opened ? button.data('less') : button.data('more')).attr('aria-expanded', opened ? 'true' : 'false');
        });

        // capture phase on the list: the pages are handled here only, before process-reviews' own link handlers
        list[0].addEventListener('click', function (e) {
            var link = e.target.closest && e.target.closest('.pages a');

            if (link && list[0].contains(link)) {
                e.preventDefault();
                e.stopPropagation();
                load(link.href, true);
            }
        }, true);

        list.on('change', '.smcr-sort select', function () {
            load(this.value, false);
        });
        // process-reviews and load() both announce a new list with contentUpdated
        list.on('contentUpdated', function () {
            refreshVotes();
            readMore();
        });
        refreshVotes();
        readMore();
        // the cut depends on the width and the web fonts
        $(window).on('resize', readMore);
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(readMore);
        }
    };
});
