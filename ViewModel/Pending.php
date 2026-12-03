<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\ViewModel;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\RecoveryFactor;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The sign-in that waits for its second step, for the second-step page and the method blocks placed on it
 *
 * @api
 */
class Pending implements ArgumentInterface
{
    /**
     * @param SignInFlowInterface $flow
     * @param RecoveryFactor $recoveryFactor
     */
    public function __construct(
        private readonly SignInFlowInterface $flow,
        private readonly RecoveryFactor $recoveryFactor
    ) {
    }

    /**
     * Get the waiting customer's factors of one method that can answer the second step
     *
     * @param string $methodCode
     * @return list<FactorInterface> In the order they were enrolled; empty when no sign-in waits
     */
    public function getFactorsOfMethod(string $methodCode): array
    {
        return array_values(array_filter(
            $this->factors(),
            static fn (FactorInterface $factor): bool => $factor->getMethodCode() === $methodCode
        ));
    }

    /**
     * Get how many more second-step entries the waiting sign-in allows
     *
     * @return int 0 when no sign-in waits
     */
    public function getAttemptsLeft(): int
    {
        return $this->flow->pending()?->getAttemptsLeft() ?? 0;
    }

    /**
     * Whether an answer of the waiting sign-in did not work, so the attempts left are worth telling
     *
     * @return bool
     */
    public function hasFailedAttempts(): bool
    {
        return ($this->flow->pending()?->getFailedAttempts() ?? 0) > 0;
    }

    /**
     * Whether the waiting customer can finish with one of their recovery codes
     *
     * @return bool
     */
    public function hasRecoveryCodes(): bool
    {
        return $this->recoveryFactor->among($this->factors()) !== null;
    }

    /**
     * The factors that can answer the waiting sign-in's second step
     *
     * @return list<FactorInterface>
     */
    private function factors(): array
    {
        return $this->flow->pending()?->getVerificationFactors() ?? [];
    }
}
