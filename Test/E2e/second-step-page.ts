/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect } from '@hryvinskyi/magento2-e2e';
import type { Locator, Page, Storefront } from '@hryvinskyi/magento2-e2e';

/** The page that holds a password sign-in until the customer gives a second step. */
export class SecondStepPage {
    readonly page: Page;

    constructor(storefront: Storefront) {
        this.page = storefront.page;
    }

    /** Waits until the storefront shows the second step instead of the account. */
    async expectShown(): Promise<void> {
        await expect(this.page).toHaveURL(/\/customersignin\/verify\/?$/);
    }

    /** The field for the code of the authenticator app. */
    appCodeField(): Locator {
        return this.page.getByLabel('Code from your authenticator app');
    }

    /** Gives the code the authenticator app shows. */
    async verifyWithAppCode(code: string): Promise<void> {
        await this.appCodeField().fill(code);
        await this.page.getByRole('button', { name: 'Verify' }).click();
    }
}
