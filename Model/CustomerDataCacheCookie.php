<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;

/**
 * Drops the browser's cached customer data the way the platform's own sign-in and sign-out do: by deleting the
 * cookie that versions it, which makes the storefront scripts load every section again
 */
class CustomerDataCacheCookie implements CustomerDataCacheInterface
{
    /**
     * The cookie that holds the version of the customer data the browser cached
     */
    private const VERSION_COOKIE = 'mage-cache-sessid';

    /**
     * @param CookieManagerInterface $cookies
     * @param CookieMetadataFactory $cookieMetadata
     */
    public function __construct(
        private readonly CookieManagerInterface $cookies,
        private readonly CookieMetadataFactory $cookieMetadata
    ) {
    }

    /**
     * @inheritDoc
     */
    public function invalidate(): void
    {
        if (in_array($this->cookies->getCookie(self::VERSION_COOKIE), [null, ''], true)) {
            return;
        }
        $metadata = $this->cookieMetadata->createCookieMetadata();
        $metadata->setPath('/');
        $this->cookies->deleteCookie(self::VERSION_COOKIE, $metadata);
    }
}
