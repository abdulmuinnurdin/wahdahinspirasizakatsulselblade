'use strict';

const path = require('node:path');

require('dotenv').config({ path: path.join(__dirname, '..', '.env') });

const qrcode = require('qrcode-terminal');
const { Client, LocalAuth } = require('whatsapp-web.js');
const { createApp } = require('./app');
const { log } = require('./logger');

const HOST = process.env.HOST || '127.0.0.1';
const PORT = Number(process.env.PORT || 3000);
const TOKEN = process.env.WHATSAPP_SERVICE_TOKEN || '';
const AUTH_PATH = path.resolve(__dirname, '..', process.env.WWEBJS_AUTH_PATH || '.wwebjs_auth');

if (!TOKEN) {
    log('error', 'boot', 'WHATSAPP_SERVICE_TOKEN is empty, refusing to start');
    process.exit(1);
}

const status = { connected: false, state: 'INITIALIZING' };

const client = new Client({
    // BR-WA-09: session tersimpan di .wwebjs_auth/ (gitignored, backup manual).
    authStrategy: new LocalAuth({ dataPath: AUTH_PATH }),
    puppeteer: {
        headless: true,
        executablePath: process.env.PUPPETEER_EXECUTABLE_PATH || undefined,
        args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-dev-shm-usage'],
    },
});

client.on('qr', (qr) => {
    status.connected = false;
    status.state = 'QR_REQUIRED';
    // BR-WA-02: scan dengan HP nomor DEDICATED sistem, bukan nomor pribadi staff.
    log('warn', 'qr', 'Scan this QR with the dedicated system WhatsApp number (see supervisor stdout log)');
    qrcode.generate(qr, { small: true });
});

client.on('authenticated', () => {
    status.state = 'AUTHENTICATED';
    log('info', 'session', 'Authenticated');
});

client.on('ready', () => {
    status.connected = true;
    status.state = 'CONNECTED';
    log('info', 'session', 'WhatsApp client ready');
});

client.on('auth_failure', (message) => {
    status.connected = false;
    status.state = 'AUTH_FAILURE';
    log('error', 'session', 'Authentication failure, re-scan QR required', { error: message });
});

client.on('disconnected', (reason) => {
    status.connected = false;
    status.state = 'DISCONNECTED';
    log('error', 'session', 'WhatsApp client disconnected', { reason });

    // Inisialisasi ulang supaya QR baru muncul; Laravel tetap fail-fast selama connected=false.
    client.initialize().catch((error) => log('error', 'session', 'Re-initialize failed', { error: error.message }));
});

async function sendMessage(phone, message) {
    const numberId = await client.getNumberId(phone);

    if (!numberId) {
        return null;
    }

    const sent = await client.sendMessage(numberId._serialized, message);

    return sent.id._serialized;
}

const app = createApp({
    token: TOKEN,
    getStatus: () => ({ ...status }),
    sendMessage,
});

const server = app.listen(PORT, HOST, () => {
    log('info', 'boot', `whatsapp-service listening on http://${HOST}:${PORT}`);
});

client.initialize().catch((error) => {
    status.state = 'INIT_FAILED';
    log('error', 'boot', 'WhatsApp client failed to initialize', { error: error.message });
});

async function shutdown(signal) {
    log('info', 'boot', `Received ${signal}, shutting down`);
    server.close();

    try {
        await client.destroy();
    } catch (error) {
        log('error', 'boot', 'Client destroy failed', { error: error.message });
    }

    process.exit(0);
}

process.on('SIGTERM', () => shutdown('SIGTERM'));
process.on('SIGINT', () => shutdown('SIGINT'));
