<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

/**
 * Shows the chosen panel while the page offers it, else the page's first panel
 */
class ShownPanel implements ShownPanelInterface
{
    /**
     * @inheritDoc
     */
    public function pick(array $offered, ?string $chosen): ?string
    {
        if ($chosen !== null && in_array($chosen, $offered, true)) {
            return $chosen;
        }

        return $offered[0] ?? null;
    }
}
