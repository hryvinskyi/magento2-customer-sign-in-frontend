<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

/**
 * Which one of the second-step page's panels the page shows
 */
interface ShownPanelInterface
{
    /**
     * Pick the panel to show: the one the visitor chose, when the page offers it, else the first one the page offers
     *
     * @param list<string> $offered The codes of the panels the page offers, in the page's order
     * @param string|null $chosen The code of the panel the visitor chose, null when they chose none
     * @return string|null Null when the page offers no panel
     */
    public function pick(array $offered, ?string $chosen): ?string;
}
