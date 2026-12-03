<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model\Result;

use Magento\Framework\Controller\Result\Redirect;

/**
 * A redirect result that tells the address it sends the visitor to
 *
 * It answers a browser as the platform's redirect does; a page script, which cannot follow a redirect, is given the
 * address instead.
 */
class AddressedRedirect extends Redirect
{
    /**
     * Get the address the visitor is sent to, or an empty string when none was set
     *
     * @return string
     */
    public function getTargetUrl(): string
    {
        return (string)$this->url;
    }
}
