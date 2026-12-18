<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\ViewModel;

use Hryvinskyi\CustomerSignInFrontend\Model\SecondStepHelpLinkInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The store's help link, handed to a panel of the second-step page as its `help_link` argument
 */
class SecondStepHelp implements ArgumentInterface, SecondStepHelpLinkInterface
{
    /**
     * @param SecondStepHelpLinkInterface $link
     */
    public function __construct(private readonly SecondStepHelpLinkInterface $link)
    {
    }

    /**
     * @inheritDoc
     */
    public function getUrl(): ?string
    {
        return $this->link->getUrl();
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return $this->link->getLabel();
    }
}
