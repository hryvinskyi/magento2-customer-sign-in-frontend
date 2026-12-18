<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Unit\Model;

use Hryvinskyi\CustomerSignInFrontend\Model\ConfiguredSecondStepHelpLink;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Where the help link under the recovery code form leads:
 * - nowhere, and so it is not shown, while the store names no address;
 * - to a path of the store when the address names no scheme;
 * - to the address itself when its scheme is a web, mail or phone one;
 * - nowhere when its scheme is any other, so that a setting cannot make the page run a script.
 */
class ConfiguredSecondStepHelpLinkTest extends TestCase
{
    /**
     * @param string|null $setting
     * @param string|null $url
     * @return void
     */
    #[DataProvider('addresses')]
    public function testTheLinkLeadsWhereTheSettingSaysWhenItIsSafe(?string $setting, ?string $url): void
    {
        self::assertSame($url, $this->link($setting)->getUrl());
    }

    /**
     * @return array<string, array{string|null, string|null}>
     */
    public static function addresses(): array
    {
        return [
            'no setting' => [null, null],
            'only spaces' => ['   ', null],
            'a path of the store' => ['/contact', 'https://shop.test/contact'],
            'a web address' => ['https://help.test/2fa', 'https://help.test/2fa'],
            'a mail address' => ['mailto:help@shop.test', 'mailto:help@shop.test'],
            'a phone number' => ['tel:+441234567', 'tel:+441234567'],
            'a script' => ['javascript:alert(1)', null],
        ];
    }

    /**
     * The link over a store whose address setting holds the value, and whose URLs live under https://shop.test/
     *
     * @param string|null $setting
     * @return ConfiguredSecondStepHelpLink
     */
    private function link(?string $setting): ConfiguredSecondStepHelpLink
    {
        $urls = $this->createStub(UrlInterface::class);
        $urls->method('getUrl')->willReturnCallback(
            static fn (?string $path = null, ?array $params = null): string => 'https://shop.test/'
                . (is_array($params) && is_string($params['_direct'] ?? null) ? $params['_direct'] : $path . '/')
        );

        return new ConfiguredSecondStepHelpLink(
            $this->createConfiguredStub(ScopeConfigInterface::class, ['getValue' => $setting]),
            $urls
        );
    }
}
