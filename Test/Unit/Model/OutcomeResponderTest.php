<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Unit\Model;

use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SignInOutcomeKind;
use Hryvinskyi\CustomerSignInFrontend\Model\OutcomeResponder;
use Hryvinskyi\CustomerSignInFrontend\Model\SignInNotices;
use Hryvinskyi\CustomerSignInFrontend\Test\Unit\Fake\AfterSignInDestinationFake;
use Hryvinskyi\CustomerSignInFrontend\Test\Unit\Fake\CustomerDataCacheFake;
use Hryvinskyi\CustomerSignInFrontend\Test\Unit\Fake\OutcomeFake;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What the storefront does with the outcome of a sign-in step:
 * - a customer now signed in goes where the platform's own sign-in sends them, and the browser drops the customer
 *   data it cached as a guest;
 * - a sign-in that waits for a second step goes to the second-step page;
 * - every refusal is told in a sentence of its own; one whose sign-in can no longer go on goes back to the sign-in
 *   page, any other back to the second-step page;
 * - the JSON answer of a script says the same: where to go, and the sentence of a refusal, with no address when the
 *   visitor stays where they are.
 */
class OutcomeResponderTest extends TestCase
{
    private const SIGN_IN_PAGE = 'customer/account/login';
    private const SECOND_STEP_PAGE = 'customersignin/verify';
    private const AFTER_SIGN_IN_URL = 'https://shop.test/customer/account/';

    /**
     * @var list<string> Error messages shown to the visitor
     */
    private array $errors = [];

    /**
     * @var list<string> Paths the redirects were sent to
     */
    private array $paths = [];

    /**
     * @var array<mixed>|null The data the JSON answer carries
     */
    private ?array $json = null;

    /**
     * @var CustomerDataCacheFake
     */
    private CustomerDataCacheFake $customerData;

    /**
     * @var Redirect
     */
    private Redirect $afterSignIn;

    protected function setUp(): void
    {
        $this->customerData = new CustomerDataCacheFake();
        $this->afterSignIn = $this->createMock(Redirect::class);
    }

    /**
     * Every member of the closed set of refusal reasons, with its sentence and where the visitor goes next
     *
     * @return array<string, array{RefusalReason, string, string}>
     */
    public static function refusals(): array
    {
        return [
            'no pending sign-in' => [
                RefusalReason::NoPending,
                'Your sign-in has ended. Sign in again.',
                self::SIGN_IN_PAGE,
            ],
            'expired' => [
                RefusalReason::Expired,
                'Your sign-in took too long and has ended. Sign in again.',
                self::SIGN_IN_PAGE,
            ],
            'another customer\'s factor' => [
                RefusalReason::NotYours,
                'This sign-in method cannot finish this sign-in.',
                self::SECOND_STEP_PAGE,
            ],
            'method not allowed' => [
                RefusalReason::MethodNotAllowed,
                'This sign-in method is not available here.',
                self::SECOND_STEP_PAGE,
            ],
            'wrong code' => [
                RefusalReason::WrongCode,
                'That did not work. Try again.',
                self::SECOND_STEP_PAGE,
            ],
            'attempts exhausted' => [
                RefusalReason::AttemptsExhausted,
                'There were too many wrong entries. Sign in again.',
                self::SIGN_IN_PAGE,
            ],
            'too many failures' => [
                RefusalReason::TooManyFailures,
                'There were too many wrong entries for this account. Try again later.',
                self::SECOND_STEP_PAGE,
            ],
            'wrong website' => [
                RefusalReason::WrongWebsite,
                'This sign-in was started on another website. Sign in again.',
                self::SIGN_IN_PAGE,
            ],
            'too many failures from the network' => [
                RefusalReason::NetworkLimited,
                'Too many failed sign-ins came from your network. Try again later.',
                self::SECOND_STEP_PAGE,
            ],
        ];
    }

    #[DataProvider('refusals')]
    public function testEachRefusalIsToldInItsOwnSentenceAndSendsTheVisitorOn(
        RefusalReason $reason,
        string $sentence,
        string $nextPage
    ): void {
        $this->responder()->respond(new OutcomeFake(SignInOutcomeKind::Refused, $reason, 2));

        self::assertSame([$sentence], $this->errors);
        self::assertSame([$nextPage], $this->paths);
        self::assertSame(0, $this->customerData->invalidated);
    }

