<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Unit\Model;

use Hryvinskyi\CustomerSignInFrontend\Model\AccountRedirectDestination;
use Hryvinskyi\CustomerSignInFrontend\Model\Result\AddressedRedirect;
use Magento\Customer\Model\Account\Redirect as AccountRedirect;
use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\TestCase;

/**
 * The address a page script sends a customer to once a sign-in step it finished has opened their session:
 * - the page the platform's own redirect after signing in goes to, the one the sign-in form's answer goes to;
 * - My Account when that redirect names no page, or when it would repeat an earlier request, which a script cannot
 *   follow; that request is then not repeated inside the script's answer.
 */
class AccountRedirectDestinationTest extends TestCase
{
    private const CHECKOUT = 'https://shop.test/checkout/';
    private const MY_ACCOUNT = 'https://shop.test/customer/account/';

    public function testAScriptGoesToThePageThePlatformsRedirectGoesTo(): void
    {
        self::assertSame(self::CHECKOUT, $this->destination($this->redirectTo(self::CHECKOUT))->url());
    }

    public function testAScriptGoesToMyAccountWhenThePlatformsRedirectNamesNoPage(): void
    {
        self::assertSame(self::MY_ACCOUNT, $this->destination($this->redirectTo(null))->url());
    }

    public function testAScriptGoesToMyAccountAndRepeatsNoEarlierRequestThePlatformWouldRepeat(): void
    {
        $forward = $this->createMock(Forward::class);
        $forward->expects(self::never())->method('renderResult');

        self::assertSame(self::MY_ACCOUNT, $this->destination($forward)->url());
    }

    /**
     * The destination over a platform redirect that answers with the result
     *
     * @param ResultInterface $result
     * @return AccountRedirectDestination
     */
    private function destination(ResultInterface $result): AccountRedirectDestination
    {
        $accountRedirect = $this->createMock(AccountRedirect::class);
        $accountRedirect->method('getRedirect')->willReturn($result);
        $urls = $this->createMock(UrlInterface::class);
        $urls->method('getUrl')->willReturnCallback(
            static fn (string $route): string => $route === 'customer/account' ? self::MY_ACCOUNT : 'unexpected'
        );

        return new AccountRedirectDestination($accountRedirect, $urls);
    }

    /**
     * The platform's redirect result, sent to an address or to none
     *
     * @param string|null $url
     * @return AddressedRedirect
     */
    private function redirectTo(?string $url): AddressedRedirect
    {
        $redirect = new AddressedRedirect(
            $this->createMock(RedirectInterface::class),
            $this->createMock(UrlInterface::class)
        );
        if ($url !== null) {
            $redirect->setUrl($url);
        }

        return $redirect;
    }
}
