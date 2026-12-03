<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Plugin\Customer;

use Hryvinskyi\CustomerSignInApi\Api\ParkedSignInInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\PlatformSignInDestination;
use Magento\Customer\Controller\Account\LoginPost;
use Magento\Framework\Controller\Result\RedirectFactory;

/**
 * Sends a sign-in form whose right password was turned into a waiting sign-in to the second-step page
 *
 * Only a sign-in this request parked counts: a waiting sign-in left by an earlier request does not turn a wrong
 * password into a redirect to the second step. The page the form would have sent the customer to is kept for when the
 * second step is done.
 */
class SendParkedSignInToSecondStep
{
    /**
     * @param ParkedSignInInterface $parkedSignIn
     * @param RedirectFactory $redirects
     * @param PlatformSignInDestination $destination
     */
    public function __construct(
        private readonly ParkedSignInInterface $parkedSignIn,
        private readonly RedirectFactory $redirects,
        private readonly PlatformSignInDestination $destination
    ) {
    }

    /**
     * Replace the sign-in form's answer when this request parked the sign-in
     *
     * @param LoginPost $subject The sign-in form's controller, whose answer is replaced
     * @param mixed $result
     * @return mixed
     */
    public function afterExecute(LoginPost $subject, mixed $result): mixed
    {
        if (!$this->parkedSignIn->isParkedInThisRequest()) {
            return $result;
        }
        $this->destination->keepForSignInForm();

        return $this->redirects->create()->setPath('customersignin/verify');
    }
}
