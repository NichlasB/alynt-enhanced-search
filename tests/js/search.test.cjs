const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const root = path.resolve(__dirname, '../..');
const files = process.env.ALYNT_ES_TEST_BUNDLE === '1'
    ? ['assets/dist/frontend/index.js']
    : ['search-utils', 'search-render', 'search-api', 'search-events', 'search-init']
        .map(name => 'assets/js/' + name + '.js');

function searchFixture(maxPage = 1000) {
    const document = {baseURI: 'https://search.example.invalid/'};
    const handlers = new Map();
    const timers = new Map();
    const requests = [];
    const rendered = [];
    const errors = [];
    let ready;
    let input = 'mint';
    let nextTimer = 0;
    const event = {preventDefault() {}};
    const chain = {
        length: 1,
        ready(callback) { ready = callback; },
        on(name, selector, callback) { handlers.set(name + ' ' + selector, callback); },
        val() { return input; },
        data(name) { return this[name]; },
        attr(name) {
            if (name === 'data-search-page') {
                return '1';
            }
            return name === 'data-search-type' ? 'general' : this;
        },
        find() { return this; },
        first() { return this; },
        prop() { return this; },
        hide() { return this; },
        show() { return this; },
        text() { return this; },
        animate() { return this; },
        focus() { return this; },
        offset() { return {top: 120}; }
    };
    const jQuery = element => element?.page ? {...chain, page: element.page} : chain;
    jQuery.ajax = options => {
        const request = {
            data: options.data,
            readyState: 1,
            abort() {
                this.readyState = 4;
                this.aborted = true;
                options.error(this, 'abort');
            },
            succeed(data = {}) {
                this.readyState = 4;
                options.success({success: true, data: {
                    posts: [],
                    pagination: [],
                    total: 0,
                    search_term: this.data.query,
                    ...data
                }});
            },
            fail(status, code) {
                this.readyState = 4;
                options.error({status, responseJSON: {data: {code}}}, 'error');
            }
        };
        requests.push(request);
        return request;
    };

    const window = {
        navigator: {onLine: true},
        alyntESConfig: {ajaxUrl: '/ajax', maxPage: String(maxPage), i18n: {searchFailed: 'Search failed', serverError: 'Server error'}}
    };
    const context = vm.createContext({
        document, window, jQuery, URL,
        setTimeout(callback) { timers.set(++nextTimer, callback); return nextTimer; },
        clearTimeout(timer) { timers.delete(timer); }
    });
    for (const file of files) {
        vm.runInContext(fs.readFileSync(path.join(root, file), 'utf8'), context, {filename: file});
    }
    window.alyntESRender.renderResults = data => rendered.push(data);
    window.alyntESRender.showError = (message, retry) => errors.push({message, retry});
    window.alyntESRender.highlightSearchTerms = () => {};
    ready();

    return {
        requests, rendered, errors,
        edit(value) {
            input = value;
            handlers.get('input .alynt-es-search-input').call({}, event);
        },
        submit() {
            handlers.get('submit .alynt-es-search-form').call({}, event);
        },
        page(page) {
            handlers.get('click .alynt-es-pagination-item[data-page]').call({page}, event);
        },
        retry() {
            handlers.get('click .alynt-es-retry').call({}, event);
        },
        flushTimers() {
            for (const [timer, callback] of [...timers]) {
                timers.delete(timer);
                callback();
            }
        }
    };
}

test('clicking old pagination submits the visible edited term from page one', () => {
    const search = searchFixture();
    search.edit('cedar');
    search.page(2);
    search.flushTimers();
    assert.equal(search.requests.length, 1);
    assert.equal(search.requests[0].data.query, 'cedar');
    assert.equal(search.requests[0].data.page, 1);
});

test('retry uses page one and the edited term, including a literal zero', () => {
    const search = searchFixture();
    search.page(2);
    search.requests[0].fail(500);
    assert.deepEqual(search.errors, [{message: 'Server error', retry: true}]);
    search.edit('0');
    search.retry();
    search.flushTimers();
    assert.equal(search.requests.length, 2);
    assert.equal(search.requests[1].data.query, '0');
    assert.equal(search.requests[1].data.page, 1);
});

test('equivalent requests coalesce and late responses cannot overwrite current results', () => {
    const search = searchFixture();
    assert.equal(search.requests.length, 0);
    search.edit('mint ');
    search.flushTimers();
    assert.equal(search.requests.length, 0);
    search.submit();
    search.submit();
    assert.equal(search.requests.length, 1);

    const earlier = search.requests[0];
    search.edit('cedar');
    assert.equal(earlier.aborted, true);
    earlier.succeed();
    assert.equal(search.rendered.length, 0);
    search.flushTimers();
    search.requests[1].succeed();
    earlier.succeed();
    assert.deepEqual(search.rendered.map(result => result.search_term), ['cedar']);
});

