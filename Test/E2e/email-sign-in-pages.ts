/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect } from '@hryvinskyi/magento2-e2e';
import type { Locator, Page, Storefront } from '@hryvinskyi/magento2-e2e';

/** The 6-digit code a sign-in email shows in bold; fails, saying what the email held, when it has none. */
export function codeOf(html: string): string {
    const code = /<strong[^>]*>\s*(\d{6})\s*<\/strong>/.exec(html)?.[1];

    if (code === undefined) {
        throw new Error(`The sign-in email shows no 6-digit code in bold. Its HTML: ${html.slice(0, 500)}`);
    }

    return code;
}

/** The standalone start page, the code page and the page a link in the email opens. */
export class EmailSignInPages {
    readonly page: Page;
    private readonly storefront: Storefront;

    constructor(storefront: Storefront) {
        this.storefront = storefront;
        this.page = storefront.page;
    }

    /**
     * Opens the start page, which asks for an address only, once its scripts have started.
     *
     * The platform's message script reads the message cookie when it starts and then empties it, on whatever page it
     * runs. A form sent before the page's own copy has started leaves that copy alive until the next page arrives: when
     * it starts in that moment, it takes the message the redirect set, and the next page shows none.
     */
    async openStart(): Promise<void> {
        await this.storefront.open('customersignin/email/start/');
        await expect(this.startForm()).toBeVisible();
        await this.page.waitForLoadState('networkidle');
    }

    /** The start page's form. */
    startForm(): Locator {
        return this.page.locator('form.customer-signin-email-start');
    }

    /** Asks for a code from the start page. */
    async requestFromStart(email: string): Promise<void> {
        await this.startForm().getByLabel('Email', { exact: true }).fill(email);
        await this.startForm().getByRole('button', { name: 'Email me a sign-in code' }).click();
    }

    /**
     * Waits until the storefront shows the page where the code is typed, and its scripts have finished their requests.
     *
     * A sign-in gives the session a new id. A request of the page still under way when the code is sent answers with
     * the old id, and the browser would keep that one, signed out.
     */
    async expectCodePage(): Promise<void> {
        await expect(this.page).toHaveURL(/\/customersignin\/email\/code\/?$/);
        await expect(this.codeForm()).toBeVisible();
        await this.page.waitForLoadState('networkidle');
    }

    /** The code page's form. */
    codeForm(): Locator {
        return this.page.locator('form.customer-signin-email-code');
    }

    /** Types the code and signs in. */
    async enterCode(code: string): Promise<void> {
        await this.codeForm().getByLabel('Code', { exact: true }).fill(code);
        await this.codeForm().getByRole('button', { name: 'Sign in' }).click();
    }

    /** Opens the link of the email and continues from the page it shows, which asks for one more press. */
    async followLink(link: string): Promise<void> {
        await this.page.goto(link);
        await this.page.getByRole('button', { name: 'Continue signing in' }).click();
    }
}
