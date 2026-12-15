(function($, window) {
    'use strict';

    function startSearch(query, focusOrigin = null) {
        const state = window.alyntESState;
        clearTimeout(state.searchTimeout);
        state.searchTimeout = null;
        state.focusOrigin = focusOrigin;
        state.inputQuery = query;
        state.currentQuery = query;
        state.currentPage = 1;
        window.alyntESApi.performSearch();
    }

    function submitEditedQuery(trigger) {
        const query = $('.alynt-es-search-input').val().trim();
        if (query === window.alyntESState.currentQuery) {
            return false;
        }

        startSearch(query, trigger);
        return true;
    }

    function opensElsewhere(event) {
        return event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.which > 1;
    }

    function bindSearchInput() {
        $(document).on('input', '.alynt-es-search-input', function() {
            const query = $(this).val().trim();
            const state = window.alyntESState;

            if (query === state.inputQuery) {
                return;
            }

            const config = window.alyntESConfig || {};
            state.inputQuery = query;
            state.focusOrigin = null;
            clearTimeout(state.searchTimeout);
            state.searchTimeout = null;
            window.alyntESApi.cancelSearch();

            if (query.length >= 3 || query.length === 0) {
                state.searchTimeout = setTimeout(function() {
                    startSearch(query);
                }, config.searchDelay || 300);
            }
        });
    }

    function bindFormSubmit() {
        $(document).on('submit', '.alynt-es-search-form', function(event) {
            event.preventDefault();
            startSearch($(this).find('.alynt-es-search-input').val().trim());
        });
    }

    function bindTypeToggle() {
        $(document).on('click', '.alynt-es-toggle-pill', function(event) {
            if (opensElsewhere(event)) {
                return;
            }
            event.preventDefault();

            const $pill = $(this);
            const type = $pill.data('type');

            if (type === window.alyntESState.currentType) {
                return;
            }

            $('.alynt-es-toggle-pill').removeClass('active').attr('aria-current', 'false');
            $pill.addClass('active').attr('aria-current', 'true');
            $('.alynt-es-search-type').val(type);

            window.alyntESState.currentType = type;
            startSearch($('.alynt-es-search-input').val().trim());
        });
    }

    function bindPagination() {
        $(document).on('click', '.alynt-es-pagination-item[data-page]', function(event) {
            if (opensElsewhere(event)) {
                return;
            }
            event.preventDefault();
            if (submitEditedQuery(this)) {
                return;
            }

            const page = parseInt($(this).data('page'), 10);

            if (!page || page === window.alyntESState.currentPage || window.alyntESState.isLoading) {
                return;
            }

            clearTimeout(window.alyntESState.searchTimeout);
            window.alyntESState.searchTimeout = null;
            window.alyntESState.currentPage = page;
            window.alyntESState.focusOrigin = this;
            window.alyntESApi.performSearch();
        });
    }

    function bindRetry() {
        $(document).on('click', '.alynt-es-retry', function(event) {
            if (opensElsewhere(event)) {
                return;
            }
            event.preventDefault();
            if (submitEditedQuery(this)) {
                return;
            }

            clearTimeout(window.alyntESState.searchTimeout);
            window.alyntESState.searchTimeout = null;
            window.alyntESState.focusOrigin = this;
            window.alyntESApi.performSearch();
        });
    }

    window.alyntESEvents = {
        bindEvents: function() {
            bindSearchInput();
            bindFormSubmit();
            bindTypeToggle();
            bindPagination();
            bindRetry();
        }
    };
})(jQuery, window);
