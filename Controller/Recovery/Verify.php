<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Controller\Recovery;

use Hryvinskyi\CustomerSignInApi\Api\RecoveryCodesInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\CustomerSignInApi\Api\VerificationGateInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\OutcomeResponderInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\RecoveryFactor;
use Hryvinskyi\CustomerSignInFrontend\Model\SignInNotices;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;

/**
 * Answers the waiting sign-in's second step with one of the customer's recovery codes
 *
 * The verification gate decides; a form sent without a code uses no entry. Without a waiting sign-in that has
 * recovery codes, the second-step page decides where the visitor goes.
 */
class Verify implements HttpPostActionInterface
{
    /**
     * The route of the second-step page
     */
    private const SECOND_STEP_PAGE = 'customersignin/verify';

    /**
     * @param RequestInterface $request
     * @param SignInFlowInterface $flow
     * @param RecoveryFactor $recoveryFactor
     * @param VerificationGateInterface $gate
     * @param RecoveryCodesInterface $codes
     * @param OutcomeResponderInterface $responder
     * @param RedirectFactory $redirects
     * @param ManagerInterface $messages
     * @param SignInNotices $notices
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly SignInFlowInterface $flow,
        private readonly RecoveryFactor $recoveryFactor,
        private readonly VerificationGateInterface $gate,
        private readonly RecoveryCodesInterface $codes,
        private readonly OutcomeResponderInterface $responder,
        private readonly RedirectFactory $redirects,
        private readonly ManagerInterface $messages,
        private readonly SignInNotices $notices
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        $recovery = $this->recoveryFactor->among($this->flow->pending()?->getVerificationFactors() ?? []);
        if ($recovery === null) {
            return $this->redirects->create()->setPath(self::SECOND_STEP_PAGE);
        }
        $code = $this->request->getParam('code');
        $code = is_string($code) ? trim($code) : '';
        if ($code === '') {
            $this->messages->addErrorMessage((string)$this->notices->enterRecoveryCode());
            return $this->redirects->create()->setPath(self::SECOND_STEP_PAGE);
        }
        $customerId = $recovery->getCustomerId();

        return $this->responder->respond($this->gate->verify(
            $recovery->getFactorId(),
            fn (): bool => $this->codes->consume($customerId, $code)
        ));
    }
}
