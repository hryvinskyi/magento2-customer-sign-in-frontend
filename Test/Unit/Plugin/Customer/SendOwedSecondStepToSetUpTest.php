<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Unit\Plugin\Customer;

use Hryvinskyi\CustomerSignInFrontend\Model\SecondStepSetUpGateInterface;
use Hryvinskyi\CustomerSignInFrontend\Plugin\Customer\SendOwedSecondStepToSetUp;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Response\HttpInterface;
use PHPUnit\Framework\TestCase;

/**
 * What the customer session's check answers a page that needs a signed-in customer:
 * - a visitor the session already refused keeps the session's own answer and its redirect to the sign-in page;
 * - a signed-in customer who must set up a second step first is refused, and the response sends them to
 *   Sign-in & Security;
 * - any other signed-in customer is let through.
 */
class SendOwedSecondStepToSetUpTest extends TestCase
{
    private const SET_UP_URL = 'https://shop.test/customersignin/security/';

    public function testAVisitorTheSessionRefusedKeepsTheRedirectToTheSignInPage(): void
    {
        $response = $this->createMock(HttpInterface::class);
        $response->expects(self::never())->method('setRedirect');

        self::assertFalse($this->plugin(true, $response)->afterAuthenticate($this->session(), false));
    }

    public function testACustomerWhoMustSetUpASecondStepFirstIsRefusedAndSentToSignInAndSecurity(): void
    {
        $response = $this->createMock(HttpInterface::class);
        $response->expects(self::once())->method('setRedirect')->with(self::SET_UP_URL);

        self::assertFalse($this->plugin(true, $response)->afterAuthenticate($this->session(), true));
    }

    public function testACustomerWhoNeedNotSetUpASecondStepFirstIsLetThrough(): void
    {
        $response = $this->createMock(HttpInterface::class);
        $response->expects(self::never())->method('setRedirect');

        self::assertTrue($this->plugin(false, $response)->afterAuthenticate($this->session(), true));
    }

    /**
     * @param bool $mustSetUpFirst What the gate answers
     * @param HttpInterface $response
     * @return SendOwedSecondStepToSetUp
     */
    private function plugin(bool $mustSetUpFirst, HttpInterface $response): SendOwedSecondStepToSetUp
    {
        $gate = $this->createConfiguredStub(
            SecondStepSetUpGateInterface::class,
            ['mustSetUpFirst' => $mustSetUpFirst, 'setUpUrl' => self::SET_UP_URL]
        );

        return new SendOwedSecondStepToSetUp($gate, $response);
    }

    /**
     * @return Session
     */
    private function session(): Session
    {
        return $this->createStub(Session::class);
    }
}
