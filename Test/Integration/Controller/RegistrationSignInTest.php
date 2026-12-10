<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Integration\Controller;

use Hryvinskyi\CustomerSignInApi\Api\RecentSignInInterface;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\StorefrontTestCase;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * A customer who just registered, and so just set their password, has proved who they are: the session the
 * registration opens counts as a recent sign-in, and adding the first sign-in method needs no second sign-in
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class RegistrationSignInTest extends StorefrontTestCase
{
    public function testTheSessionARegistrationOpensIsARecentSignIn(): void
    {
        $this->post('customer/account/createPost', [
            'firstname' => 'Ada',
            'lastname' => 'Lovelace',
            'email' => 'ada.registration@example.com',
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
        ]);

        self::assertNotNull($this->signedInCustomerId(), 'The registration signed the customer in.');
        self::assertTrue(Container::get(RecentSignInInterface::class)->isRecent());
    }
}
