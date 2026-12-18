<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

/**
 * The panel of the second-step page the visitor chose for the sign-in that waits in this session
 *
 * The choice belongs to one waiting sign-in: a later sign-in in the same session starts with no choice. It outlives a
 * wrong answer, which sends the visitor back to the page.
 *
 * @api
 */
interface SecondStepPanelChoiceInterface
{
    /**
     * Keep the panel the visitor chose for the waiting sign-in, replacing an earlier choice
     *
     * Does nothing while no sign-in waits.
     *
     * @param string $panel The panel's code
     * @return void
     */
    public function remember(string $panel): void;

    /**
     * Get the panel the visitor chose for the waiting sign-in
     *
     * @return string|null Null while no sign-in waits, or when the visitor chose none for this one
     */
    public function chosen(): ?string;
}
