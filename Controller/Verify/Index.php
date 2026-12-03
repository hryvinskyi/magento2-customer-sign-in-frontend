<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Controller\Verify;

use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\PageFactory;

/**
 * The second-step page of the sign-in that waits in this session; without one, the sign-in page
 */
class Index implements HttpGetActionInterface
{
    /**
     * @param SignInFlowInterface $flow
     * @param PageFactory $pages
     * @param RedirectFactory $redirects
     */
    public function __construct(
        private readonly SignInFlowInterface $flow,
        private readonly PageFactory $pages,
        private readonly RedirectFactory $redirects
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        if ($this->flow->pending() === null) {
            return $this->redirects->create()->setPath('customer/account/login');
        }

        return $this->pages->create();
    }
}
