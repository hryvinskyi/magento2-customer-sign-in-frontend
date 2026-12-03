<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

use Magento\Framework\Controller\ResultInterface;

/**
 * Guards a change to a customer's sign-in methods with a recent sign-in
 *
 * Every page that adds or removes a sign-in method, or replaces the recovery codes, asks it first and changes
 * nothing when it answers.
 *
 * @api
 */
interface StepUpResponderInterface
{
    /**
     * Let the change go on, or sign the customer out and send them to sign in again
     *
     * A customer whose session was opened by a sign-in that proved identity within the recent window may change
     * their methods. Anyone else is signed out, told "For your security, sign in again to change your sign-in
     * methods.", and sent to the sign-in page, which brings them back to the Sign-in & Security page afterwards.
     *
     * @return ResultInterface|null Null when the change may go on; otherwise the redirect to answer with
     */
    public function respond(): ?ResultInterface;
}
