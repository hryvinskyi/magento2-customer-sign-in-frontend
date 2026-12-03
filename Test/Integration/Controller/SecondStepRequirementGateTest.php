<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Integration\Controller;

use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\StorefrontTestCase;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * A store that requires a second sign-in step from the General group, on the storefront:
 * - a signed-in customer who owes one is sent from My Account, and from the account pages of other modules, to
 *   Sign-in & Security, which opens and tells them the store requires a second step;
 * - a covered customer who has a second step opens My Account;
 * - a customer who owes one can still sign out.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class SecondStepRequirementGateTest extends StorefrontTestCase
{
    /**
     * The id of the General customer group the platform installs
     */
    private const GENERAL = 1;

    private const NOTICE = 'Your store requires a second sign-in step for your account. Set one up below to continue.';

    #[
        Config('customer_sign_in/general/require_second_step', 1, ScopeInterface::SCOPE_WEBSITE, 'base'),
        Config(
            'customer_sign_in/general/require_second_step_groups',
            self::GENERAL,
            ScopeInterface::SCOPE_WEBSITE,
            'base'
        ),
        DataFixture(CustomerFixture::class, ['group_id' => self::GENERAL], 'customer')
    ]
    public function testMyAccountSendsACustomerWhoOwesASecondStepToSignInAndSecurityWhichTellsThemWhy(): void
    {
        $this->session()->loginById(Container::fixtureId('customer'));

        $this->get('customer/account');

        self::assertStringContainsString('customersignin/security', $this->location());

        $this->nextRequest();
        $this->get('customersignin/security');

        self::assertSame(200, $this->httpResponse()->getHttpResponseCode());
        self::assertStringContainsString(self::NOTICE, $this->body());
    }

    #[
        Config('customer_sign_in/general/require_second_step', 1, ScopeInterface::SCOPE_WEBSITE, 'base'),
        Config(
            'customer_sign_in/general/require_second_step_groups',
            self::GENERAL,
            ScopeInterface::SCOPE_WEBSITE,
            'base'
        ),
        DataFixture(CustomerFixture::class, ['group_id' => self::GENERAL], 'customer')
    ]
    public function testAnAccountPageOfAnotherModuleSendsACustomerWhoOwesASecondStepToSignInAndSecurity(): void
    {
        $this->session()->loginById(Container::fixtureId('customer'));

        $this->get('sales/order/history');

        self::assertStringContainsString('customersignin/security', $this->location());
    }

    #[
        Config('customer_sign_in/general/require_second_step', 1, ScopeInterface::SCOPE_WEBSITE, 'base'),
        Config(
            'customer_sign_in/general/require_second_step_groups',
            self::GENERAL,
            ScopeInterface::SCOPE_WEBSITE,
            'base'
        ),
        DataFixture(CustomerFixture::class, ['group_id' => self::GENERAL], 'customer')
    ]
    public function testACoveredCustomerWhoHasASecondStepOpensMyAccount(): void
    {
        $customerId = Container::fixtureId('customer');
        $this->enrolSecondStep($customerId);
        $this->session()->loginById($customerId);

        $this->get('customer/account');

        self::assertSame(200, $this->httpResponse()->getHttpResponseCode());
        self::assertSame('', $this->location());
    }

    #[
        Config('customer_sign_in/general/require_second_step', 1, ScopeInterface::SCOPE_WEBSITE, 'base'),
        Config(
            'customer_sign_in/general/require_second_step_groups',
            self::GENERAL,
            ScopeInterface::SCOPE_WEBSITE,
            'base'
        ),
        DataFixture(CustomerFixture::class, ['group_id' => self::GENERAL], 'customer')
    ]
    public function testACustomerWhoOwesASecondStepCanSignOut(): void
    {
        $this->session()->loginById(Container::fixtureId('customer'));

        $this->get('customer/account/logout');

        self::assertNull($this->signedInCustomerId());
        self::assertStringNotContainsString('customersignin/security', $this->location());
    }
}
