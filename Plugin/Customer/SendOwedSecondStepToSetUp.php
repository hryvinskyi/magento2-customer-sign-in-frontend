<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Plugin\Customer;

use Hryvinskyi\CustomerSignInFrontend\Model\SecondStepSetUpGateInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Response\HttpInterface;

/**
 * Sends a signed-in customer who owes the store a second step from every page that needs a signed-in customer to
 * Sign-in & Security
 *
 * The storefront's pages that need a signed-in customer ask the customer session's check before they run, and take a
 * refusal to mean "the response holds a redirect; do not run the page". This plugin refuses such a customer the same
 * way, with a redirect to Sign-in & Security, so the pages need no change of their own. A visitor the session already
 * refused keeps the session's own redirect to the sign-in page.
 *
 * A refusal therefore means either that nobody is signed in or that a signed-in customer must set up a second step
 * first. A page that only stops on a refusal is unaffected. A caller that also does work meant for
 * guests on a refusal does it for this customer too — it may show a "sign in" message, keep the request to repeat it
 * after signing in, or replace the redirect with one of its own.
 */
class SendOwedSecondStepToSetUp
{
    /**
     * @param SecondStepSetUpGateInterface $gate
     * @param HttpInterface $response The response the customer session writes its own redirect to
     */
    public function __construct(
        private readonly SecondStepSetUpGateInterface $gate,
        private readonly HttpInterface $response
    ) {
    }

    /**
     * Refuse a signed-in customer who must set up a second step first, and send them to Sign-in & Security
     *
     * @param Session $subject The customer session whose check is answered
     * @param bool $result Whether the session let the request through
     * @return bool
     */
    public function afterAuthenticate(Session $subject, bool $result): bool
    {
        if (!$result || !$this->gate->mustSetUpFirst()) {
            return $result;
        }
        $this->response->setRedirect($this->gate->setUpUrl());

        return false;
    }
}