test('keeps valid cards and filters malformed controls using the server page limit', () => {
    const search = searchFixture(50);
    search.submit();
    const card = {title: 'Mint article', url: '/mint/', categories: []};
    const firstPage = {type: 'page', text: '1', page: 1};
    search.requests[0].succeed({
        posts: [{title: 'Missing link', url: false, categories: []}, card],
        pagination: [
            {type: 'page', text: 'Missing page'},
            {type: 'page', text: 'Page zero', page: 0},
            {type: 'next', text: 'Out of bounds', page: 51},
            firstPage
        ],
        total: 2
    });
    assert.equal(search.rendered[0].posts.length, 1);
    assert.equal(search.rendered[0].posts[0], card);
    assert.equal(search.rendered[0].pagination.length, 1);
    assert.equal(search.rendered[0].pagination[0], firstPage);
});

test('a stale page can recover to page one with the same search criteria', () => {
    const search = searchFixture();
    search.page(5);
    search.requests[0].succeed({
        page_unavailable: true,
        pagination: [{type: 'page', text: 'Back to first page', page: 1}]
    });
    assert.equal(search.rendered[0].page_unavailable, true);
    assert.equal(search.rendered[0].pagination[0].page, 1);
    search.page(1);
    const recovered = search.requests[1].data;
    assert.equal(recovered.query, 'mint');
    assert.equal(recovered.type, 'general');
    assert.equal(recovered.page, 1);
});

function renderFixture(messages, query) {
    class Element {
        constructor() { this.children = []; }
        empty() { this.children = []; return this; }
        append(child) { this.children.push(child); return this; }
        prepend(child) { this.children.unshift(child); return this; }
        text(value) { this.textContent = value; return this; }
    }

    const document = {};
    const results = new Element();
    const pagination = new Element();
    const status = new Element();
    const firstResult = new Element();
    firstResult.length = 1;
    firstResult.first = () => firstResult;
    firstResult.trigger = () => { document.activeElement = firstResult; };
    function jQuery(selector) {
        if (selector === document) {
            return {ready() {}};
        }
        if (selector === '.alynt-es-results') {
            return results;
        }
        if (selector === '.alynt-es-search-status') {
            return status;
        }
        if (selector === '.alynt-es-result-card, .alynt-es-pagination-item[data-page]') {
            return firstResult;
        }
        return selector === '.alynt-es-pagination' ? pagination : new Element();
    }
    const window = {
        alyntESConfig: {i18n: messages},
        alyntESState: {currentQuery: query}
    };
    const context = vm.createContext({document, window, jQuery, URL});
    for (const file of files) {
        vm.runInContext(fs.readFileSync(path.join(root, file), 'utf8'), context, {filename: file});
    }
    return {results, status, firstResult, document, state: window.alyntESState, renderer: window.alyntESRender};
}

test('renders the server-selected plural as plain text', () => {
    const {status, renderer} = renderFixture({}, 'mint');
    const count = 'Znaleziono 2 wyniki & więcej';
    renderer.renderResults({
        posts: [{title: 'Mint', url: '/mint/', categories: []}],
        total: 2,
        result_count_text: count
    });
    assert.equal(status.textContent, count);
});

test('preserves positional translation placeholders and literal search characters', () => {
    const term = 'A&B $&';
    const {results, status, renderer} = renderFixture({noResults: '« %1$s » : aucun résultat (0 %%)'}, term);
    renderer.renderResults({posts: []});
    const expected = '« A&B $& » : aucun résultat (0 %)';
    assert.equal(results.children[0].children[0].textContent, expected);
    assert.equal(status.textContent, expected);
});

test('replaces the keyboard focus of a pagination control only when still focused', () => {
    const {firstResult, document, state, renderer} = renderFixture({}, 'mint');
    const pageLink = {};
    const searchInput = {};
    const page = {posts: [{title: 'Mint', url: '/mint/', categories: []}], result_count_text: '1 result found'};

    state.focusOrigin = pageLink;
    document.activeElement = pageLink;
    renderer.renderResults(page);
    assert.equal(document.activeElement, firstResult);
    assert.equal(state.focusOrigin, null);

    state.focusOrigin = pageLink;
    document.activeElement = searchInput;
    renderer.renderResults(page);
    assert.equal(document.activeElement, searchInput);
});
