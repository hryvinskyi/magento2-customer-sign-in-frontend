/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { test as base } from '@hryvinskyi/magento2-e2e';
import { CustomerAdminPage } from './customer-admin-page';
import { EmailSignInPages } from './email-sign-in-pages';
import { Mailbox } from './mailbox';
import { SecondStepPage } from './second-step-page';
import { SecurityPage } from './security-page';
import { SignInMethodsPage } from './sign-in-methods-page';
import { SignInPage } from './sign-in-page';
import { newCustomer, SignUpPage } from './sign-up-page';
import type { NewCustomer } from './sign-up-page';

/** The port the development environment's mail catcher answers on, beside the shop's own address. */
const MAIL_CATCHER_PORT = '8026';

interface SignInFixtures {
    /** The "Create New Customer Account" form. */
    signUp: SignUpPage;
    /** Registers a customer under a fresh address and signs the browser out again: a guest who holds an account. */
    registered: (label: string) => Promise<NewCustomer>;
    /** The sign-in page. */
    signIn: SignInPage;
    /** The email code's start, code and link pages. */
    emailSignIn: EmailSignInPages;
    /** My Account › Sign-in & Security. */
    security: SecurityPage;
    /** The page a password sign-in waits on for a second step. */
    secondStep: SecondStepPage;
    /** The admin's customer grid and customer pages; only a test tagged `@admin` may use it. */
    customers: CustomerAdminPage;
    /** The admin's Sign-in Methods configuration; only a test tagged `@admin` may use it. */
    methods: SignInMethodsPage;
    /**
     * The shop's outgoing mail in the development environment's mail catcher, read from the shop's own host on its
     * port; `E2E_MAILBOX_URL` names another address.
     */
    mailbox: Mailbox;
}

/** The package's `test`, with the pages and the mailbox a test of the sign-in methods works with. */
export const test = base.extend<SignInFixtures>({
    signUp: async ({ storefront }, use) => {
        await use(new SignUpPage(storefront));
    },
    registered: async ({ signUp, signIn }, use) => {
        await use(async (label: string) => {
            const customer = newCustomer(label);

            await signUp.register(customer);
            await signIn.signOut();

            return customer;
        });
    },
    signIn: async ({ storefront }, use) => {
        await use(new SignInPage(storefront));
    },
    emailSignIn: async ({ storefront }, use) => {
        await use(new EmailSignInPages(storefront));
    },
    security: async ({ storefront }, use) => {
        await use(new SecurityPage(storefront));
    },
    secondStep: async ({ storefront }, use) => {
        await use(new SecondStepPage(storefront));
    },
    customers: async ({ admin }, use) => {
        await use(new CustomerAdminPage(admin));
    },
    methods: async ({ admin }, use) => {
        await use(new SignInMethodsPage(admin));
    },
    mailbox: async ({ request, environment, storefront }, use) => {
        const named = environment.variable('E2E_MAILBOX_URL');
        const shop = new URL(storefront.baseUrl);

        await use(new Mailbox(request, named ?? `${shop.protocol}//${shop.hostname}:${MAIL_CATCHER_PORT}`));
    },
});
