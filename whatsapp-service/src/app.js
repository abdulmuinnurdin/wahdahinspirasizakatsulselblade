'use strict';

const crypto = require('node:crypto');
const express = require('express');
const { log, maskPhone } = require('./logger');

/** Sama dengan App\Support\WhatsappNumber di Laravel: 62 + 8 + 7-11 digit. */
const PHONE_PATTERN = /^628\d{7,11}$/;
const MAX_MESSAGE_LENGTH = 4096;

function tokensMatch(given, expected) {
    const a = Buffer.from(String(given || ''));
    const b = Buffer.from(String(expected));

    return a.length === b.length && crypto.timingSafeEqual(a, b);
}

/**
 * Express app TANPA ketergantungan ke whatsapp-web.js, supaya bisa dites terpisah.
 *
 * @param {object} deps
 * @param {string} deps.token        Shared secret (BR-WA-08).
 * @param {() => {connected: boolean, state: string}} deps.getStatus
 * @param {(phone: string, message: string) => Promise<string|null>} deps.sendMessage
 *        Mengembalikan message id, atau null kalau nomor tidak terdaftar di WhatsApp.
 */
function createApp({ token, getStatus, sendMessage }) {
    if (!token) {
        throw new Error('WHATSAPP_SERVICE_TOKEN wajib diisi.');
    }

    const app = express();
    app.disable('x-powered-by');
    app.use(express.json({ limit: '64kb' }));

    // AC-WA-04: SEMUA endpoint (termasuk /status) wajib token valid, kalau tidak 401.
    app.use((req, res, next) => {
        if (!tokensMatch(req.get('X-Service-Token'), token)) {
            log('warn', 'auth', 'Rejected request with missing/invalid token', {
                trace_id: req.get('X-Trace-Id') || null,
                path: req.path,
                ip: req.ip,
            });

            return res.status(401).json({ success: false, error: 'unauthorized' });
        }

        return next();
    });

    // BR-WA-06: dipakai Laravel untuk fail-fast saat session terputus (FR-WA-04).
    app.get('/status', (req, res) => {
        const { connected, state } = getStatus();

        res.json({ connected, state });
    });

    app.post('/send-message', async (req, res) => {
        const traceId = req.get('X-Trace-Id') || null;
        const { phone, message } = req.body || {};

        if (typeof phone !== 'string' || !PHONE_PATTERN.test(phone)
            || typeof message !== 'string' || message.trim() === '' || message.length > MAX_MESSAGE_LENGTH) {
            return res.status(422).json({ success: false, error: 'invalid_payload' });
        }

        if (!getStatus().connected) {
            log('error', 'send', 'Session disconnected, message not sent', { trace_id: traceId, phone: maskPhone(phone) });

            return res.status(503).json({ success: false, error: 'disconnected' });
        }

        try {
            const messageId = await sendMessage(phone, message);

            if (messageId === null) {
                log('warn', 'send', 'Number is not registered on WhatsApp', { trace_id: traceId, phone: maskPhone(phone) });

                return res.status(422).json({ success: false, error: 'not_registered' });
            }

            log('info', 'send', 'Message sent', { trace_id: traceId, phone: maskPhone(phone), message_id: messageId });

            return res.json({ success: true, message_id: messageId });
        } catch (error) {
            log('error', 'send', 'Failed to send message', { trace_id: traceId, phone: maskPhone(phone), error: error.message });

            return res.status(500).json({ success: false, error: 'send_failed' });
        }
    });

    return app;
}

module.exports = { createApp };
