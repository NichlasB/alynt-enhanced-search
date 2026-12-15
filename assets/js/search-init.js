(function($, window) {
    'use strict';

    function initializeSearch() {
        const config = window.alyntESConfig;
        const $search = $('.alynt-es-search-page');
        if (!$search.length || !config || !config.ajaxUrl || !config.i18n || !window.alyntESApi
            || !window.alyntESRender || !window.alyntESUtils || !window.alyntESEvents) {
            return;
        }

        const query = $search.find('.alynt-es-search-input').first().val().trim();
        window.alyntESState = {
            searchTimeout: null,
            currentPage: Number($search.attr('data-search-page')) || 1,
            currentQuery: query,
            inputQuery: query,
            currentType: $search.attr('data-search-type'),
            isLoading: false,
            request: null,
            requestKey: null,
            focusOrigin: null
        };

        window.alyntESEvents.bindEvents();

        window.alyntESRender.highlightSearchTerms(
            $search.find('.alynt-es-results-grid'),
            window.alyntESState.currentQuery,
            window.alyntESUtils
        );
    }

    $(document).ready(function() {
        initializeSearch();
    });
})(jQuery, window);
