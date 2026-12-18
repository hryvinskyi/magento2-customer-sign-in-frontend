<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The help link the store's settings name, read for the store of the request
 *
 * An address with a scheme is taken as it is when the scheme is `http:`, `https:`, `mailto:` or `tel:`, and shows no
 * link with any other scheme, so a setting cannot make the page run a script; an address without one is a path of the
 * store, such as `contact` or `faq?topic=sign-in`, added to the store's address as it is written.
 */
class ConfiguredSecondStepHelpLink implements SecondStepHelpLinkInterface
{
    /**
     * The setting that holds the link's address
     */
    private const XML_PATH_URL = 'customer_sign_in/second_step_page/help_url';

    /**
     * The setting that holds the link's words
     */
    private const XML_PATH_LABEL = 'customer_sign_in/second_step_page/help_label';

    /**
     * @param ScopeConfigInterface $config
     * @param UrlInterface $urls
     */
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly UrlInterface $urls
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getUrl(): ?string
    {
        $url = $this->text(self::XML_PATH_URL);
        if ($url === '') {
            return null;
        }
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $url) !== 1) {
            return $this->urls->getUrl('', ['_direct' => ltrim($url, '/')]);
        }

        return preg_match('#^(https?://|mailto:|tel:)#i', $url) === 1 ? $url : null;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        $label = $this->text(self::XML_PATH_LABEL);

        return $label !== '' ? $label : (string) __('Contact us');
    }

    /**
     * The trimmed text of a setting of the store, or an empty string when it holds none
     *
     * @param string $path
     * @return string
     */
    private function text(string $path): string
    {
        $value = $this->config->getValue($path, ScopeInterface::SCOPE_STORE);

        return is_string($value) ? trim($value) : '';
    }
}
