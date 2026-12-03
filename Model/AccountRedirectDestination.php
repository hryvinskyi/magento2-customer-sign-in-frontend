<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

use Hryvinskyi\CustomerSignInFrontend\Model\Result\AddressedRedirect;
use Magento\Customer\Model\Account\Redirect as AccountRedirect;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\UrlInterface;

/**
 * Sends a signed-in customer where the platform's sign-in sends them: the page that asked them to sign in, or My
 * Account
 *
 * The form and a page script take the same path through the platform's redirect, which reads and clears the page
 * kept in the customer session the same way for both. The platform's redirect is given a result that tells its
 * address, which a page script receives in place of the redirect. A redirect with no address, or one that would
 * repeat an earlier request, which a script cannot follow, gives a script the address of My Account; that request
 * is then not repeated.
 */
class AccountRedirectDestination implements AfterSignInDestinationInterface
{
    /**
     * The route of My Account
     */
    private const ACCOUNT_PAGE = 'customer/account';

    /**
     * @param AccountRedirect $accountRedirect The platform's redirect, whose redirect results tell their address
     * @param UrlInterface $urls
     */
    public function __construct(
        private readonly AccountRedirect $accountRedirect,
        private readonly UrlInterface $urls
    ) {
    }

    /**
     * @inheritDoc
     */
    public function redirect(): ResultInterface
    {
        return $this->accountRedirect->getRedirect();
    }

    /**
     * @inheritDoc
     */
    public function url(): string
    {
        $result = $this->accountRedirect->getRedirect();
        $url = $result instanceof AddressedRedirect ? $result->getTargetUrl() : '';

        return $url !== '' ? $url : $this->urls->getUrl(self::ACCOUNT_PAGE);
    }
}
