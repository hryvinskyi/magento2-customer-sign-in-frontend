<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Integration\Controller;

use Hryvinskyi\CustomerSignInApi\Api\SignInOutcomeKind;
use Hryvinskyi\CustomerSignInFrontend\Model\OutcomeResponderInterface;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\StorefrontTestCase;
use Hryvinskyi\CustomerSignInFrontend\Test\Unit\Fake\OutcomeFake;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Url\EncoderInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * A customer who finishes signing in with a second step goes where the platform's sign-in would have sent them
 * without one:
 * - from the sign-in pop-up, back to the page the pop-up was opened on;
 * - from the sign-in form, to the page its `referer` parameter names, when the store lets customers stay on the page
 *   they signed in from;
 * - when a page script finishes the sign-in, its answer names that same page, which is then no longer kept, as after
 *   the form's answer.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class DestinationAfterSecondStepTest extends StorefrontTestCase
{
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAPopUpSignInFromCheckoutReturnsToCheckoutAfterTheSecondStep(): void
    {
        $code = $this->recoveryCodeOfACustomerWithASecondStep();
        $checkout = Container::get(UrlInterface::class)->getUrl('checkout');

        $this->postJsonFromScript(
            'customer/ajax/login',
            ['username' => Container::fixtureEmail('customer'), 'password' => self::PASSWORD],
            $checkout
        );
        $this->nextRequest();
        $this->post('customersignin/recovery/verify', ['code' => $code]);

        self::assertSame(Container::fixtureId('customer'), $this->signedInCustomerId());
        self::assertSame($checkout, $this->location());
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    #[Config('customer/startup/redirect_dashboard', '0', ScopeInterface::SCOPE_WEBSITE, 'base')]
    public function testAFormSignInReturnsToThePageItsRefererNamesAfterTheSecondStep(): void
    {
        $code = $this->recoveryCodeOfACustomerWithASecondStep();
        $cart = Container::get(UrlInterface::class)->getUrl('checkout/cart');

        $this->post('customer/account/loginPost', [
            'login' => ['username' => Container::fixtureEmail('customer'), 'password' => self::PASSWORD],
            'referer' => Container::get(EncoderInterface::class)->encode($cart),
        ]);
        $this->nextRequest();
        $this->post('customersignin/recovery/verify', ['code' => $code]);

        self::assertSame(Container::fixtureId('customer'), $this->signedInCustomerId());
        self::assertSame($cart, $this->location());
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAScriptThatFinishesAPopUpSignInFromCheckoutIsSentBackToCheckout(): void
    {
        $customerId = Container::fixtureId('customer');
        $this->enrolSecondStep($customerId);
        $checkout = Container::get(UrlInterface::class)->getUrl('checkout');
        $this->postJsonFromScript(
            'customer/ajax/login',
            ['username' => Container::fixtureEmail('customer'), 'password' => self::PASSWORD],
            $checkout
        );
        $this->nextRequest();
        $this->session()->loginById($customerId);

        $answer = Container::get(OutcomeResponderInterface::class)
            ->respondJson(new OutcomeFake(SignInOutcomeKind::SignedIn));
        $answer->renderResult($this->httpResponse());

        self::assertSame(['ok' => true, 'redirectUrl' => $checkout], json_decode($this->body(), true));
        self::assertNull($this->session()->getData('before_auth_url'), 'The page is no longer kept');
    }

    /**
     * Give the fixture customer a second step and get one of their recovery codes
     *
     * @return string
     */
    private function recoveryCodeOfACustomerWithASecondStep(): string
    {
        $code = ($this->enrolSecondStep(Container::fixtureId('customer'))->getRecoveryCodes() ?? [])[0] ?? '';
        self::assertNotSame('', $code, 'Enrolling the first factor hands out recovery codes');

        return $code;
    }
}
