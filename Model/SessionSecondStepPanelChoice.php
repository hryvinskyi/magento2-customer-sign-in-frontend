<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\PendingSignInInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Magento\Customer\Model\Session;
use Magento\Customer\Model\Session\Storage;

/**
 * Keeps the chosen panel in the customer session under a key of this module, with the waiting sign-in it was chosen for
 *
 * A waiting sign-in is told apart from another by its customer and the moment it started.
 */
class SessionSecondStepPanelChoice implements SecondStepPanelChoiceInterface
{
    /**
     * The customer session key that holds the choice
     */
    private const SESSION_KEY = 'hryvinskyi_customer_sign_in_second_step_panel';

    /**
     * @param Session $session Started here, which binds its storage
     * @param Storage $storage The customer session's data: the session writes only through magic methods
     * @param SignInFlowInterface $flow
     */
    public function __construct(
        private readonly Session $session,
        private readonly Storage $storage,
        private readonly SignInFlowInterface $flow
    ) {
    }

    /**
     * @inheritDoc
     */
    public function remember(string $panel): void
    {
        $pending = $this->flow->pending();
        if ($pending === null) {
            return;
        }
        $this->session->start();
        $this->storage->setData(self::SESSION_KEY, ['sign_in' => $this->signInKey($pending), 'panel' => $panel]);
    }

    /**
     * @inheritDoc
     */
    public function chosen(): ?string
    {
        $pending = $this->flow->pending();
        if ($pending === null) {
            return null;
        }
        $this->session->start();
        $kept = $this->storage->getData(self::SESSION_KEY);
        if (!is_array($kept) || ($kept['sign_in'] ?? null) !== $this->signInKey($pending)) {
            return null;
        }
        $panel = $kept['panel'] ?? null;

        return is_string($panel) ? $panel : null;
    }

    /**
     * The key that tells the waiting sign-in apart from any other in this session
     *
     * @param PendingSignInInterface $pending
     * @return string
     */
    private function signInKey(PendingSignInInterface $pending): string
    {
        return $pending->getCustomerId() . '@' . $pending->getStartedAt()->format('U.u');
    }
}
