<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Controller\Security;

use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\RemovalActor;
use Hryvinskyi\CustomerSignInFrontend\Model\RefusalMessagesInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\SignedInCustomer;
use Hryvinskyi\CustomerSignInFrontend\Model\SignInNotices;
use Hryvinskyi\CustomerSignInFrontend\Model\StepUpResponderInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Message\ManagerInterface;

/**
 * Removes one of the signed-in customer's sign-in methods, whatever its method, after a recent sign-in
 *
 * A guest is never signed in recently, so the step-up check sends them to sign in. The id of another customer's
 * factor is not found. The recovery codes cannot be removed on their own; the
 * customer reads why.
 */
class Remove implements HttpPostActionInterface
{
    /**
     * The route of the Sign-in & Security page
     */
    private const SECURITY_PAGE = 'customersignin/security';

    /**
     * @param RequestInterface $request
     * @param StepUpResponderInterface $stepUp
     * @param SignedInCustomer $customer
     * @param CustomerFactorsInterface $factors
     * @param FactorEnrolmentInterface $enrolment
     * @param ManagerInterface $messages
     * @param RedirectFactory $redirects
     * @param SignInNotices $notices
     * @param RefusalMessagesInterface $refusals
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly StepUpResponderInterface $stepUp,
        private readonly SignedInCustomer $customer,
        private readonly CustomerFactorsInterface $factors,
        private readonly FactorEnrolmentInterface $enrolment,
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
        $factorId = $this->request->getParam('factor_id');
        if ($customerId !== null) {
            $this->remove($customerId, is_numeric($factorId) ? (int)$factorId : 0);
        }

        return $this->redirects->create()->setPath(self::SECURITY_PAGE);
    }

    /**
     * Remove the factor and tell the customer how it went
     *
     * @param int $customerId
     * @param int $factorId
     * @return void
     */
    private function remove(int $customerId, int $factorId): void
    {
        try {
            $label = $this->factors->get($customerId, $factorId)->getLabel();
            $this->enrolment->remove($customerId, $factorId, RemovalActor::Customer);
            $this->messages->addSuccessMessage((string)$this->notices->removed($label));
        } catch (NoSuchEntityException) {
            $this->messages->addErrorMessage((string)$this->notices->factorNotFound());
        } catch (LocalizedException $failure) {
            $this->refusals->show($failure);
        }
    }
}
