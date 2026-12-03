<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInFrontend\Model\AfterSignInDestinationInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * Sends a signed-in customer to a fixed result and address
 */
class AfterSignInDestinationFake implements AfterSignInDestinationInterface
{
    /**
     * @param ResultInterface $result
     * @param string $url
     */
    public function __construct(
        private readonly ResultInterface $result,
        private readonly string $url
    ) {
    }

    /**
     * @inheritDoc
     */
    public function redirect(): ResultInterface
    {
        return $this->result;
    }

    /**
     * @inheritDoc
     */
    public function url(): string
    {
        return $this->url;
    }
}
