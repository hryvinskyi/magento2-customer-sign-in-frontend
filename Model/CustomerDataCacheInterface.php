<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

/**
 * The customer data the browser keeps between pages: the header greeting, the mini cart and the like
 */
interface CustomerDataCacheInterface
{
    /**
     * Make the browser drop the customer data it cached, so the next page loads the current customer's
     *
     * @return void
     */
    public function invalidate(): void;
}
