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
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * A password sign-in the request did not turn into a waiting sign-in is answered by the platform as before:
 * - a wrong password stays on the sign-in page, even when an earlier sign-in of the session still waits for its
 *   second step;
 * - the sign-in pop-up of a customer without a second step signs them in with the platform's own answer.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class UnparkedSignInTest extends StorefrontTestCase
{
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAWrongPasswordStaysOnTheSignInPageWhileAnEarlierSignInWaits(): void
    {
        $email = Container::fixtureEmail('customer');
        $this->enrolSecondStep(Container::fixtureId('customer'));
        $this->signInWithPassword($email);
        $this->nextRequest();

        $this->signInWithPassword($email, 'not the password');

        self::assertStringContainsString('customer/account/login', $this->location());
        self::assertStringNotContainsString('customersignin', $this->location());
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testThePopUpOfACustomerWithoutASecondStepIsAnsweredByThePlatform(): void
    {
        $this->postJsonFromScript(
            'customer/ajax/login',
            ['username' => Container::fixtureEmail('customer'), 'password' => self::PASSWORD]
        );

        self::assertSame(['errors' => false, 'message' => 'Login successful.'], json_decode($this->body(), true));
        self::assertSame(Container::fixtureId('customer'), $this->signedInCustomerId());
    }
}
