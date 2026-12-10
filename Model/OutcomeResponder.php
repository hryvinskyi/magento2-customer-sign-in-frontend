<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Hryvinskyi\CustomerSignInApi\Api\SignInOutcomeKind;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\UrlInterface;

/**
 * Turns the outcome of a sign-in step into the storefront's answer
 */
class OutcomeResponder implements OutcomeResponderInterface
{
    /**
     * The route of the sign-in page
     */
    private const SIGN_IN_PAGE = 'customer/account/login';

    /**
     * The route of the second-step page
     */
    private const SECOND_STEP_PAGE = 'customersignin/verify';

    /**
     * @param RedirectFactory $redirects
     * @param JsonFactory $jsons
     * @param ManagerInterface $messages
     * @param UrlInterface $urls
     * @param SignInNotices $notices
     * @param CustomerDataCacheInterface $customerData
     * @param AfterSignInDestinationInterface $afterSignIn
     */
    public function __construct(
        private readonly RedirectFactory $redirects,
        private readonly JsonFactory $jsons,
        private readonly ManagerInterface $messages,
        private readonly UrlInterface $urls,
        private readonly SignInNotices $notices,
        private readonly CustomerDataCacheInterface $customerData,
        private readonly AfterSignInDestinationInterface $afterSignIn
    ) {
    }

    /**
     * @inheritDoc
     */
    public function respond(SignInOutcomeInterface $outcome): ResultInterface
    {
        if ($outcome->getKind() === SignInOutcomeKind::SignedIn) {
            $this->customerData->invalidate();
            return $this->afterSignIn->redirect();
        }
        if ($outcome->getKind() === SignInOutcomeKind::VerificationRequired) {
            return $this->redirects->create()->setPath(self::SECOND_STEP_PAGE);
        }
        $reason = $this->reasonOf($outcome);
        $this->messages->addErrorMessage((string)$this->notices->refusal($reason));

        return $this->redirects->create()->setPath($this->nextPage($reason));
    }

    /**
     * @inheritDoc
     */
    public function respondJson(SignInOutcomeInterface $outcome): Json
    {
        if ($outcome->getKind() === SignInOutcomeKind::SignedIn) {
            $this->customerData->invalidate();
            return $this->json(['ok' => true, 'redirectUrl' => $this->afterSignIn->url()]);
        }
        if ($outcome->getKind() === SignInOutcomeKind::VerificationRequired) {
            return $this->json(['ok' => true, 'redirectUrl' => $this->urls->getUrl(self::SECOND_STEP_PAGE)]);
        }
        $reason = $this->reasonOf($outcome);
        $answer = ['ok' => false, 'message' => (string)$this->notices->refusal($reason)];
        if ($this->nextPage($reason) === self::SIGN_IN_PAGE) {
            $answer['redirectUrl'] = $this->urls->getUrl(self::SIGN_IN_PAGE);
        }

        return $this->json($answer);
    }

    /**
     * The reason of a refused outcome
     *
     * A refused outcome always carries one; an outcome without it is answered as a sign-in that no longer exists.
     *
     * @param SignInOutcomeInterface $outcome
     * @return RefusalReason
     */
    private function reasonOf(SignInOutcomeInterface $outcome): RefusalReason
    {
        return $outcome->getRefusalReason() ?? RefusalReason::NoPending;
    }

    /**
     * Where a refused visitor goes: the sign-in page when the sign-in can no longer go on, else the second step
     *
     * @param RefusalReason $reason
     * @return string The route
     */
    private function nextPage(RefusalReason $reason): string
    {
        return match ($reason) {
            RefusalReason::NoPending,
            RefusalReason::Expired,
            RefusalReason::AttemptsExhausted,
            RefusalReason::WrongWebsite => self::SIGN_IN_PAGE,
            RefusalReason::NotYours,
            RefusalReason::MethodNotAllowed,
            RefusalReason::WrongCode,
            RefusalReason::TooManyFailures,
            RefusalReason::NetworkLimited => self::SECOND_STEP_PAGE,
        };
    }

    /**
     * A JSON answer carrying the data
     *
     * @param array<string,bool|string> $data
     * @return Json
     */
    private function json(array $data): Json
    {
        $json = $this->jsons->create();
        $json->setData($data);

        return $json;
    }
}
