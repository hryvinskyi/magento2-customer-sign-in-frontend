<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Unit\Model;

use Hryvinskyi\CustomerSignInApi\Api\SecondStepRequirementInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\SecondStepSetUpGate;
use Hryvinskyi\CustomerSignInFrontend\Model\SetUpExemptionInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\SignedInCustomer;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\WebsiteInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Whether a request must go to Sign-in & Security before it runs:
 * - only a signed-in customer who owes a second step on the website of the request is held back; a guest is never
 *   held back, and costs no check of the requirement;
 * - a covered customer who has a second step is not held back;
 * - a request the open list names is never held back: an item names one request, or a whole route and every page
 *   under it, and a request that only shares an item's first letters is not one of them;
 * - an exemption that applies lets the request through;
 * - an open request that is not text, or an exemption of another kind, is refused when the gate is built.
 */
class SecondStepSetUpGateTest extends TestCase
{
    private const CUSTOMER_ID = 7;
    private const WEBSITE_ID = 2;
    private const MY_ACCOUNT = 'customer_account_index';
    private const OPEN_REQUESTS = ['customersignin', 'customer_account_logout'];

    public function testAGuestIsNotHeldBackAndCostsNoCheckOfTheRequirement(): void
    {
        $requirement = $this->createMock(SecondStepRequirementInterface::class);
        $requirement->expects(self::never())->method('isOwedBy');
        $requirement->expects(self::never())->method('covers');

        self::assertFalse($this->gate(null, self::MY_ACCOUNT, $requirement)->mustSetUpFirst());
    }

    public function testACustomerWhoOwesASecondStepOnTheWebsiteOfTheRequestIsHeldBack(): void
    {
        self::assertTrue($this->gate(self::CUSTOMER_ID, self::MY_ACCOUNT)->mustSetUpFirst());
    }

    public function testACoveredCustomerWhoHasASecondStepIsNotHeldBack(): void
    {
        $requirement = $this->createConfiguredStub(
            SecondStepRequirementInterface::class,
            ['covers' => true, 'isOwedBy' => false]
        );

        self::assertFalse($this->gate(self::CUSTOMER_ID, self::MY_ACCOUNT, $requirement)->mustSetUpFirst());
    }

    /**
     * @param string $fullActionName
     * @return void
     */
    #[DataProvider('openRequests')]
    public function testARequestTheOpenListNamesIsNotHeldBack(string $fullActionName): void
    {
        self::assertFalse($this->gate(self::CUSTOMER_ID, $fullActionName)->mustSetUpFirst());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function openRequests(): array
    {
        return [
            'a page under a route the list names' => ['customersignin_security_index'],
            'the very request the list names' => ['customer_account_logout'],
        ];
    }

    public function testARequestThatOnlySharesTheFirstLettersOfAnOpenRouteIsHeldBack(): void
    {
        self::assertTrue($this->gate(self::CUSTOMER_ID, 'customersigninx_a_b')->mustSetUpFirst());
    }

    public function testAnExemptionThatAppliesLetsTheRequestThrough(): void
    {
        $exemptions = [$this->exemption(false), $this->exemption(true)];

        self::assertFalse($this->gate(self::CUSTOMER_ID, self::MY_ACCOUNT, null, $exemptions)->mustSetUpFirst());
    }

    public function testAnOpenRequestThatIsNotTextIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->gate(self::CUSTOMER_ID, self::MY_ACCOUNT, null, [], ['logout' => 42]);
    }

    public function testAnExemptionOfAnotherKindIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->gate(self::CUSTOMER_ID, self::MY_ACCOUNT, null, ['other' => new \stdClass()]);
    }

    /**
     * The gate for a request, with a requirement that a customer owes only on the website of the request
     *
     * @param int|null $customerId The signed-in customer, or null for a guest
     * @param string $fullActionName
     * @param SecondStepRequirementInterface|null $requirement
     * @param array<mixed>|null $exemptions One exemption that does not apply when null
     * @param array<mixed> $openRequests
     * @return SecondStepSetUpGate
     */
    private function gate(
        ?int $customerId,
        string $fullActionName,
        ?SecondStepRequirementInterface $requirement = null,
        ?array $exemptions = null,
        array $openRequests = self::OPEN_REQUESTS
    ): SecondStepSetUpGate {
        $customer = $this->createConfiguredStub(SignedInCustomer::class, ['getId' => $customerId]);
        $request = $this->createConfiguredStub(HttpRequest::class, ['getFullActionName' => $fullActionName]);
        $website = $this->createConfiguredStub(WebsiteInterface::class, ['getId' => self::WEBSITE_ID]);
        $stores = $this->createConfiguredStub(StoreManagerInterface::class, ['getWebsite' => $website]);

        return new SecondStepSetUpGate(
            $customer,
            $requirement ?? $this->owedOnTheWebsiteOfTheRequest(),
            $stores,
            $request,
            $this->createStub(UrlInterface::class),
            $openRequests,
            $exemptions ?? [$this->exemption(false)]
        );
    }

    /**
     * A requirement that the signed-in customer owes on the website of the request, and nobody owes elsewhere
     *
     * @return SecondStepRequirementInterface
     */
    private function owedOnTheWebsiteOfTheRequest(): SecondStepRequirementInterface
    {
        $requirement = $this->createStub(SecondStepRequirementInterface::class);
        $requirement->method('covers')->willReturnCallback(
            static fn (int $customerId, int $websiteId): bool =>
                $customerId === self::CUSTOMER_ID && $websiteId === self::WEBSITE_ID
        );
        $requirement->method('isOwedBy')->willReturnCallback(
            static fn (int $customerId, int $websiteId): bool =>
                $customerId === self::CUSTOMER_ID && $websiteId === self::WEBSITE_ID
        );

        return $requirement;
    }

    /**
     * @param bool $applies
     * @return SetUpExemptionInterface
     */
    private function exemption(bool $applies): SetUpExemptionInterface
    {
        return $this->createConfiguredStub(SetUpExemptionInterface::class, ['applies' => $applies]);
    }
}
