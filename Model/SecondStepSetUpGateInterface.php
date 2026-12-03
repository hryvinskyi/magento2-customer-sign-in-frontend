<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

/**
 * Whether the storefront request must send the signed-in customer to Sign-in & Security before it runs
 *
 * A page that needs a signed-in customer asks this before it runs, and sends the customer to the set-up address when
 * the answer is yes.
 *
 * @api
 */
interface SecondStepSetUpGateInterface
{
    /**
     * Whether the request must go to Sign-in & Security first
     *
     * True when a customer is signed in, owes a second step on the website of the request, the request is not one
     * that is never held back (the sign-in suite's own pages, signing out), and no exemption applies.
     *
     * @return bool
     */
    public function mustSetUpFirst(): bool;

    /**
     * The address of Sign-in & Security, where the customer sets up a second step
     *
     * @return string
     */
    public function setUpUrl(): string;
}
