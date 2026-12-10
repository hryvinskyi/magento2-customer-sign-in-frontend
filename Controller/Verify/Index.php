<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Controller\Verify;

use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\RefusalNoticesInterface;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\View\Result\PageFactory;

/**
 * The second-step page of the sign-in that waits in this session; without one, the sign-in page
 *
 * A waiting sign-in that took too long or used up its entries is told to the visitor on the way to the sign-in page.
 * A session that never had one, or finished or cancelled it, goes there without a message.
 */
class Index implements HttpGetActionInterface
{
    /**
     * @param SignInFlowInterface $flow
     * @param PageFactory $pages
     * @param RedirectFactory $redirects
     * @param ManagerInterface $messages
     * @param RefusalNoticesInterface $refusals
     */
    public function __construct(
        private readonly SignInFlowInterface $flow,
        private readonly PageFactory $pages,
        private readonly RedirectFactory $redirects,
        private readonly ManagerInterface $messages,
        private readonly RefusalNoticesInterface $refusals
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        if ($this->flow->pending() === null) {
            $endedBy = $this->flow->pendingEndedBy();
            if ($endedBy !== null) {
                $this->messages->addErrorMessage((string)$this->refusals->refusal($endedBy));
            }

            return $this->redirects->create()->setPath('customer/account/login');
        }

        return $this->pages->create();
    }
}
