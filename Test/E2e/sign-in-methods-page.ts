/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect } from '@hryvinskyi/magento2-e2e';
import type { Admin, Locator } from '@hryvinskyi/magento2-e2e';

/** The ids of the General group's requirement fields on the configuration page. */
const REQUIREMENT = 'customer_sign_in_general_require_second_step';
const REQUIREMENT_GROUPS = 'customer_sign_in_general_require_second_step_groups';

/** The sign-in methods whose "Enable" field a test switches. */
export type MethodGroup = 'email' | 'passkey' | 'totp' | 'sms';

/**
 * Stores › Configuration › Customers › Sign-in Methods, worked through the admin's own page at one website's scope.
 *
 * A group's "Enable" field is set by taking its "Use Default" tick away and choosing a value, and put back by ticking
 * "Use Default" again, which removes the website's own value: the website reads the default scope as it did before.
 */
export class SignInMethodsPage {
    private readonly admin: Admin;

    constructor(admin: Admin) {
        this.admin = admin;
    }

    /** Opens the section from the configuration's navigation and switches the scope to the shop's first website. */
    async openForWebsite(): Promise<void> {
        const page = this.admin.page;

        await this.admin.openMenuItem('menu-magento-config-system-config');
        await this.admin.settled();

        const link = page.getByRole('link', { name: 'Sign-in Methods' });
        // The navigation draws its tabs open or closed as the admin last left them, and its script may still be
        // setting that up when the page has loaded; the Customers tab is clicked until the link shows.
        await expect(async () => {
            if (!(await link.isVisible())) {
                await page.locator('.admin__page-nav-title', { hasText: 'Customers' }).click();
            }
            await expect(link).toBeVisible({ timeout: 1_500 });
        }).toPass();
        await this.admin.follow(link);
        await this.admin.settled();

        // The scope switcher opens its list from a script that may not have bound yet; it is pressed until the list
        // shows the website.
        const website = page.locator('.store-switcher a[data-role="website-id"]').first();
        await expect(async () => {
            if (!(await website.isVisible())) {
                await page.locator('#store-change-button').click();
            }
            await expect(website).toBeVisible({ timeout: 1_500 });
        }).toPass();
        await website.click();
        await page.locator('.modal-popup._show .action-accept').click();
        await expect(page).toHaveURL(/\/website\/\d+\//);
        await this.admin.settled();
    }

    /** The "Enable" select of a group, the group opened first when the page shows it closed. */
    private async enableField(group: MethodGroup): Promise<{ select: Locator; inherit: Locator }> {
        const page = this.admin.page;
        const select = page.locator(`#customer_sign_in_${group}_enabled`);
        const head = page.locator(`#customer_sign_in_${group}-head`);

        await expect(async () => {
            if (!(await select.isVisible())) {
                await head.click();
            }
            await expect(select).toBeVisible({ timeout: 1_500 });
        }).toPass();

        return { select, inherit: page.locator(`#customer_sign_in_${group}_enabled_inherit`) };
    }

    /** Gives the group's "Enable" field the website's own value, and saves. */
    async setEnabled(group: MethodGroup, enabled: boolean): Promise<void> {
        const { select, inherit } = await this.enableField(group);

        await inherit.uncheck();
        await select.selectOption(enabled ? '1' : '0');
        await this.save();
    }

    /** Takes the website's own value of the group's "Enable" field away, so it reads the default scope, and saves. */
    async useDefault(group: MethodGroup): Promise<void> {
        const { inherit } = await this.enableField(group);

        await inherit.check();
        await this.save();
    }

    /**
     * Switches "Require a Second Step" on for the website and chooses the customer groups of the given names, and
     * saves. The website's own values replace the default scope's until `stopRequiringSecondStep` takes them away.
     */
    async requireSecondStepFor(groupNames: readonly string[]): Promise<void> {
        const page = this.admin.page;
        const { select, inherit } = await this.requirementField();

        await inherit.uncheck();
        await select.selectOption('1');

        // The groups field shows once the requirement is on.
        const groups = page.locator(`#${REQUIREMENT_GROUPS}`);
        await expect(groups).toBeVisible();
        await page.locator(`#${REQUIREMENT_GROUPS}_inherit`).uncheck();
        await groups.selectOption(groupNames.map(label => ({ label })));
        await this.save();
    }

    /**
     * Takes the website's own values of both requirement fields away, so the website reads the default scope, and
     * saves. The groups field is hidden, and so left out of the form, once the requirement is inherited again, which
     * would store an empty value of its own for it; its own value is taken away in a save of its own, while it shows.
     */
    async stopRequiringSecondStep(): Promise<void> {
        const { inherit } = await this.requirementField();

        await this.admin.page.locator(`#${REQUIREMENT_GROUPS}_inherit`).check();
        await this.save();

        await inherit.check();
        await this.save();
    }

    /** The "Require a Second Step" select of the General group, the group opened first when the page shows it closed. */
    private async requirementField(): Promise<{ select: Locator; inherit: Locator }> {
        const page = this.admin.page;
        const select = page.locator(`#${REQUIREMENT}`);
        const head = page.locator('#customer_sign_in_general-head');

        await expect(async () => {
            if (!(await select.isVisible())) {
                await head.click();
            }
            await expect(select).toBeVisible({ timeout: 1_500 });
        }).toPass();

        return { select, inherit: page.locator(`#${REQUIREMENT}_inherit`) };
    }

    private async save(): Promise<void> {
        await this.admin.page.getByRole('button', { name: 'Save Config' }).click();
        await this.admin.settled();
        await expect(this.admin.messages('success')).toContainText('You saved the configuration.');
    }
}
