<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Controller\Verify;

use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Discards the sign-in that waits in this session and goes back to the sign-in page
 */
class Cancel implements HttpPostActionInterface
{
    /**
     * @param SignInFlowInterface $flow
     * @param RedirectFactory $redirects
     */
    public function __construct(
        private readonly SignInFlowInterface $flow,
        private readonly RedirectFactory $redirects
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        $this->flow->cancelPending();

        return $this->redirects->create()->setPath('customer/account/login');
    }
}
