<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

/**
 * Recovery codes just created, held in the customer's session until the Sign-in & Security page shows them once
 *
 * A page that enrols a factor and gets recovery codes with it puts them here and sends the customer to that page.
 *
 * @api
 */
interface NewRecoveryCodesFlashInterface
{
    /**
     * Keep new recovery codes for the next view of the Sign-in & Security page, replacing any kept before
     *
     * @param list<string> $codes
     * @return void
     */
    public function put(array $codes): void;

    /**
     * Get the kept codes and forget them
     *
     * @return list<string> Empty when none are kept
     */
    public function take(): array;
}
