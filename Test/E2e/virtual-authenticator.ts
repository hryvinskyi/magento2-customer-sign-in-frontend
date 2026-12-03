/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import type { BrowserContext, Page } from '@hryvinskyi/magento2-e2e';

/** The page's session on the browser's debugging protocol. */
type CDPSession = Awaited<ReturnType<BrowserContext['newCDPSession']>>;

/** A passkey the virtual authenticator holds. */
export interface HeldCredential {
    readonly credentialId: string;
    readonly rpId: string;
    readonly isResidentCredential: boolean;
}

/**
 * A software authenticator attached to one page of a Chromium browser, through the browser's debugging protocol: an
 * internal (platform) authenticator that keeps discoverable credentials, verifies the user at once and answers every
 * prompt without a person. It lives as long as the page; a credential made on it signs the same page in later.
 */
export class VirtualAuthenticator {
    private readonly session: CDPSession;
    private readonly authenticatorId: string;

    private constructor(session: CDPSession, authenticatorId: string) {
        this.session = session;
        this.authenticatorId = authenticatorId;
    }

    /** Attaches a new authenticator to the page. Only Chromium has the protocol; any other browser refuses. */
    static async attachTo(page: Page): Promise<VirtualAuthenticator> {
        const session = await page.context().newCDPSession(page);
        await session.send('WebAuthn.enable');
        const added = await session.send('WebAuthn.addVirtualAuthenticator', {
            options: {
                protocol: 'ctap2',
                transport: 'internal',
                hasResidentKey: true,
                hasUserVerification: true,
                isUserVerified: true,
                automaticPresenceSimulation: true,
            },
        });

        return new VirtualAuthenticator(session, added.authenticatorId);
    }

    /** The credentials the authenticator holds now. */
    async credentials(): Promise<readonly HeldCredential[]> {
        const answer = await this.session.send('WebAuthn.getCredentials', { authenticatorId: this.authenticatorId });

        return answer.credentials.map(credential => ({
            credentialId: credential.credentialId,
            rpId: credential.rpId ?? '',
            isResidentCredential: credential.isResidentCredential,
        }));
    }
}
