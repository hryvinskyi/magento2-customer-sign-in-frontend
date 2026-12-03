<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

use Magento\Framework\Controller\ResultInterface;

/**
 * Where a customer goes once their session is open
 */
interface AfterSignInDestinationInterface
{
    /**
     * Send the signed-in customer on, as the storefront's sign-in form does
     *
     * @return ResultInterface
     */
    public function redirect(): ResultInterface;

    /**
     * Get the address a page script sends the signed-in customer to
     *
     * @return string
     */
    public function url(): string;
}
