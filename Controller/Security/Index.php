<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Controller\Security;

use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\PageFactory;

/**
 * The Sign-in & Security page of My Account, shown only to a signed-in customer
 *
 * A guest is sent to the sign-in page by the customer session's own check, the one every My Account page makes,
 * and comes back here after signing in.
 */
class Index implements HttpGetActionInterface
{
    /**
     * @param PageFactory $pages
     * @param Session $session
     * @param ResponseInterface $response The response the session's check fills with its redirect
     */
    public function __construct(
        private readonly PageFactory $pages,
        private readonly Session $session,
        private readonly ResponseInterface $response
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface|ResponseInterface
    {
        if (!$this->session->authenticate()) {
            return $this->response;
        }

        return $this->pages->create();
    }
}
