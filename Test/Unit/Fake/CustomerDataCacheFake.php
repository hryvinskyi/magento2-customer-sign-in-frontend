<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInFrontend\Model\CustomerDataCacheInterface;

/**
 * Counts how often the browser was told to drop the customer data it cached
 */
class CustomerDataCacheFake implements CustomerDataCacheInterface
{
    /**
     * @var int
     */
    public int $invalidated = 0;

    /**
     * @inheritDoc
     */
    public function invalidate(): void
    {
        $this->invalidated++;
    }
}
