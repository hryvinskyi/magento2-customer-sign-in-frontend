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
 * The sentence the storefront tells a visitor for each reason a step of their sign-in was refused
 *
 * Every page and page script of the suite words a refusal reason in these sentences, so a visitor reads the same
 * reason the same way wherever they meet it.
 *
 * @api
 */
interface RefusalNoticesInterface
{
    /**
     * Why a step of the sign-in was refused, in the words the visitor reads
     *
     * Each member of the closed set of reasons has a sentence of its own.
     *
     * @param RefusalReason $reason
     * @return Phrase
     */
    public function refusal(RefusalReason $reason): Phrase;
}
