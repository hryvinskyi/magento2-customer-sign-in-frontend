<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Unit\Model;

use Hryvinskyi\CustomerSignInApi\Api\Exception\SignInRefusedException;
use Hryvinskyi\CustomerSignInFrontend\Model\RefusalMessages;
use Hryvinskyi\CustomerSignInFrontend\Model\SignInNotices;
use Hryvinskyi\CustomerSignInFrontend\Test\Unit\Fake\RecordingLogger;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Message\ManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;

/**
 * What a customer reads when a change to their sign-in methods fails:
 * - a refusal written for the customer is shown in its own words;
 * - any other failure is shown as one general sentence, never in its own words, and goes to the log with the
 *   failure, so that a database or framework message never reaches the customer.
 */
class RefusalMessagesTest extends TestCase
{
    /**
     * @var list<string> Error messages shown to the customer
     */
    private array $errors = [];

    /**
     * @var RecordingLogger
     */
    private RecordingLogger $log;

    protected function setUp(): void
    {
        $this->log = new RecordingLogger();
    }

    public function testARefusalWrittenForTheCustomerIsShownInItsOwnWords(): void
    {
        $this->refusalMessages()->show(new SignInRefusedException(__('Give the sign-in method a name.')));

        self::assertSame(['Give the sign-in method a name.'], $this->errors);
    }

    public function testAnyOtherFailureIsShownAsTheGeneralSentenceAndLoggedOnceWithTheFailure(): void
    {
        $failure = new CouldNotSaveException(__('Could not save the factor: SQLSTATE[23000] Duplicate entry'));

        $this->refusalMessages()->show($failure);

        self::assertSame(['Something went wrong. Try again.'], $this->errors);
        self::assertCount(1, $this->log->records);
        self::assertSame(LogLevel::ERROR, $this->log->records[0]['level']);
        self::assertSame($failure, $this->log->records[0]['context']['exception'] ?? null);
    }

    /**
     * The service under test, recording what it shows
     *
     * @return RefusalMessages
     */
    private function refusalMessages(): RefusalMessages
    {
        $messages = $this->createMock(ManagerInterface::class);
        $messages->method('addErrorMessage')->willReturnCallback(
            function (mixed $message) use ($messages): ManagerInterface {
                $this->errors[] = is_scalar($message) || $message instanceof \Stringable ? (string)$message : '';
                return $messages;
            }
        );

        return new RefusalMessages($messages, $this->log, new SignInNotices());
    }
}
