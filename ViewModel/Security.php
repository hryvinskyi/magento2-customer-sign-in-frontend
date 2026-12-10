<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\ViewModel;

use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\EnrolmentAdmissionInterface;
use Hryvinskyi\CustomerSignInApi\Api\RecentSignInInterface;
use Hryvinskyi\CustomerSignInApi\Api\SecondStepRequirementInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\SignedInCustomer;
use Hryvinskyi\CustomerSignInFrontend\Model\SignInNotices;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The signed-in customer's sign-in methods, for the Sign-in & Security page and the method sections placed on it
 *
 * A method section lists its factors, and removes one by posting `factor_id` and `form_key` to the remove address.
 *
 * @api
 */
class Security implements ArgumentInterface
{
    /**
     * The route that removes one of the customer's factors
     */
    private const REMOVE_ROUTE = 'customersignin/security/remove';

    /**
     * @param SignedInCustomer $customer
     * @param CustomerFactorsInterface $factors
     * @param RecentSignInInterface $recentSignIn
     * @param UrlInterface $urls
     * @param FormKey $formKey
     * @param SecondStepRequirementInterface $requirement
     * @param StoreManagerInterface $stores
     * @param SignInNotices $notices
     * @param EnrolmentAdmissionInterface $admissions
     */
    public function __construct(
        private readonly SignedInCustomer $customer,
        private readonly CustomerFactorsInterface $factors,
        private readonly RecentSignInInterface $recentSignIn,
        private readonly UrlInterface $urls,
        private readonly FormKey $formKey,
        private readonly SecondStepRequirementInterface $requirement,
        private readonly StoreManagerInterface $stores,
        private readonly SignInNotices $notices,
        private readonly EnrolmentAdmissionInterface $admissions
    ) {
    }

    /**
     * Get the notice that the store requires a second sign-in step the signed-in customer has not set up yet
     *
     * Read for the website of the request.
     *
     * @return string|null Null while the customer owes no second step, or when nobody is signed in
     */
    public function getSecondStepNotice(): ?string
    {
        $customerId = $this->customer->getId();
        if ($customerId === null
            || !$this->requirement->isOwedBy($customerId, (int) $this->stores->getWebsite()->getId())
        ) {
            return null;
        }

        return (string) $this->notices->secondStepRequired();
    }

    /**
     * Whether the signed-in customer is setting up their first second step
     *
     * True while they have no factor whose method makes a second step due. The page then shows the first method's
     * section and folds each later one behind the words that offer it instead.
     *
     * @return bool False when nobody is signed in
     */
    public function isFirstSetUp(): bool
    {
        $customerId = $this->customer->getId();

        return $customerId !== null && !$this->factors->requiresVerification($customerId);
    }

    /**
     * Get why the signed-in customer may not add a sign-in method now, worded for them
     *
     * While it is not null the page offers no method and shows what lifts the hold instead.
     *
     * @return string|null Null when they may add one, or when nobody is signed in
     */
    public function getSetUpHold(): ?string
    {
        $customerId = $this->customer->getId();
        if ($customerId === null) {
            return null;
        }
        $refusal = $this->admissions->refusal($customerId);

        return $refusal === null ? null : $refusal->render();
    }

    /**
     * Get the signed-in customer's factors of one method
     *
     * @param string $methodCode
     * @return list<FactorInterface> In the order they were enrolled; empty when nobody is signed in
     */
    public function getFactorsOfMethod(string $methodCode): array
    {
        $customerId = $this->customer->getId();
        if ($customerId === null) {
            return [];
        }

        return array_values(array_filter(
            $this->factors->listFor($customerId),
            static fn (FactorInterface $factor): bool => $factor->getMethodCode() === $methodCode
        ));
    }

    /**
     * Whether the customer signed in recently enough to change their sign-in methods without signing in again
     *
     * @return bool
     */
    public function isRecent(): bool
    {
        return $this->recentSignIn->isRecent();
    }

    /**
     * Get the address a factor's remove form posts to
     *
     * @return string
     */
    public function getRemoveUrl(): string
    {
        return $this->urls->getUrl(self::REMOVE_ROUTE);
    }

    /**
     * Get the session's form key, which every form that changes a method posts
     *
     * @return string
     * @throws LocalizedException
     */
    public function getFormKey(): string
    {
        return $this->formKey->getFormKey();
    }
}
