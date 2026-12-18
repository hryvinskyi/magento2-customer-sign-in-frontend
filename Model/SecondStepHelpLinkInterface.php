<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

/**
 * Where a customer who can answer the second step in no way they have turns for help, for the current store
 *
 * @api
 */
interface SecondStepHelpLinkInterface
{
    /**
     * Get the link's address
     *
     * @return string|null Null when the store names no place to turn to; the page then offers no help link
     */
    public function getUrl(): ?string;

    /**
     * Get the link's words
     *
     * @return string
     */
    public function getLabel(): string;
}
