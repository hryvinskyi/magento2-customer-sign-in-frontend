/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect } from '@hryvinskyi/magento2-e2e';
import type { Admin } from '@hryvinskyi/magento2-e2e';

/** The admin's customer pages. */
export class CustomerAdminPage {
    private readonly admin: Admin;

    constructor(admin: Admin) {
        this.admin = admin;
    }

    /**
     * Opens the edit page of the customer of the given id, chooses the customer group on the "Account Information"
     * tab, and saves the customer.
     *
     * The page is opened by its address, since the customer grid is refreshed on a schedule and does not list a
     * customer who has just registered; this needs a shop whose admin addresses carry no secret key, and fails with
     * a message saying so when the shop sends the address to another page.
     */
    async moveToGroup(customerId: number, groupName: string): Promise<void> {
        const page = this.admin.page;

        await page.goto(`${this.admin.baseUrl}customer/index/edit/id/${customerId}/`);
        await this.admin.settled();
        expect(this.admin.route(), 'the admin opens a customer by its address only where it has no secret keys in addresses')
            .toBe(`customer/index/edit/id/${customerId}`);

        await page.getByRole('link', { name: 'Account Information' }).click();
        await page.locator('select[name="customer[group_id]"]').selectOption({ label: groupName });
        await page.getByRole('button', { name: 'Save Customer', exact: true }).click();
        await this.admin.settled();
        await expect(this.admin.messages('success')).toContainText('You saved the customer.');
    }
}
