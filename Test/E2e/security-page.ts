/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect } from '@hryvinskyi/magento2-e2e';
import type { Locator, Page, Storefront } from '@hryvinskyi/magento2-e2e';

/** My Account › Sign-in & Security, and the pages its sections lead to. */
export class SecurityPage {
    readonly page: Page;

    constructor(storefront: Storefront) {
        this.page = storefront.page;
    }

    /**
     * Goes from the My Account page to Sign-in & Security through the account navigation, and waits until the page's
     * scripts have started: the passkey widget decides whether the browser can create passkeys after it has loaded.
     */
    async open(): Promise<void> {
        await this.page.getByRole('link', { name: 'Sign-in & Security' }).click();
        await expect(this.page.getByRole('heading', { name: 'Sign-in & Security' }).first()).toBeVisible();
        await this.waitForScripts();
    }

    /**
     * Waits until the page that a redirect has just opened has started its scripts: the passkey widget answers a press
     * of "Add a passkey" only after it has bound.
     */
    async waitForScripts(): Promise<void> {
        await this.page.waitForLoadState('networkidle');
    }

    /** The notice at the top of the page that tells a customer the store requires a second sign-in step. */
    requirementNotice(): Locator {
        return this.page
            .locator('.message.notice')
            .filter({ hasText: 'Your store requires a second sign-in step for your account. Set one up below to continue.' });
    }

    /** The "Authenticator app" section. */
    appSection(): Locator {
        return this.page.locator('.customer-signin-totp');
    }

    /** The "Passkeys" section. */
    passkeySection(): Locator {
        return this.page.locator('.customer-signin-passkeys');
    }

    /** The row of the passkeys table for the passkey of a name. */
    passkeyRow(name: string): Locator {
        return this.passkeySection().getByRole('row').filter({ hasText: name });
    }

    /** Names a new passkey and confirms the browser's prompt, which a virtual authenticator answers at once. */
    async addPasskey(name: string): Promise<void> {
        await this.passkeySection().getByLabel('Name of the new passkey').fill(name);
        await this.passkeySection().getByRole('button', { name: 'Add a passkey' }).click();
        await expect(this.page.getByText('The passkey was added.')).toBeVisible();
    }

    /**
     * Starts the authenticator app's setup and returns the secret the page shows, in groups of four letters or digits,
     * as a person without a camera would read it into the app.
     */
    async startAppSetup(): Promise<string> {
        await this.appSection().getByRole('link', { name: 'Set up' }).click();
        const secret = this.page.locator('.customer-signin-totp-secret');
        await expect(secret).toBeVisible();

        return (await secret.innerText()).trim();
    }

    /** Types the code the app shows on the setup page and turns the app on. */
    async confirmAppSetup(code: string): Promise<void> {
        await this.page.getByLabel('Code from your authenticator app').fill(code);
        await this.page.getByRole('button', { name: 'Turn on' }).click();
        await expect(this.appSection().getByText('On since')).toBeVisible();
    }
}
