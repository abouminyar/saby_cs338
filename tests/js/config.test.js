import test from 'node:test';
import assert from 'node:assert/strict';

import { metaUrl } from '../../resources/js/lib/config.js';

test('metaUrl falls back when there is no document (or no tag)', () => {
    assert.equal(metaUrl('login-url', '/login'), '/login');
});

test('metaUrl reads the server-rendered tag', () => {
    globalThis.document = { querySelector: (sel) => (sel === 'meta[name="saby-login-url"]' ? { content: '/saby/login' } : null) };
    try {
        assert.equal(metaUrl('login-url', '/login'), '/saby/login');
        assert.equal(metaUrl('home-url', '/'), '/');
    } finally {
        delete globalThis.document;
    }
});
