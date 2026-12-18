<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Unit\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\PendingSignInInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\SessionSecondStepPanelChoice;
use Magento\Customer\Model\Session;
use Magento\Customer\Model\Session\Storage;
use PHPUnit\Framework\TestCase;

/**
 * The panel a visitor chose on the second-step page belongs to one waiting sign-in:
 * - the same waiting sign-in keeps it;
 * - a later sign-in in the same session, by the same customer, starts with none;
 * - with no waiting sign-in nothing is kept and nothing is chosen.
 */
class SessionSecondStepPanelChoiceTest extends TestCase
{
    private const CUSTOMER_ID = 7;

    /**
     * @var Storage The customer session's data, with its own data methods and no store to read
     */
    private Storage $storage;

    protected function setUp(): void
    {
        $this->storage = $this->getMockBuilder(Storage::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
    }

    public function testTheWaitingSignInKeepsTheChosenPanel(): void
    {
        $signIn = $this->signInStartedAt('2026-12-18 10:00:00');

        $this->choice($signIn)->remember('recovery');

        self::assertSame('recovery', $this->choice($signIn)->chosen());
    }

    public function testALaterSignInStartsWithNoChosenPanel(): void
    {
        $this->choice($this->signInStartedAt('2026-12-18 10:00:00'))->remember('recovery');

        self::assertNull($this->choice($this->signInStartedAt('2026-12-18 10:05:00'))->chosen());
    }

    public function testWithNoWaitingSignInNothingIsKeptOrChosen(): void
    {
        $this->choice(null)->remember('recovery');

        self::assertNull($this->choice(null)->chosen());
        self::assertNull(
            $this->choice($this->signInStartedAt('2026-12-18 10:00:00'))->chosen(),
            'A choice made with no waiting sign-in reaches none that starts later'
        );
    }

    /**
     * The choice over this test's session data, for the sign-in that waits
     *
     * @param PendingSignInInterface|null $pending
     * @return SessionSecondStepPanelChoice
     */
    private function choice(?PendingSignInInterface $pending): SessionSecondStepPanelChoice
    {
        return new SessionSecondStepPanelChoice(
            $this->createStub(Session::class),
            $this->storage,
            $this->createConfiguredStub(SignInFlowInterface::class, ['pending' => $pending])
        );
    }

    /**
     * A sign-in of the test's customer that waits since the given moment
     *
     * @param string $startedAt
     * @return PendingSignInInterface
     */
    private function signInStartedAt(string $startedAt): PendingSignInInterface
    {
        return $this->createConfiguredStub(PendingSignInInterface::class, [
            'getCustomerId' => self::CUSTOMER_ID,
            'getStartedAt' => new \DateTimeImmutable($startedAt),
        ]);
    }
}
