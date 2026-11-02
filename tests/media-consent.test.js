'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
function page() {
 let allowed = false; let opened = 0; let frame = null; let source = '/images/sea.jpg';
 const requests = []; const listeners = {};
 const image = { dataset: { consentSrc: 'https://i.ytimg.com/vi/abcdefghijk/hqdefault.jpg' }, isConnected: true, getAttribute: name => name === 'src' ? source : null };
 Object.defineProperty(image, 'src', { get: () => source, set: value => { source = value; requests.push(value); } });
 const caption = { textContent: '' };
 const shell = {
  dataset: { youtube: 'abcdefghijk', title: 'Una alabanza' },
  addEventListener: (event, handler) => { listeners[`video:${event}`] = handler; },
  querySelector: selector => selector === 'iframe' ? frame : caption,
  querySelectorAll: () => frame ? [] : [image],
  replaceChildren: value => { frame = value; image.isConnected = false; }
 };
 Object.defineProperty(shell, 'innerHTML', { get: () => '<button>local placeholder</button>', set: () => { frame = null; image.isConnected = true; source = '/images/sea.jpg'; } });
 const document = {
  querySelector: () => null,
  querySelectorAll: selector => selector === '[data-youtube]' ? [shell] : selector === 'img[data-consent-src]' ? [image] : [],
  addEventListener: (event, handler) => { listeners[event] = handler; },
  createElement: type => {
   assert.equal(type, 'iframe'); const node = { focus() {} };
   Object.defineProperty(node, 'src', { set: value => requests.push(value) }); return node;
  }
 };
 const window = { EEDCCookies: { mediaAllowed: () => allowed, openPreferences: () => { opened++; } } };
 vm.runInNewContext(fs.readFileSync(require.resolve('../public/js/site.js'), 'utf8'), { document, window, navigator: {} });
 return {
  requests, image, get frame() { return frame; }, get opened() { return opened; },
  click: () => listeners['video:click']({ target: { closest: () => ({}) } }),
  consent: value => { allowed = value; listeners['eedc:consent-change'](); },
  dismiss: () => listeners['eedc:consent-dismissed']()
 };
}
test('no YouTube request is created before consent, even when pressing play', () => {
 const browser = page(); browser.click();
 assert.equal(browser.opened, 1); assert.equal(browser.frame, null);
 assert.equal(browser.requests.some(url => url.startsWith('https://')), false);
});
test('consenting after a play request loads media, and withdrawal removes the player', () => {
 const browser = page(); browser.click(); browser.consent(true);
 assert.ok(browser.frame); assert.ok(browser.requests.some(url => url.startsWith('https://www.youtube-nocookie.com/embed/')));
 browser.consent(false); assert.equal(browser.frame, null); assert.equal(browser.image.src, '/images/sea.jpg');
 const previous = browser.requests.filter(url => url.startsWith('https://www.youtube-nocookie.com')).length;
 browser.click(); assert.equal(browser.frame, null);
 assert.equal(browser.requests.filter(url => url.startsWith('https://www.youtube-nocookie.com')).length, previous);
});
test('dismissing the preference dialog cancels the pending play request', () => {
 const browser = page(); browser.click(); browser.dismiss(); browser.consent(true);
 assert.equal(browser.frame, null);
 assert.ok(browser.requests.some(url => url.startsWith('https://i.ytimg.com/')));
});