    public function testASignedInCustomerGoesWhereThePlatformSendsThemAndDropsTheGuestsCachedData(): void
    {
        $result = $this->responder()->respond(new OutcomeFake(SignInOutcomeKind::SignedIn));

        self::assertSame($this->afterSignIn, $result);
        self::assertSame(1, $this->customerData->invalidated);
        self::assertSame([], $this->errors);
    }

    public function testASignInThatWaitsForASecondStepGoesToTheSecondStepPage(): void
    {
        $this->responder()->respond(new OutcomeFake(SignInOutcomeKind::VerificationRequired, null, 5));

        self::assertSame([self::SECOND_STEP_PAGE], $this->paths);
        self::assertSame([], $this->errors);
        self::assertSame(0, $this->customerData->invalidated);
    }

    public function testTheJsonOfASignedInCustomerSendsThemWhereThePlatformWouldAndDropsTheGuestsCachedData(): void
    {
        $this->responder()->respondJson(new OutcomeFake(SignInOutcomeKind::SignedIn));

        self::assertSame(['ok' => true, 'redirectUrl' => self::AFTER_SIGN_IN_URL], $this->json);
        self::assertSame(1, $this->customerData->invalidated);
    }

    public function testTheJsonOfASignInThatWaitsForASecondStepSendsToTheSecondStepPage(): void
    {
        $this->responder()->respondJson(new OutcomeFake(SignInOutcomeKind::VerificationRequired, null, 5));

        self::assertSame(['ok' => true, 'redirectUrl' => self::url(self::SECOND_STEP_PAGE)], $this->json);
        self::assertSame(0, $this->customerData->invalidated);
    }

    public function testTheJsonOfARefusalThatEndsTheSignInSendsToTheSignInPage(): void
    {
        $this->responder()->respondJson(
            new OutcomeFake(SignInOutcomeKind::Refused, RefusalReason::AttemptsExhausted)
        );

        self::assertSame(
            [
                'ok' => false,
                'message' => 'There were too many wrong entries. Sign in again.',
                'redirectUrl' => self::url(self::SIGN_IN_PAGE),
            ],
            $this->json
        );
        self::assertSame([], $this->errors, 'A script shows the sentence itself');
    }

    public function testTheJsonOfARefusalThatLetsTheVisitorTryAgainKeepsThemWhereTheyAre(): void
    {
        $this->responder()->respondJson(new OutcomeFake(SignInOutcomeKind::Refused, RefusalReason::WrongCode, 3));

        self::assertSame(['ok' => false, 'message' => 'That did not work. Try again.'], $this->json);
    }

    /**
     * The responder over recording stand-ins of the platform's results and messages
     *
     * @return OutcomeResponder
     */
    private function responder(): OutcomeResponder
    {
        $messages = $this->createMock(ManagerInterface::class);
        $messages->method('addErrorMessage')->willReturnCallback(
            function (mixed $message) use ($messages): ManagerInterface {
                $this->errors[] = is_scalar($message) || $message instanceof \Stringable ? (string)$message : '';
                return $messages;
            }
        );

        $redirect = $this->createMock(Redirect::class);
        $redirect->method('setPath')->willReturnCallback(function (string $path) use ($redirect): Redirect {
            $this->paths[] = $path;
            return $redirect;
        });
        $redirects = $this->createMock(RedirectFactory::class);
        $redirects->method('create')->willReturn($redirect);

        $json = $this->createMock(Json::class);
        $json->method('setData')->willReturnCallback(function (mixed $data) use ($json): Json {
            $this->json = is_array($data) ? $data : null;
            return $json;
        });
        $jsons = $this->createMock(JsonFactory::class);
        $jsons->method('create')->willReturn($json);

        $urls = $this->createMock(UrlInterface::class);
        $urls->method('getUrl')->willReturnCallback(
            static fn (?string $path = null): string => self::url((string)$path)
        );

        return new OutcomeResponder(
            $redirects,
            $jsons,
            $messages,
            $urls,
            new SignInNotices(),
            $this->customerData,
            new AfterSignInDestinationFake($this->afterSignIn, self::AFTER_SIGN_IN_URL)
        );
    }

    /**
     * The address the store gives a route path
     *
     * @param string $path
     * @return string
     */
    private static function url(string $path): string
    {
        return 'https://shop.test/' . $path . '/';
    }
}
