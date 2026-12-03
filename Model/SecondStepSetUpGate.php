<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

use Hryvinskyi\CustomerSignInApi\Api\SecondStepRequirementInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Holds back a signed-in customer who owes a second step on the website of the request
 *
 * The checks run cheapest first: nobody signed in, a request that is never held back, an exemption, and only then the
 * requirement, so a guest costs no check of it.
 *
 * A request is never held back when an item of the open list equals its full action name (`route_controller_action`),
 * or names its route or its route and controller: the full action name starts with the item followed by `_`. The
 * framework's request contract exposes neither the route nor the full action name, so the HTTP request the router
 * filled is read.
 */
class SecondStepSetUpGate implements SecondStepSetUpGateInterface
{
    /**
     * Sign-in & Security
     */
    private const SET_UP_ROUTE = 'customersignin/security';

    /**
     * @var list<string>
     */
    private array $openRequests = [];

    /**
     * @var list<SetUpExemptionInterface>
     */
    private array $exemptions = [];

    /**
     * @param SignedInCustomer $customer
     * @param SecondStepRequirementInterface $requirement
     * @param StoreManagerInterface $stores
     * @param HttpRequest $request
     * @param UrlInterface $urls
     * @param array<mixed> $openRequests Requests never held back: full action names, routes, or route and controller
     * @param array<mixed> $exemptions Reasons a signed-in session is not held back
     * @throws \InvalidArgumentException When a contribution cannot be trusted
     */
    public function __construct(
        private readonly SignedInCustomer $customer,
        private readonly SecondStepRequirementInterface $requirement,
        private readonly StoreManagerInterface $stores,
        private readonly HttpRequest $request,
        private readonly UrlInterface $urls,
        array $openRequests = [],
        array $exemptions = []
    ) {
        foreach ($openRequests as $key => $openRequest) {
            if (!is_string($openRequest) || $openRequest === '') {
                throw new \InvalidArgumentException(sprintf(
                    'The open request contributed as "%s" is not a full action name or a route.',
                    (string) $key
                ));
            }
            $this->openRequests[] = $openRequest;
        }
        foreach ($exemptions as $key => $exemption) {
            if (!$exemption instanceof SetUpExemptionInterface) {
                throw new \InvalidArgumentException(sprintf(
                    'The exemption contributed as "%s" does not implement %s.',
                    (string) $key,
                    SetUpExemptionInterface::class
                ));
            }
            $this->exemptions[] = $exemption;
        }
    }

    /**
     * @inheritDoc
     */
    public function mustSetUpFirst(): bool
    {
        $customerId = $this->customer->getId();
        if ($customerId === null) {
            return false;
        }
        if ($this->isOpen($this->request->getFullActionName())) {
            return false;
        }
        foreach ($this->exemptions as $exemption) {
            if ($exemption->applies()) {
                return false;
            }
        }

        return $this->requirement->isOwedBy($customerId, (int) $this->stores->getWebsite()->getId());
    }

    /**
     * @inheritDoc
     */
    public function setUpUrl(): string
    {
        return $this->urls->getUrl(self::SET_UP_ROUTE);
    }

    /**
     * Whether an item of the open list names the request
     *
     * @param string $fullActionName
     * @return bool
     */
    private function isOpen(string $fullActionName): bool
    {
        foreach ($this->openRequests as $openRequest) {
            if ($fullActionName === $openRequest || str_starts_with($fullActionName, $openRequest . '_')) {
                return true;
            }
        }

        return false;
    }
}
