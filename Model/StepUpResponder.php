<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

use Hryvinskyi\CustomerSignInApi\Api\RecentSignInInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\UrlInterface;

/**
 * Signs out a customer whose sign-in is not recent, the way the platform does after a password change
 *
 * The session is closed and a new one started for the notice and the page to come back to; the browser drops the
 * customer data it cached for the customer.
 */
class StepUpResponder implements StepUpResponderInterface
{
    /**
     * The route of the sign-in page
     */
    private const SIGN_IN_PAGE = 'customer/account/login';

    /**
     * The route of the Sign-in & Security page
     */
    private const SECURITY_PAGE = 'customersignin/security';

    /**
     * @param RecentSignInInterface $recentSignIn
     * @param Session $session
     * @param CustomerDataCacheInterface $customerData
     * @param ManagerInterface $messages
     * @param RedirectFactory $redirects
     * @param UrlInterface $urls
     * @param SignInNotices $notices
     */
    public function __construct(
        private readonly RecentSignInInterface $recentSignIn,
        private readonly Session $session,
        private readonly CustomerDataCacheInterface $customerData,
        private readonly ManagerInterface $messages,
        private readonly RedirectFactory $redirects,
        private readonly UrlInterface $urls,
        private readonly SignInNotices $notices
    ) {
    }

    /**
     * @inheritDoc
     */
    public function respond(): ?ResultInterface
    {
        if ($this->recentSignIn->isRecent()) {
            return null;
        }
        $this->session->logout();
        $this->session->start();
        $this->session->setBeforeAuthUrl($this->urls->getUrl(self::SECURITY_PAGE));
        $this->customerData->invalidate();
        $this->messages->addNoticeMessage((string)$this->notices->signInAgainToChangeMethods());

        return $this->redirects->create()->setPath(self::SIGN_IN_PAGE);
    }
}
