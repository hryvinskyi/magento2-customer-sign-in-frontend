<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

/**
 * Tells the customer why a change to their sign-in methods, or a step of their sign-in, did not happen
 *
 * Only a refusal written for the customer is shown in its own words. Any other failure is shown as one general
 * sentence and goes to the log, so a database, mail or framework message never reaches the customer.
 *
 * @api
 */
interface RefusalMessagesInterface
{
    /**
     * Show the customer the error message for a failure
     *
     * @param \Throwable $failure
     * @return void
     */
    public function show(\Throwable $failure): void;
}
