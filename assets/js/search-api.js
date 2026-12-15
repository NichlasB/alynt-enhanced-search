(function($, window) {
    'use strict';

    function showRequestError(response, textStatus, messages) {
        const status = response ? response.status : 0;
        const code = response && response.responseJSON && response.responseJSON.data
            ? response.responseJSON.data.code
            : '';

        if (window.navigator.onLine === false) {
            window.alyntESRender.showError(messages.offlineError, true);
        } else if (textStatus === 'timeout') {
            window.alyntESRender.showError(messages.timeoutError, true);
        } else if (status === 0) {
            window.alyntESRender.showError(messages.networkError, true);
        } else if (code === 'session_expired') {
            window.alyntESRender.showError(messages.sessionExpired, false);
        } else if (status === 429) {
            window.alyntESRender.showError(messages.rateLimited, false);
        } else if (status === 401 || status === 403) {
            window.alyntESRender.showError(messages.permissionDenied, false);
        } else {
            window.alyntESRender.showError(status >= 500 ? messages.serverError : messages.searchFailed, true);
        }
    }

    function isResultUrl(value) {
        if (typeof value !== 'string' || value.trim() === '') {
            return false;
        }

        try {
            const url = new URL(value, document.baseURI);
            return url.protocol === 'https:' || url.protocol === 'http:';
        } catch (error) {
            return false;
        }
    }

    function readSearchResults(response, maxPage) {
        const data = response && response.success === true && response.data;
        if (!data || !Array.isArray(data.posts) || !Array.isArray(data.pagination)
            || !Number.isInteger(data.total) || data.total < 0 || typeof data.search_term !== 'string') {
            return null;
        }

        const posts = data.posts.filter(function(post) {
            return post && typeof post.title === 'string' && isResultUrl(post.url) && Array.isArray(post.categories)
                && post.categories.every(function(category) {
                    return category && typeof category.name === 'string';
                });
        });
        if (data.posts.length && !posts.length) {
            return null;
        }

        const pagination = data.pagination.filter(function(item) {
            if (!item || typeof item.text !== 'string') {
                return false;
            }

            return item.type === 'ellipsis' || (
                ['page', 'prev', 'next'].includes(item.type) && Number.isInteger(item.page)
                && item.page >= 1 && item.page <= maxPage
            );
        });

        return Object.assign({}, data, {posts, pagination});
    }

    function renderEmptyState() {
        window.alyntESRender.renderResults({
            posts: [],
            pagination: [],
            total: 0,
            search_term: ''
        });
    }

    function finishSearch(state, $results, $loading) {
        state.request = null;
        state.requestKey = null;
        state.isLoading = false;
        $loading.hide();
        $results.attr('aria-busy', 'false');
    }

    function cancelRequest(state, $results, $loading) {
        const request = state.request;
        if (!request) {
            return;
        }

        finishSearch(state, $results, $loading);
        if (request.readyState !== 4) {
            request.abort();
        }
    }

    function sendSearchRequest(state, config, $results, $loading, requestKey) {
        const request = $.ajax({
            url: config.ajaxUrl,
            type: 'POST',
            dataType: 'json',
            timeout: config.requestTimeout || 10000,
            data: {
                action: 'alynt_es_search',
                nonce: config.nonce,
                query: state.currentQuery,
                type: state.currentType,
                page: state.currentPage
            },
            success: function(response) {
                if (state.request !== request) {
                    return;
                }

                finishSearch(state, $results, $loading);
                const results = readSearchResults(response, Number(config.maxPage) || 1000);
                if (!results) {
                    window.alyntESRender.showError(config.i18n.searchFailed, true);
                    return;
                }

                window.alyntESRender.renderResults(results);
            },
            error: function(response, textStatus) {
                if (state.request !== request) {
                    return;
                }

                finishSearch(state, $results, $loading);
                if (textStatus !== 'abort') {
                    showRequestError(response, textStatus, config.i18n);
                }
            }
        });

        state.request = request;
        state.requestKey = requestKey;
    }

    window.alyntESApi = {
        cancelSearch: function() {
            const state = window.alyntESState;
            if (state.request) {
                cancelRequest(state, $('.alynt-es-results'), $('.alynt-es-loading'));
                window.alyntESRender.announce('');
            }
        },
        performSearch: function() {
            const state = window.alyntESState;
            state.currentQuery = (state.currentQuery || '').trim();
            const requestKey = JSON.stringify([state.currentQuery, state.currentType, state.currentPage]);

            if (state.request && state.requestKey === requestKey) {
                return;
            }

            const config = window.alyntESConfig || {};
            const $results = $('.alynt-es-results');
            const $loading = $('.alynt-es-loading');
            cancelRequest(state, $results, $loading);

            if (!state.currentQuery.length) {
                finishSearch(state, $results, $loading);
                renderEmptyState();
                return;
            }

            state.isLoading = true;
            $loading.show();
            $results.attr('aria-busy', 'true');
            window.alyntESRender.announce(config.i18n.searching);

            sendSearchRequest(state, config, $results, $loading, requestKey);
        }
    };
})(jQuery, window);
