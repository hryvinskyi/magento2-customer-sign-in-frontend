<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

/**
 * A reason the store's second-step requirement does not hold the signed-in session back
 *
 * A module adds one to the `exemptions` argument of SecondStepSetUpGate in its etc/frontend/di.xml.
 *
 * @api
 */
interface SetUpExemptionInterface
{
    /**
     * Whether the signed-in session is not the customer acting for themselves, so the requirement does not hold it back
     *
     * @return bool
     */
    public function applies(): bool;
}
