<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

use Hryvinskyi\CustomerSignInApi\Api\Exception\SignInRefusedException;
use Magento\Framework\Message\ManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Shows a sign-in refusal in its own words, and any other failure as a general sentence that is logged
 */
class RefusalMessages implements RefusalMessagesInterface
{
    /**
     * @param ManagerInterface $messages
     * @param LoggerInterface $logger
     * @param SignInNotices $notices
     */
    public function __construct(
        private readonly ManagerInterface $messages,
        private readonly LoggerInterface $logger,
        private readonly SignInNotices $notices
    ) {
    }

    /**
     * @inheritDoc
     */
    public function show(\Throwable $failure): void
    {
        if ($failure instanceof SignInRefusedException) {
            $this->messages->addErrorMessage($failure->getMessage());

            return;
        }
        $this->logger->error($failure->getMessage(), ['exception' => $failure]);
        $this->messages->addErrorMessage((string)$this->notices->somethingWentWrong());
    }
}
