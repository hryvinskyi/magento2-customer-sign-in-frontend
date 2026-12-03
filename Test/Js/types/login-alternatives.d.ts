/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/*
 * The type surface of the sign-in page's section of other ways to sign in, under the module id the page's RequireJS
 * loads it by.
 */

declare module 'Hryvinskyi_CustomerSignInFrontend/js/login-alternatives' {
    /** What the template hands the widget: where the sign-in form's actions toolbar is, inside the form */
    export interface SectionConfig {
        readonly toolbarSelector: string;
    }

    /**
     * What `x-magento-init` starts: called with the template's config and the section's root. `mount` does the same;
     * both throw when the config lacks the toolbar's selector.
     */
    export interface LoginAlternatives {
        (config: unknown, root: HTMLElement): void;

        /**
         * Moves the section to right after the actions toolbar of the form that holds it, and from then on shows it
         * while one of its actions (an element with the class `action`) is not hidden. A root the widget was started
         * on before is left as it is; a section whose form has no actions toolbar stays hidden where it was printed.
         */
        mount(config: unknown, root: Element): void;
    }
}
