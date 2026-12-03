<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInMethodPoolInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInRole;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Finds a customer's recovery codes among their factors: the factor whose method has the Recovery role
 */
class RecoveryFactor
{
    /**
     * @param SignInMethodPoolInterface $methods
     */
    public function __construct(private readonly SignInMethodPoolInterface $methods)
    {
    }

    /**
     * The recovery codes among the factors, if any
     *
     * @param list<FactorInterface> $factors
     * @return FactorInterface|null
     */
    public function among(array $factors): ?FactorInterface
    {
        foreach ($factors as $factor) {
            if ($this->recovers($factor)) {
                return $factor;
            }
        }

        return null;
    }

    /**
     * Whether the factor's method is a recovery method; a method no module installs is not
     *
     * @param FactorInterface $factor
     * @return bool
     */
    private function recovers(FactorInterface $factor): bool
    {
        try {
            $roles = $this->methods->get($factor->getMethodCode())->getRoles();
        } catch (NoSuchEntityException) {
            return false;
        }

        return in_array(SignInRole::Recovery, $roles, true);
    }
}
