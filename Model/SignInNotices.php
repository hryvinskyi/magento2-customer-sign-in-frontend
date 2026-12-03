<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

use Hryvinskyi\CustomerSignInApi\Api\RefusalReason;
use Magento\Framework\Phrase;

/**
 * The sentences the storefront's sign-in pages tell a visitor, each translated
 */
class SignInNotices
{
    /**
     * Why a step of the sign-in was refused, in the words the visitor reads
     *
     * Each member of the closed set of reasons has a sentence of its own.
     *
     * @param RefusalReason $reason
     * @return Phrase
     */
    public function refusal(RefusalReason $reason): Phrase
    {
        return match ($reason) {
            RefusalReason::NoPending => __('Your sign-in has ended. Sign in again.'),
            RefusalReason::Expired => __('Your sign-in took too long and has ended. Sign in again.'),
            RefusalReason::NotYours => __('This sign-in method cannot finish this sign-in.'),
            RefusalReason::MethodNotAllowed => __('This sign-in method is not available here.'),
            RefusalReason::WrongCode => __('That did not work. Try again.'),
            RefusalReason::AttemptsExhausted => __('There were too many wrong entries. Sign in again.'),
            RefusalReason::TooManyFailures => __(
                'There were too many wrong entries for this account. Try again later.'
            ),
            RefusalReason::WrongWebsite => __('This sign-in was started on another website. Sign in again.'),
        };
    }

    /**
     * Why a customer whose sign-in is not recent was signed out instead of changing a sign-in method
     *
     * @return Phrase
     */
    public function signInAgainToChangeMethods(): Phrase
    {
        return __('For your security, sign in again to change your sign-in methods.');
    }

    /**
     * Where a right password leads when the account has a second step
     *
     * @return Phrase
     */
    public function finishWithSecondStep(): Phrase
    {
        return __('Finish signing in with your second step.');
    }

    /**
     * That the store requires a second sign-in step of the customer, who has not set one up yet
     *
     * It names no kind of method: which ones the store offers differs from store to store.
     *
     * @return Phrase
     */
    public function secondStepRequired(): Phrase
    {
        return __('Your store requires a second sign-in step for your account. Set one up below to continue.');
    }

    /**
     * That a sign-in method of the customer was removed
     *
     * @param string $label The name of the removed method, as the customer knows it
     * @return Phrase
     */
    public function removed(string $label): Phrase
    {
        return __('%1 was removed.', $label);
    }

    /**
     * That the sign-in method asked for is not one of the customer's
     *
     * @return Phrase
     */
    public function factorNotFound(): Phrase
    {
        return __('This sign-in method was not found.');
    }

    /**
     * That the recovery-code form was sent empty
     *
     * @return Phrase
     */
    public function enterRecoveryCode(): Phrase
    {
        return __('Enter one of your recovery codes.');
    }

    /**
     * That the customer's recovery codes were replaced
     *
     * @return Phrase
     */
    public function recoveryCodesReplaced(): Phrase
    {
        return __('New recovery codes were created. Your earlier codes no longer work.');
    }

    /**
     * That a change failed for a reason the customer is not told, such as a database or mail error
     *
     * @return Phrase
     */
    public function somethingWentWrong(): Phrase
    {
        return __('Something went wrong. Try again.');
    }
}
