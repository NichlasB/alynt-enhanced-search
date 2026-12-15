(function($, window) {
    'use strict';

    function renderResultCards(data, $results, config, utils) {
        const $grid = $('<div class="alynt-es-results-grid"></div>');

        data.posts.forEach(function(post) {
            $grid.append(window.alyntESRender.createResultCard(post, config, utils));
        });

        $results.append($grid);

        if (data.search_term && data.search_term.length > 0) {
            window.alyntESRender.highlightSearchTerms($grid, data.search_term, utils);
        }
    }

    function takeFocusOrigin() {
        const state = window.alyntESState;
        const moveFocus = state.focusOrigin && document.activeElement === state.focusOrigin;
        state.focusOrigin = null;
        return moveFocus;
    }

    window.alyntESRender = {
        announce: function(message) {
            $('.alynt-es-search-status').text(message || '');
        },
        renderResults: function(data) {
            const state = window.alyntESState;
            const config = window.alyntESConfig || {};
            const utils = window.alyntESUtils;
            const $results = $('.alynt-es-results');
            const $pagination = $('.alynt-es-pagination');
            const moveFocus = takeFocusOrigin();
            let message = data.result_count_text;

            $results.empty();
            $pagination.empty();

            if (data.unavailable) {
                message = config.i18n.unavailable;
                $results.append($('<div class="alynt-es-no-results">').append($('<p>').text(message)));
            } else if (data.page_unavailable) {
                message = config.i18n.pageUnavailable;
                $results.append($('<div class="alynt-es-no-results">').append($('<p>').text(message)));
            } else if (data.posts.length > 0) {
                renderResultCards(data, $results, config, utils);
            } else if (state.currentQuery.length > 0) {
                message = config.i18n.noResults.replace(/%%|%(?:1\$)?s/g, function(placeholder) {
                    return placeholder === '%%' ? '%' : state.currentQuery;
                });
                $results.append($('<div class="alynt-es-no-results">').append($('<p>').text(message)));
            } else {
                message = config.i18n.noQuery;
                $results.append($('<div class="alynt-es-no-query">').append($('<p>').text(message)));
            }

            if (data.pagination && data.pagination.length > 0) {
                window.alyntESRender.renderPagination(data.pagination);
            }

            window.alyntESRender.announce(message);
            if (moveFocus) {
                const $target = $('.alynt-es-result-card, .alynt-es-pagination-item[data-page]').first();
                ($target.length ? $target : $results).trigger('focus');
            }
        },

        createResultCard: function(post, config, utils) {
            let cardHtml = '<a href="' + utils.escapeHtml(post.url) + '" class="alynt-es-result-card" aria-label="' + utils.escapeHtml(post.title) + '">';

            if (post.featured_image) {
                const imageClass = post.type === 'products' ? 'product-image' : '';
                cardHtml += '<img src="' + utils.escapeHtml(post.featured_image) + '" alt="" class="alynt-es-card-image ' + imageClass + '" loading="lazy">';
            }

            cardHtml += '<div class="alynt-es-card-content">';

            if (post.categories && post.categories.length > 0) {
                cardHtml += '<div class="alynt-es-card-categories">';
                post.categories.forEach(function(category) {
                    cardHtml += '<span class="alynt-es-card-category">' + utils.escapeHtml(category.name) + '</span>';
                });
                cardHtml += '</div>';
            }

            cardHtml += '<h2 class="alynt-es-card-title">' + utils.escapeHtml(post.title) + '</h2>';

            if (post.excerpt && config.showExcerpt) {
                cardHtml += '<div class="alynt-es-card-excerpt-container"><p class="alynt-es-card-excerpt">' + utils.escapeHtml(post.excerpt) + '</p></div>';
            }

            cardHtml += '</div></a>';

            return $(cardHtml);
        },

        renderPagination: function(paginationData) {
            const $pagination = $('.alynt-es-pagination');

            paginationData.forEach(function(item) {
                let $item;

                if (item.type === 'ellipsis') {
                    $item = $('<span class="alynt-es-pagination-item ellipsis" aria-hidden="true">').text(item.text);
                } else {
                    $item = $('<button type="button" class="alynt-es-pagination-item">').attr('data-page', item.page).text(item.text);

                    if (item.current) {
                        $item.addClass('current').attr('aria-current', 'page');
                    }

                    if (item.aria_label) {
                        $item.attr('aria-label', item.aria_label);
                    }
                }

                $pagination.append($item);
            });
        },

        showError: function(message, showRetry) {
            const utils = window.alyntESUtils;
            const config = window.alyntESConfig || {};
            const moveFocus = takeFocusOrigin();
            let errorHtml = '<div class="alynt-es-error"><p>' + utils.escapeHtml(message) + '</p>';

            if (showRetry) {
                errorHtml += '<p><button type="button" class="alynt-es-retry button">' + utils.escapeHtml(config.i18n.retrySearch) + '</button></p>';
            }

            errorHtml += '</div>';
            $('.alynt-es-pagination').empty();
            const $results = $('.alynt-es-results').html(errorHtml);
            window.alyntESRender.announce(message);
            if (moveFocus) {
                (showRetry ? $results.find('.alynt-es-retry') : $results).trigger('focus');
            }
        },

        highlightSearchTerms: function($container, searchTerm, utils) {
            if (!searchTerm || searchTerm.length < 2) {
                return;
            }

            var pattern = new RegExp('(' + utils.escapeRegex(searchTerm) + ')', 'gi');

            $container.find('.alynt-es-card-title, .alynt-es-card-excerpt').each(function() {
                var walker = document.createTreeWalker(this, NodeFilter.SHOW_TEXT, null, false);
                var textNodes = [];

                while (walker.nextNode()) {
                    textNodes.push(walker.currentNode);
                }

                textNodes.forEach(function(node) {
                    var parts = node.textContent.split(pattern);

                    if (parts.length <= 1) {
                        return;
                    }

                    var frag = document.createDocumentFragment();

                    parts.forEach(function(part) {
                        if (pattern.test(part)) {
                            var mark = document.createElement('mark');
                            mark.className = 'alynt-es-highlight';
                            mark.textContent = part;
                            frag.appendChild(mark);
                            pattern.lastIndex = 0;
                        } else {
                            frag.appendChild(document.createTextNode(part));
                        }
                    });

                    node.parentNode.replaceChild(frag, node);
                });
            });
        }
    };
})(jQuery, window);
