<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture;

use Hryvinskyi\CustomerSignInApi\Api\Data\FactorInterface;
use Magento\Framework\View\Element\AbstractBlock;

/**
 * A method's part of a page, as a sign-in method module would add one: it lists the labels of the factors of its
 * method that the view model it is given hands it
 */
class FactorLabelsBlock extends AbstractBlock
{
    /**
     * @inheritDoc
     */
    protected function _toHtml()
    {
        $viewModel = $this->getData('view_model');
        if (!is_object($viewModel) || !method_exists($viewModel, 'getFactorsOfMethod')) {
            return '<div class="test-factors">no view model</div>';
        }
        $factors = $viewModel->getFactorsOfMethod(EnforcingTestMethod::CODE);
        $labels = array_map(
            static fn (mixed $factor): string => $factor instanceof FactorInterface ? $factor->getLabel() : '?',
            is_array($factors) ? $factors : []
        );

        return '<div class="test-factors">' . implode('|', $labels) . '</div>';
    }
}
