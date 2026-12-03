<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Integration\Controller;

use Hryvinskyi\CustomerSignInFrontend\Model\NewRecoveryCodesFlashInterface;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\StorefrontTestCase;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * The Sign-in & Security page of My Account and the changes made from it:
 * - only a signed-in customer sees it;
 * - a change needs a sign-in that proved identity within the window: a customer whose sign-in is older changes
 *   nothing, is signed out and is asked to sign in again, and comes back to the page after signing in;
 * - a customer removes their own factor and is told its name; another customer's factor is not found and stays;
 * - a customer the store's second-step requirement covers keeps their last second-step method and is told why;
 * - new recovery codes are shown once, on a page the full-page cache never stores.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class SecurityPageTest extends StorefrontTestCase
{
    /**
     * A recovery code as the customer reads it
     */
    private const RECOVERY_CODE = '/\b[2-9A-HJKMNP-Z]{5}-[2-9A-HJKMNP-Z]{5}\b/';

    /**
     * The id of the General customer group the platform installs
     */
    private const GENERAL = 1;

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testASessionOpenedLongerAgoThanTheWindowChangesNothingAndSignsTheCustomerOut(): void
    {
        $customerId = Container::fixtureId('customer');
        $factorId = $this->enrolSecondStep($customerId, 'My phone')->getFactor()->getFactorId();
        $this->signedInMinutesAgo($customerId, 16);

        $this->post('customersignin/security/remove', ['factor_id' => (string)$factorId]);

        self::assertContains('My phone', $this->factorLabels($customerId), 'Nothing changes');
        self::assertNull($this->signedInCustomerId(), 'The customer is signed out');
        self::assertStringContainsString('customer/account/login', $this->location());
        self::assertSame(
            ['For your security, sign in again to change your sign-in methods.'],
            $this->messages('notice')
        );
        $afterSignIn = $this->session()->getData('before_auth_url');
        self::assertIsString($afterSignIn, 'After signing in the customer comes back to the page');
        self::assertStringContainsString('customersignin/security', $afterSignIn);
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testARecentlySignedInCustomerRemovesTheirFactorAndIsToldItsName(): void
    {
        $customerId = Container::fixtureId('customer');
        $factorId = $this->enrolSecondStep($customerId, 'My phone')->getFactor()->getFactorId();
        $this->signedInMinutesAgo($customerId, 1);

        $this->post('customersignin/security/remove', ['factor_id' => (string)$factorId]);

        self::assertNotContains('My phone', $this->factorLabels($customerId));
        self::assertSame(['My phone was removed.'], $this->messages('success'));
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
    public function testACustomerTheRequirementCoversKeepsTheirLastSecondStepMethodAndIsToldWhy(): void
    {
        $customerId = Container::fixtureId('customer');
        $factorId = $this->enrolSecondStep($customerId, 'My phone')->getFactor()->getFactorId();
        $this->signedInMinutesAgo($customerId, 1);

        $this->post('customersignin/security/remove', ['factor_id' => (string)$factorId]);

        self::assertContains('My phone', $this->factorLabels($customerId));
        self::assertSame(
            ['Your store requires a second sign-in step. Add another method before you remove this one.'],
            $this->messages('error')
        );
        self::assertStringContainsString('customersignin/security', $this->location());
    }

    #[
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(CustomerFixture::class, as: 'other')
    ]
    public function testAnotherCustomersFactorIsNotFoundAndStays(): void
    {
        $otherId = Container::fixtureId('other');
        $factorId = $this->enrolSecondStep($otherId, 'Their phone')->getFactor()->getFactorId();
        $this->signedInMinutesAgo(Container::fixtureId('customer'), 1);

        $this->post('customersignin/security/remove', ['factor_id' => (string)$factorId]);

        self::assertContains('Their phone', $this->factorLabels($otherId));
        self::assertSame(['This sign-in method was not found.'], $this->messages('error'));
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testNewRecoveryCodesAreShownOnceOnAPageThePageCacheNeverStores(): void
    {
        $customerId = Container::fixtureId('customer');
        $oldCodes = $this->enrolSecondStep($customerId)->getRecoveryCodes() ?? [];
        $this->signedInMinutesAgo($customerId, 1);

        $this->post('customersignin/recovery/regenerate');

        self::assertStringContainsString('customersignin/security', $this->location());

        $this->nextRequest();
        $this->get('customersignin/security');

        $this->assertNotStoredByThePageCache();
        preg_match_all(self::RECOVERY_CODE, $this->body(), $shown);
        self::assertCount(10, array_unique($shown[0]));
        self::assertSame([], array_intersect($oldCodes, $shown[0]), 'The codes shown are the new ones');
        self::assertSame(
            [],
            Container::get(NewRecoveryCodesFlashInterface::class)->take(),
            'The new codes are not kept for a second view'
        );
    }

    public function testAGuestIsSentToSignInFromTheSecurityPage(): void
    {
        $this->get('customersignin/security');

        self::assertStringContainsString('customer/account/login', $this->location());
    }
}
