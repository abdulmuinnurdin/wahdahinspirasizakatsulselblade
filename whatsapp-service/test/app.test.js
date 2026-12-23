'use strict';

const { test, before, after } = require('node:test');
const assert = require('node:assert/strict');
const { createApp } = require('../src/app');

const TOKEN = 'test-secret';
const status = { connected: true, state: 'CONNECTED' };
const sent = [];
let server;
let baseUrl;

before(async () => {
    const app = createApp({
        token: TOKEN,
        getStatus: () => ({ ...status }),
        sendMessage: async (phone, message) => {
            sent.push({ phone, message });

            return phone === '6280000000000' ? null : 'msg-1';
        },
    });

    await new Promise((resolve) => {
        server = app.listen(0, '127.0.0.1', resolve);
    });
    baseUrl = `http://127.0.0.1:${server.address().port}`;
});

after(() => server.close());

function request(path, { token = TOKEN, method = 'GET', body } = {}) {
    const headers = { 'Content-Type': 'application/json' };

    if (token !== null) {
        headers['X-Service-Token'] = token;
    }

    return fetch(baseUrl + path, { method, headers, body: body ? JSON.stringify(body) : undefined });
}

test('AC-WA-04: request without token is rejected with 401', async () => {
    const res = await request('/status', { token: null });
    assert.equal(res.status, 401);
});

test('AC-WA-04: request with wrong token is rejected with 401 and nothing is sent', async () => {
    const before = sent.length;
    const res = await request('/send-message', {
        token: 'wrong', method: 'POST', body: { phone: '6281234567890', message: 'Halo' },
    });
    assert.equal(res.status, 401);
    assert.equal(sent.length, before);
});

test('GET /status reports connection state', async () => {
    const res = await request('/status');
    assert.equal(res.status, 200);
    assert.deepEqual(await res.json(), { connected: true, state: 'CONNECTED' });
});

test('POST /send-message sends message with valid token', async () => {
    const res = await request('/send-message', {
        method: 'POST', body: { phone: '6281234567890', message: 'Halo' },
    });
    assert.equal(res.status, 200);
    assert.deepEqual(await res.json(), { success: true, message_id: 'msg-1' });
});

test('POST /send-message rejects non-normalized phone with 422', async () => {
    const res = await request('/send-message', {
        method: 'POST', body: { phone: '081234567890', message: 'Halo' },
    });
    assert.equal(res.status, 422);
});

test('POST /send-message returns 422 when number is not on WhatsApp', async () => {
    const res = await request('/send-message', {
        method: 'POST', body: { phone: '6280000000000', message: 'Halo' },
    });
    assert.equal(res.status, 422);
});

test('POST /send-message returns 503 when session is disconnected', async () => {
    status.connected = false;
    const res = await request('/send-message', {
        method: 'POST', body: { phone: '6281234567890', message: 'Halo' },
    });
    status.connected = true;
    assert.equal(res.status, 503);
});
