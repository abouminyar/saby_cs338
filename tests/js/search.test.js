// Admin tables search (users and devices). Run: node --test tests/js/
import test from 'node:test';
import assert from 'node:assert/strict';

import { deviceMatches, normalizeQuery, userMatches } from '../../resources/js/lib/search.js';

const linked = { code: 'SABY-8C82B6', child: 'آدم', parent: 'سلمى' };
const spare = { code: 'DEV-1002', child: null, parent: null };
const salma = { name: 'سلمى', email: 'Salma@example.com', children: [{ name: 'آدم', device_code: 'SABY-8C82B6' }, { name: 'ريم', device_code: null }] };

test('an empty or blank query matches everything', () => {
    assert.equal(deviceMatches(linked, ''), true);
    assert.equal(deviceMatches(spare, '   '), true);
    assert.equal(userMatches(salma, undefined), true);
});

test('devices match by code (partial, any case), child or parent', () => {
    assert.equal(deviceMatches(linked, 'saby-8c'), true);
    assert.equal(deviceMatches(linked, '  8C82B6 '), true);
    assert.equal(deviceMatches(linked, 'آدم'), true);
    assert.equal(deviceMatches(linked, 'سلمى'), true);
    assert.equal(deviceMatches(linked, 'ليان'), false);
    assert.equal(deviceMatches(spare, 'saby'), false);
    assert.equal(deviceMatches(spare, 'null'), false);
});

test('users match by name, e-mail, child or device code', () => {
    assert.equal(userMatches(salma, 'سلمى'), true);
    assert.equal(userMatches(salma, 'salma@'), true);
    assert.equal(userMatches(salma, 'ريم'), true);
    assert.equal(userMatches(salma, '8c82'), true);
    assert.equal(userMatches(salma, 'khaled'), false);
    assert.equal(userMatches({ name: 'x', email: 'y', children: [] }, 'null'), false);
});

test('normalizeQuery trims and lowercases', () => {
    assert.equal(normalizeQuery('  SaBy '), 'saby');
    assert.equal(normalizeQuery(null), '');
});
