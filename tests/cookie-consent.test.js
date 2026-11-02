'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
const { NAME, decode, createStore } = require('../public/js/cookie-consent.js');
function browser(secure = true) {
 let cookie = ''; let timestamp = Date.parse('2026-01-15T12:00:00Z'); let written;
 const store = createStore({ readCookie: () => cookie, writeCookie: value => { written = value; cookie = value.split(';')[0]; }, now: () => timestamp, secure });
 return { store, get written() { return written; }, advance: value => { timestamp += value; }, clear: () => { cookie = ''; }, replace: value => { cookie = value; } };
}
test('no preference means optional media stays disabled', () => {
 const { store } = browser(); assert.equal(store.read(), null); assert.equal(store.mediaAllowed(), false);
});
test('explicit acceptance is persisted for six months with secure host-only attributes', () => {
 const env = browser(); const result = env.store.save(true);
 assert.equal(result.persisted, true); assert.equal(env.store.mediaAllowed(), true);
 assert.match(env.written, new RegExp(`^${NAME}=`)); assert.match(env.written, /; Path=\/;/);
 assert.match(env.written, /; SameSite=Lax; Secure$/); assert.doesNotMatch(env.written, /Domain=/);
 assert.ok(result.data.expiresAt - result.data.savedAt > 180 * 86400000);
 assert.ok(result.data.expiresAt - result.data.savedAt < 190 * 86400000);
 assert.equal(new Date(result.data.expiresAt).getMonth(), 6);
});
test('rejecting or withdrawing always disables media and survives refresh', () => {
 const env = browser(); env.store.save(true); env.advance(1000); env.store.save(false);
 assert.equal(env.store.mediaAllowed(), false); assert.equal(env.store.refresh().media, false);
});
test('expired, malformed, future, wrong-version and non-boolean consent fails closed', () => {
 const env = browser(); const { data } = env.store.save(true); const now = data.savedAt;
 for (const value of ['bad-json', '%not-valid', encodeURIComponent(JSON.stringify({ ...data, v: 2 })), encodeURIComponent(JSON.stringify({ ...data, media: 'true' })), encodeURIComponent(JSON.stringify({ ...data, savedAt: now + 3600000 })), encodeURIComponent(JSON.stringify({ ...data, expiresAt: now }))]) assert.equal(decode(value, now), null);
 env.advance(191 * 86400000); assert.equal(env.store.mediaAllowed(), false);
});
test('blocked cookies retain a visit-only preference without throwing', () => {
 const store = createStore({ readCookie: () => { throw new Error('blocked'); }, writeCookie: () => { throw new Error('blocked'); } });
 assert.equal(store.mediaAllowed(), false); assert.equal(store.save(true).persisted, false);
 assert.equal(store.mediaAllowed(), true); assert.equal(store.refresh().media, true);
 assert.equal(store.save(false).persisted, false); assert.equal(store.mediaAllowed(), false);
});
test('refresh observes cookie deletion and a changed preference from another tab', () => {
 const env = browser(); env.store.save(true); env.clear(); assert.equal(env.store.refresh(), null);
 const other = browser(); other.store.save(false); env.replace(other.written.split(';')[0]);
 assert.equal(env.store.refresh().media, false);
});
test('local HTTP does not set Secure and truthy strings cannot grant consent', () => {
 const env = browser(false); env.store.save('true'); assert.equal(env.store.mediaAllowed(), false); assert.doesNotMatch(env.written, /; Secure/);
});
