/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect } from '@hryvinskyi/magento2-e2e';
import type { Locator, Page, Storefront } from '@hryvinskyi/magento2-e2e';

/** The storefront's sign-in page and the pages a sign-in leads to. */
export class SignInPage {
    readonly page: Page;
    private readonly storefront: Storefront;

    constructor(storefront: Storefront) {
        this.storefront = storefront;
        this.page = storefront.page;
    }

    /** Opens the sign-in page once its scripts have started: the form's script binds after the page has loaded. */
    async open(): Promise<void> {
        await this.storefront.open('customer/account/login/');
        await expect(this.form()).toBeVisible();
        await this.page.waitForLoadState('networkidle');
    }

    /** The sign-in form of the page; the header holds another one in the sign-in popup. */
    form(): Locator {
        return this.page.locator('form[action$="loginPost/"]');
    }

    email(): Locator {
        return this.form().locator('input[name="login[username]"]');
    }

    password(): Locator {
        return this.form().locator('input[name="login[password]"]');
    }

    /** The form's other ways to sign in, under the Sign In button. */
    alternatives(): Locator {
        return this.form().locator('#customer-signin-alternatives');
    }

    /** The form's Sign In button. */
    signInButton(): Locator {
        return this.form().getByRole('button', { name: 'Sign In', exact: true });
    }

    /** The button that asks for a sign-in code by email, one of the other ways to sign in. */
    emailCodeButton(): Locator {
        return this.alternatives().getByRole('button', { name: 'Email me a sign-in code' });
    }

    /** The button of the passkey widget, one of the other ways to sign in. */
    passkeyButton(): Locator {
        return this.alternatives().getByRole('button', { name: 'Sign in with a passkey' });
    }

    /** Waits until the other ways to sign in show right after the form's actions (Sign In, Forgot Your Password?). */
    async expectAlternativesUnderSignIn(): Promise<void> {
        await expect(this.alternatives()).toBeVisible();
        await expect(this.form().locator('.actions-toolbar + #customer-signin-alternatives')).toHaveCount(1);
        const signIn = await this.signInButton().boundingBox();
        const alternatives = await this.alternatives().boundingBox();

        if (signIn === null || alternatives === null) {
            throw new Error('The Sign In button or the other ways to sign in take no space on the page.');
        }

        expect(alternatives.y).toBeGreaterThanOrEqual(signIn.y + signIn.height);
    }

    /** Fills the form and presses the password button. */
    async signInWithPassword(email: string, password: string): Promise<void> {
        await this.email().fill(email);
        await this.password().fill(password);
        await this.signInButton().click();
    }

    /** Fills the form and presses Enter in the password field, the way a person who types and does not click does. */
    async signInWithEnter(email: string, password: string): Promise<void> {
        await this.email().fill(email);
        await this.password().fill(password);
        await this.password().press('Enter');
    }

    /** Waits until the storefront shows the customer's account page. */
    async expectAccountPage(): Promise<void> {
        await expect(this.page).toHaveURL(/\/customer\/account\/?(\?.*)?$/);
        await expect(this.page.getByRole('heading', { name: 'My Account', level: 1 })).toBeVisible();
    }

    /** Ends the customer's session and waits until the storefront has done it. */
    async signOut(): Promise<void> {
        await this.storefront.open('customer/account/logout/');
        await expect(this.page.getByText('You are signed out')).toBeVisible();
    }
}
