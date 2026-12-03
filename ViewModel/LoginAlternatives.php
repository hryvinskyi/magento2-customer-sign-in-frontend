<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\ViewModel;

use Magento\Framework\Serialize\Serializer\JsonHexTag;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The sign-in page's section of other ways to sign in: the `x-magento-init` JSON that starts its widget
 *
 * The config names where the platform's sign-in form keeps its sign-in button and forgotten-password link; nothing of
 * the visitor, so the sign-in page stays cacheable. Tags in the JSON are hex-escaped, so a value cannot end the
 * script element.
 */
class LoginAlternatives implements ArgumentInterface
{
    /**
     * The widget the section's template starts
     */
    private const COMPONENT = 'Hryvinskyi_CustomerSignInFrontend/js/login-alternatives';

    /**
     * The actions toolbar of the platform's sign-in form, inside the form
     */
    private const TOOLBAR = '.actions-toolbar';

    /**
     * @param JsonHexTag $json
     */
    public function __construct(private readonly JsonHexTag $json)
    {
    }

    /**
     * Get the JSON that starts the section's widget on the element the selector finds
     *
     * @param string $selector
     * @return string
     */
    public function getInitJson(string $selector): string
    {
        return (string)$this->json->serialize([
            $selector => [self::COMPONENT => ['toolbarSelector' => self::TOOLBAR]],
        ]);
    }
}
