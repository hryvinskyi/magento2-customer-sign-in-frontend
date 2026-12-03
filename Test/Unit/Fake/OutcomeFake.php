<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Unit\Fake;

use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SignInOutcomeKind;

/**
 * An outcome of a sign-in step, as the engine would return it
 */
class OutcomeFake implements SignInOutcomeInterface
{
    /**
     * @param SignInOutcomeKind $kind
     * @param RefusalReason|null $reason
     * @param int|null $attemptsLeft
     */
    public function __construct(
        private readonly SignInOutcomeKind $kind,
        private readonly ?RefusalReason $reason = null,
        private readonly ?int $attemptsLeft = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getKind(): SignInOutcomeKind
    {
        return $this->kind;
    }

    /**
     * @inheritDoc
     */
    public function getRefusalReason(): ?RefusalReason
    {
        return $this->reason;
    }

    /**
     * @inheritDoc
     */
    public function getAttemptsLeft(): ?int
    {
        return $this->attemptsLeft;
    }
}
