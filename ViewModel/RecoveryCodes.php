<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\ViewModel;

use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\RecoveryCodesInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\NewRecoveryCodesFlashInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\SignedInCustomer;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The recovery-codes section of the Sign-in & Security page
 *
 * The section is shown to a customer who has a second step, since the codes come and go with it.
 */
class RecoveryCodes implements ArgumentInterface
{
    /**
     * @param SignedInCustomer $customer
     * @param CustomerFactorsInterface $factors
     * @param RecoveryCodesInterface $codes
     * @param NewRecoveryCodesFlashInterface $newCodes
     */
    public function __construct(
        private readonly SignedInCustomer $customer,
        private readonly CustomerFactorsInterface $factors,
        private readonly RecoveryCodesInterface $codes,
        private readonly NewRecoveryCodesFlashInterface $newCodes
    ) {
    }

    /**
     * Whether the signed-in customer has recovery codes
     *
     * @return bool
     */
    public function isShown(): bool
    {
        $customerId = $this->customer->getId();

        return $customerId !== null && $this->factors->requiresVerification($customerId);
    }

    /**
     * Get how many of the customer's recovery codes are unused
     *
     * @return int
     */
    public function getRemaining(): int
    {
        $customerId = $this->customer->getId();

        return $customerId === null ? 0 : $this->codes->remaining($customerId);
    }

    /**
     * Get the codes created just before this view, once: a later view shows none
     *
     * @return list<string>
     */
    public function takeNewCodes(): array
    {
        return $this->newCodes->take();
    }
}
