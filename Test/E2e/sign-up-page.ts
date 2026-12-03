/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { randomUUID } from 'node:crypto';
import { expect } from '@hryvinskyi/magento2-e2e';
import type { Page, Storefront } from '@hryvinskyi/magento2-e2e';

/** A customer a test registers: a fresh e-mail address on every call, so runs never meet. */
export interface NewCustomer {
    readonly firstName: string;
    readonly lastName: string;
    readonly email: string;
    readonly password: string;
}

/** A customer nobody has registered yet, under an address no other run uses. */
export function newCustomer(label: string): NewCustomer {
    const unique = randomUUID();

    return {
        firstName: 'Sign-in',
        lastName: 'Tester',
        // The part before the @ may hold 64 characters at most.
        email: `e2e-${label}-${unique.slice(0, 8)}@example.test`,
        password: `Sign-${unique}-1a`,
    };
}

/** The storefront's "Create New Customer Account" form. */
export class SignUpPage {
    readonly page: Page;
    private readonly storefront: Storefront;

    constructor(storefront: Storefront) {
        this.storefront = storefront;
        this.page = storefront.page;
    }

    /** Registers the customer through the form and waits until the storefront shows the account. */
    async register(customer: NewCustomer): Promise<void> {
        await this.storefront.open('customer/account/create/');
        await this.waitForFormKey();
        await this.page.getByRole('textbox', { name: /^First Name/ }).fill(customer.firstName);
        await this.page.getByRole('textbox', { name: /^Last Name/ }).fill(customer.lastName);
        await this.page.getByRole('textbox', { name: /^Email\s?\*?$/ }).fill(customer.email);
        await this.page.getByRole('textbox', { name: /^Password\s?\*?$/ }).fill(customer.password);
        await this.page.getByRole('textbox', { name: /^Confirm Password/ }).fill(customer.password);
        await this.page.getByRole('button', { name: 'Create an Account' }).click();

        await expect(this.page.getByText('Thank you for registering')).toBeVisible();
    }

    /**
     * The id of the customer the browser is signed in as, from the storefront's own REST route for the signed-in
     * customer, which answers from the session cookie.
     */
    async signedInCustomerId(): Promise<number> {
        const address = new URL('rest/default/V1/customers/me', this.storefront.baseUrl).href;
        const answer: unknown = await this.page.evaluate(async (url: string) => {
            const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });

            return response.ok ? await response.json() : null;
        }, address);

        if (typeof answer !== 'object' || answer === null || !('id' in answer) || typeof answer.id !== 'number') {
            throw new Error('The storefront did not name the signed-in customer.');
        }

        return answer.id;
    }

    /** The page's script sets the form key cookie and the forms' hidden field after load; a post before that is refused. */
    private async waitForFormKey(): Promise<void> {
        await expect(async () => {
            const field = await this.page.locator('input[name="form_key"]').first().inputValue();
            const cookie = (await this.page.context().cookies()).find(entry => entry.name === 'form_key');

            expect(field).not.toBe('');
            expect(cookie?.value).toBe(field);
        }).toPass();
    }
}
