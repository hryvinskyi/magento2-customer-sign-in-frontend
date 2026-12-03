<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

use Hryvinskyi\CustomerSignInApi\Api\Data\SignInOutcomeInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\ResultInterface;

/**
 * Answers the outcome of a sign-in step for a storefront page or a page script
 *
 * A customer now signed in goes where the platform's sign-in sends them, and the browser drops the customer data it
 * cached as a guest. A sign-in that waits for its second step goes to the second-step page. A refusal is told in a
 * sentence of its own; when the sign-in can no longer go on (no waiting sign-in, expired, no entries left, another
 * website) the visitor goes to the sign-in page, otherwise back to the second-step page.
 *
 * @api
 */
interface OutcomeResponderInterface
{
    /**
     * Answer a form post with a redirect, and a message for a refusal
     *
     * @param SignInOutcomeInterface $outcome
     * @return ResultInterface
     */
    public function respond(SignInOutcomeInterface $outcome): ResultInterface;

    /**
     * Answer a page script with JSON
     *
     * `{ok: true, redirectUrl}` once signed in or when the second step is due; `{ok: false, message}` for a refusal,
     * with `redirectUrl` of the sign-in page when the sign-in can no longer go on. The script shows the message.
     *
     * @param SignInOutcomeInterface $outcome
     * @return Json
     */
    public function respondJson(SignInOutcomeInterface $outcome): Json;
}
