<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Block;

use Magento\Framework\View\Element\Template;

/**
 * The Sign-in & Security page, which renders the method sections one by one
 *
 * Each method package places its section in the `sections` container. The page decides how to show the sections; the
 * block only renders them, in the container's order, and drops the ones that render nothing (a method switched off
 * for the website).
 */
class Security extends Template
{
    /**
     * The method sections, rendered, in the order the container holds them
     *
     * @return list<string>
     */
    public function getSections(): array
    {
        $layout = $this->getLayout();
        $container = $layout->getChildName((string) $this->getNameInLayout(), 'sections');
        if (!is_string($container) || $container === '') {
            return [];
        }

        $sections = [];
        foreach ($layout->getChildNames($container) as $name) {
            if (!is_string($name)) {
                continue;
            }
            $html = $layout->renderElement($name, false);
            if (trim($html) !== '') {
                $sections[] = $html;
            }
        }

        return $sections;
    }
}
