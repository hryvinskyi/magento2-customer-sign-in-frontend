<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Controller\Recovery;

use Hryvinskyi\CustomerSignInApi\Api\RecoveryCodesInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\NewRecoveryCodesFlashInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\RefusalMessagesInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\SignedInCustomer;
use Hryvinskyi\CustomerSignInFrontend\Model\SignInNotices;
use Hryvinskyi\CustomerSignInFrontend\Model\StepUpResponderInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;

/**
 * Replaces the signed-in customer's recovery codes after a recent sign-in, and shows the new ones once on the
 * Sign-in & Security page
 *
 * A guest is never signed in recently, so the step-up check sends them to sign in.
 */
class Regenerate implements HttpPostActionInterface
{
    /**
     * The route of the Sign-in & Security page
     */
    private const SECURITY_PAGE = 'customersignin/security';

    /**
     * @param StepUpResponderInterface $stepUp
     * @param SignedInCustomer $customer
     * @param RecoveryCodesInterface $codes
     * @param NewRecoveryCodesFlashInterface $newCodes
     * @param ManagerInterface $messages
     * @param RedirectFactory $redirects
     * @param SignInNotices $notices
     * @param RefusalMessagesInterface $refusals
     */
    public function __construct(
        private readonly StepUpResponderInterface $stepUp,
        private readonly SignedInCustomer $customer,
        private readonly RecoveryCodesInterface $codes,
        private readonly NewRecoveryCodesFlashInterface $newCodes,
        private readonly ManagerInterface $messages,
        private readonly RedirectFactory $redirects,
        private readonly SignInNotices $notices,
        private readonly RefusalMessagesInterface $refusals
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        $stepUp = $this->stepUp->respond();
        if ($stepUp !== null) {
            return $stepUp;
        }
        $customerId = $this->customer->getId();
        if ($customerId !== null) {
            $this->regenerate($customerId);
        }

        return $this->redirects->create()->setPath(self::SECURITY_PAGE);
    }

    /**
     * Replace the codes and keep the new ones for the next view
     *
     * @param int $customerId
     * @return void
     */
    private function regenerate(int $customerId): void
    {
        try {
            $this->newCodes->put($this->codes->regenerate($customerId));
            $this->messages->addSuccessMessage((string)$this->notices->recoveryCodesReplaced());
        } catch (LocalizedException $failure) {
            $this->refusals->show($failure);
        }
    }
}
