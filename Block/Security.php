<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Block;

use Magento\Framework\Phrase;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Template;

/**
 * The Sign-in & Security page, which renders the method sections one by one
 *
 * Each method package places its section in the `sections` container and may give it an `alternative_label`
 * argument: the words that offer the method instead of the first one while the customer sets up their first second
 * step. The page decides how to show each section; the block only renders them, in the container's order, and drops
 * the ones that render nothing (a method switched off for the website).
 */
class Security extends Template
{
    /**
     * The method sections, rendered, in the order the container holds them
     *
     * @return array
     * @phpstan-return list<array{html: string, alternative: string|null}>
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
            if (trim($html) === '') {
                continue;
            }
            $sections[] = ['html' => $html, 'alternative' => $this->alternativeLabel($layout->getBlock($name))];
        }

        return $sections;
    }

    /**
     * The words a section offers its method with, when it gave some
     *
     * @param mixed $section The layout's block of the section, false when the section is a container
     * @return string|null
     */
    private function alternativeLabel(mixed $section): ?string
    {
        if (!$section instanceof AbstractBlock) {
            return null;
        }
        $label = $section->getData('alternative_label');
        if ($label instanceof Phrase) {
            $label = $label->render();
        }

        return is_string($label) && trim($label) !== '' ? $label : null;
    }
}
