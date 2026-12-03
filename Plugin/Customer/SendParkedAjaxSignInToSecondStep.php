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
use Hryvinskyi\CustomerSignInFrontend\Model\SignInNotices;
use Magento\Customer\Controller\Ajax\Login;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\UrlInterface;

/**
 * Sends the sign-in pop-up whose right password was turned into a waiting sign-in to the second-step page
 *
 * The pop-up's script treats an answer without errors as a success and follows its `redirectUrl`, so the answer
 * names the second-step page. That script shows no message of the answer, so the sentence asking for the second step
 * is also kept as a notice the second-step page shows. The page the pop-up would have sent the customer to is kept
 * for when the second step is done.
 */
class SendParkedAjaxSignInToSecondStep
{
    /**
     * @param ParkedSignInInterface $parkedSignIn
     * @param JsonFactory $jsons
     * @param UrlInterface $urls
     * @param SignInNotices $notices
     * @param PlatformSignInDestination $destination
     * @param ManagerInterface $messages
     */
    public function __construct(
        private readonly ParkedSignInInterface $parkedSignIn,
        private readonly JsonFactory $jsons,
        private readonly UrlInterface $urls,
        private readonly SignInNotices $notices,
        private readonly PlatformSignInDestination $destination,
        private readonly ManagerInterface $messages
    ) {
    }

    /**
     * Replace the pop-up's answer when this request parked the sign-in
     *
     * @param Login $subject The pop-up's controller, whose answer is replaced
     * @param mixed $result
     * @return mixed
     */
    public function afterExecute(Login $subject, mixed $result): mixed
    {
        if (!$this->parkedSignIn->isParkedInThisRequest()) {
            return $result;
        }
        $this->destination->keepForSignInPopUp();
        $sentence = (string)$this->notices->finishWithSecondStep();
        $this->messages->addNoticeMessage($sentence);
        $json = $this->jsons->create();
        $json->setData([
            'errors' => false,
            'message' => $sentence,
            'redirectUrl' => $this->urls->getUrl('customersignin/verify'),
        ]);

        return $json;
    }
}
