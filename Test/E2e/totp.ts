/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { createHmac } from 'node:crypto';

/** The length of one time step of an authenticator app's code, in seconds (RFC 6238). */
export const PERIOD_SECONDS = 30;
const DIGITS = 6;
const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

/** Reads the secret the setup page shows, as an authenticator app does: Base32 text, spaces ignored. */
function decodeBase32(secret: string): Buffer {
    const bytes: number[] = [];
    let buffer = 0;
    let bits = 0;

    for (const character of secret.replaceAll(/[\s=]/g, '').toUpperCase()) {
        const value = BASE32_ALPHABET.indexOf(character);

        if (value < 0) {
            throw new Error(`"${character}" is not a Base32 character; the secret is "${secret}".`);
        }

        buffer = (buffer << 5) | value;
        bits += 5;

        if (bits >= 8) {
            bits -= 8;
            bytes.push((buffer >> bits) & 0xff);
        }
    }

    return Buffer.from(bytes);
}

/**
 * The 6-digit code an authenticator app shows for the secret at a moment: HMAC-SHA1 over the number of 30-second
 * steps since the epoch, truncated as RFC 6238 and RFC 4226 say.
 *
 * @param secret the Base32 secret, groups of letters separated by spaces or not
 * @param atMs   the moment, in milliseconds since the epoch
 */
export function totpCode(secret: string, atMs: number): string {
    const step = Math.floor(atMs / 1000 / PERIOD_SECONDS);
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(step));

    const hmac = createHmac('sha1', decodeBase32(secret)).update(counter).digest();
    const offset = (hmac[hmac.length - 1] ?? 0) & 0x0f;
    const binary =
        (((hmac[offset] ?? 0) & 0x7f) << 24) |
        ((hmac[offset + 1] ?? 0) << 16) |
        ((hmac[offset + 2] ?? 0) << 8) |
        (hmac[offset + 3] ?? 0);

    return String(binary % 10 ** DIGITS).padStart(DIGITS, '0');
}
