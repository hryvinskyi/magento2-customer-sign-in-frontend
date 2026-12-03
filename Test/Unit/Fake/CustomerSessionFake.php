<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Unit\Fake;

use Magento\Customer\Model\Session;

/**
 * A customer session in memory that holds only the addresses the customer goes to once signed in
 *
 * The platform's session is not built: nothing of it but those addresses is read or written.
 */
class CustomerSessionFake extends Session
{
    /**
     * @param string|null $beforeAuthUrl The address kept for after signing in, or null
     * @param string|null $afterAuthUrl The address the platform's redirect left for after signing in, or null
     */
    public function __construct(
        public ?string $beforeAuthUrl = null,
        public ?string $afterAuthUrl = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getData($key = '', $clear = false)
    {
        $url = match ($key) {
            'before_auth_url' => $this->beforeAuthUrl,
            'after_auth_url' => $this->afterAuthUrl,
            default => null,
        };
        if ($clear && $key === 'before_auth_url') {
            $this->beforeAuthUrl = null;
        }
        if ($clear && $key === 'after_auth_url') {
            $this->afterAuthUrl = null;
        }

        return $url;
    }

    /**
     * @inheritDoc
     */
    public function setBeforeAuthUrl($url)
    {
        $this->beforeAuthUrl = $url;

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function setAfterAuthUrl($url)
    {
        $this->afterAuthUrl = $url;

        return $this;
    }
}
