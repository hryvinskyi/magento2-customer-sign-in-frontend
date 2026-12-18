<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Integration\Controller;

use Hryvinskyi\CustomerSignIn\Model\ResourceModel\PendingSignInStore;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\SecondStepPanelChoiceInterface;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\StorefrontTestCase;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * The second-step page and its recovery-code form:
 * - a right password of a customer with a second step leads to the second-step page and opens no session;
 * - the second-step page is private to the waiting sign-in and never stored by the full-page cache;
 * - it tells the attempts left only once an answer did not work;
 * - the panel the visitor opens through the page's address stays chosen after an answer that did not work;
 * - one of the customer's recovery codes signs them in once, makes the browser drop the customer data it cached as
 *   a guest, and e-mails the customer; the same code in a later sign-in is refused;
 * - without a waiting sign-in the page sends the visitor to the sign-in page, and cancelling discards the waiting
 *   sign-in;
 * - a waiting sign-in that took too long, or whose entries were used up, sends the visitor to the sign-in page with
 *   the reason.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class SecondStepPageTest extends StorefrontTestCase
{
    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testARecoveryCodeFinishesThePasswordSignInOnceAndTellsTheCustomer(): void
    {
        $customerId = Container::fixtureId('customer');
        $email = Container::fixtureEmail('customer');
        $code = ($this->enrolSecondStep($customerId)->getRecoveryCodes() ?? [])[0] ?? '';
        $this->mails->forget();

        $this->signInWithPassword($email);

        self::assertStringContainsString('customersignin/verify', $this->location());
        self::assertNull($this->signedInCustomerId(), 'A right password alone opens no session');

        $this->nextRequest();
        $this->get('customersignin/verify');

        $this->assertNotStoredByThePageCache();
        self::assertStringContainsString('Two-step verification', $this->body());
        self::assertStringNotContainsString('attempts left', $this->body(), 'No attempt is counted before one fails');

        $this->nextRequest();
        $_COOKIE[self::CUSTOMER_DATA_VERSION_COOKIE] = 'guest';
        $this->post('customersignin/recovery/verify', ['code' => $code]);

        self::assertSame($customerId, $this->signedInCustomerId());
        self::assertArrayNotHasKey(
            self::CUSTOMER_DATA_VERSION_COOKIE,
            $_COOKIE,
            'The browser drops the customer data it cached as a guest'
        );
        self::assertSame(['A recovery code was used to sign in to your account'], $this->mails->subjectsTo($email));

        $this->session()->logout();
        $this->nextRequest();
        $this->signInWithPassword($email);
        $this->nextRequest();
        $this->post('customersignin/recovery/verify', ['code' => $code]);

        self::assertNull($this->signedInCustomerId(), 'A recovery code works once');
        self::assertSame(['That did not work. Try again.'], $this->messages('error'));
        self::assertStringContainsString('customersignin/verify', $this->location());
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAfterAnAnswerThatDidNotWorkThePageTellsTheAttemptsLeft(): void
    {
        $this->enrolSecondStep(Container::fixtureId('customer'));
        $this->signInWithPassword(Container::fixtureEmail('customer'));
        $this->nextRequest();
        $this->post('customersignin/recovery/verify', ['code' => 'WRONG-CODE1']);
        $this->nextRequest();

        $this->get('customersignin/verify');

        self::assertStringContainsString('You have 4 attempts left.', $this->body());
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testThePanelOpenedThroughTheAddressStaysChosenAfterAWrongAnswer(): void
    {
        $this->enrolSecondStep(Container::fixtureId('customer'));
        $this->signInWithPassword(Container::fixtureEmail('customer'));
        $this->nextRequest();
        $this->httpRequest()->setQueryValue('method', 'recovery');
        $this->get('customersignin/verify');
        $this->nextRequest();

        $this->post('customersignin/recovery/verify', ['code' => 'WRONG-CODE1']);

        self::assertStringContainsString('customersignin/verify', $this->location());
        self::assertSame('recovery', Container::get(SecondStepPanelChoiceInterface::class)->chosen());
    }

    public function testWithoutAWaitingSignInTheSecondStepPageSendsTheVisitorToSignIn(): void
    {
        $this->get('customersignin/verify');

        self::assertStringContainsString('customer/account/login', $this->location());
        self::assertSame([], $this->messages('error'), 'No sign-in ended here, so there is nothing to explain');
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testASignInThatTookTooLongIsToldSoOnTheSecondStepPage(): void
    {
        $customerId = Container::fixtureId('customer');
        $this->enrolSecondStep($customerId);
        $this->signInWithPassword(Container::fixtureEmail('customer'));
        $this->startedADayAgo($customerId);
        $this->nextRequest();

        $this->get('customersignin/verify');

        self::assertStringContainsString('customer/account/login', $this->location());
        self::assertSame(['Your sign-in took too long and has ended. Sign in again.'], $this->messages('error'));
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testASignInWhoseEntriesWereUsedUpIsToldSoOnTheSecondStepPage(): void
    {
        $this->enrolSecondStep(Container::fixtureId('customer'));
        $this->signInWithPassword(Container::fixtureEmail('customer'));
        for ($entry = 1; $entry <= 5; $entry++) {
            $this->nextRequest();
            $this->post('customersignin/recovery/verify', ['code' => 'WRONG-CODE' . $entry]);
        }
        $this->nextRequest();

        $this->get('customersignin/verify');

        self::assertStringContainsString('customer/account/login', $this->location());
        self::assertSame(['There were too many wrong entries. Sign in again.'], $this->messages('error'));
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testCancellingDiscardsTheWaitingSignIn(): void
    {
        $this->enrolSecondStep(Container::fixtureId('customer'));
        $this->signInWithPassword(Container::fixtureEmail('customer'));
        $this->nextRequest();

        $this->post('customersignin/verify/cancel');

        self::assertNull(Container::get(SignInFlowInterface::class)->pending());
        self::assertStringContainsString('customer/account/login', $this->location());
    }

    /**
     * Move the start of the customer's waiting sign-in a day back, past any time limit of a second step
     *
     * @param int $customerId
     * @return void
     */
    private function startedADayAgo(int $customerId): void
    {
        $resource = Container::get(ResourceConnection::class);
        $resource->getConnection()->update(
            $resource->getTableName(PendingSignInStore::TABLE),
            ['started_at' => gmdate('Y-m-d H:i:s', time() - 86400)],
            ['customer_id = ?' => $customerId]
        );
    }
}
