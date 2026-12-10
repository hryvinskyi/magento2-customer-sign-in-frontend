<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Unit\ViewModel;

use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\EnrolmentAdmissionInterface;
use Hryvinskyi\CustomerSignInApi\Api\RecentSignInInterface;
use Hryvinskyi\CustomerSignInApi\Api\SecondStepRequirementInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\SignedInCustomer;
use Hryvinskyi\CustomerSignInFrontend\Model\SignInNotices;
use Hryvinskyi\CustomerSignInFrontend\ViewModel\Security;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\WebsiteInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * The notice of the store's second-step requirement on Sign-in & Security:
 * - it tells a customer who owes a second step on the website of the request that the store requires one;
 * - a customer who owes none is told nothing.
 */
class SecurityTest extends TestCase
{
    private const CUSTOMER_ID = 7;
    private const WEBSITE_ID = 2;

    public function testACustomerWhoOwesASecondStepOnTheWebsiteOfTheRequestIsToldTheStoreRequiresOne(): void
    {
        $requirement = $this->createStub(SecondStepRequirementInterface::class);
        $requirement->method('isOwedBy')->willReturnCallback(
            static fn (int $customerId, int $websiteId): bool =>
                $customerId === self::CUSTOMER_ID && $websiteId === self::WEBSITE_ID
        );

        self::assertSame(
            'Your store requires a second sign-in step for your account. Set one up below to continue.',
            $this->security($requirement)->getSecondStepNotice()
        );
    }

    public function testACustomerWhoOwesNoSecondStepIsToldNothing(): void
    {
        $requirement = $this->createConfiguredStub(
            SecondStepRequirementInterface::class,
            ['covers' => true, 'isOwedBy' => false]
        );

        self::assertNull($this->security($requirement)->getSecondStepNotice());
    }

    /**
     * The view model for the signed-in customer, on the website of the request
     *
     * @param SecondStepRequirementInterface $requirement
     * @return Security
     */
    private function security(SecondStepRequirementInterface $requirement): Security
    {
        $website = $this->createConfiguredStub(WebsiteInterface::class, ['getId' => self::WEBSITE_ID]);

        return new Security(
            $this->createConfiguredStub(SignedInCustomer::class, ['getId' => self::CUSTOMER_ID]),
            $this->createStub(CustomerFactorsInterface::class),
            $this->createStub(RecentSignInInterface::class),
            $this->createStub(UrlInterface::class),
            $this->createStub(FormKey::class),
            $requirement,
            $this->createConfiguredStub(StoreManagerInterface::class, ['getWebsite' => $website]),
            new SignInNotices(),
            $this->createStub(EnrolmentAdmissionInterface::class)
        );
    }
}
