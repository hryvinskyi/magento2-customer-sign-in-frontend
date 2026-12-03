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
 * The sign-in pop-up, which posts the password from a page script and follows the address the answer names:
 * for a customer with a second step it is sent to the second-step page, and no session opens.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class AjaxSignInTest extends StorefrontTestCase
{
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testThePopUpOfACustomerWithASecondStepGoesToTheSecondStepPage(): void
    {
        $this->enrolSecondStep(Container::fixtureId('customer'));

        $this->postJsonFromScript(
            'customer/ajax/login',
            ['username' => Container::fixtureEmail('customer'), 'password' => self::PASSWORD]
        );

        $answer = $this->answer();
        self::assertFalse($answer['errors'] ?? null);
        self::assertSame('Finish signing in with your second step.', $answer['message'] ?? null);
        $redirectUrl = $answer['redirectUrl'] ?? null;
        self::assertIsString($redirectUrl);
        self::assertMatchesRegularExpression('#/customersignin/verify/?$#', $redirectUrl);
        self::assertNull($this->signedInCustomerId());
        self::assertSame(
            ['Finish signing in with your second step.'],
            $this->messages('notice'),
            'The pop-up only follows the address, so the second-step page shows the sentence instead'
        );
    }

    /**
     * The JSON the page script receives
     *
     * @return array<mixed>
     */
    private function answer(): array
    {
        $answer = json_decode($this->body(), true);
        self::assertIsArray($answer, 'The answer is JSON: ' . $this->body());

        return $answer;
    }
}
