<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Unit\Model;

use Hryvinskyi\CustomerSignInFrontend\Model\PlatformSignInDestination;
use Hryvinskyi\CustomerSignInFrontend\Test\Unit\Fake\CustomerSessionFake;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Url\Decoder;
use Magento\Framework\Url\HostChecker;
use Magento\Framework\Url\ScopeInterface;
use Magento\Framework\Url\ScopeResolverInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\Validator\Url as UrlValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Where a sign-in that waits for its second step was going, kept for when the second step is done:
 * - the sign-in form goes where the platform's form goes: the page in its redirect cookie, else the page its
 *   `referer` parameter names, both only when the store does not send customers to My Account after signing in;
 *   never back to the page the form was posted from;
 * - the sign-in pop-up goes where the platform's pop-up goes: the page in its redirect cookie under the same setting,
 *   else back to the page it was opened on;
 * - only an absolute address of this store is kept;
 * - a page the session already keeps for after signing in is replaced only by the page of the redirect cookie, which
 *   the platform puts before every other.
 */
class PlatformSignInDestinationTest extends TestCase
{
    private const STORE = 'https://shop.test/';
    private const CHECKOUT = 'https://shop.test/checkout/';
    private const CART = 'https://shop.test/checkout/cart/';
    private const SIGN_IN_PAGE = 'https://shop.test/customer/account/login/';
    private const FOREIGN = 'https://elsewhere.test/checkout/';
    private const WISHLIST = 'https://shop.test/wishlist/';

    /**
     * Each place a destination comes from, the order between them, the setting that turns two of them off, and
     * each address that is refused
     *
     * @return array<string, array{
     *     entry: 'form'|'pop-up',
     *     toMyAccount: bool,
     *     referer: string|null,
     *     cookie: string|null,
     *     page: string|null,
     *     kept: string|null,
     *     expected: string|null
     * }>
     */
    public static function signIns(): array
    {
        return [
            'the form keeps the page its referer parameter names' => self::row(
                entry: 'form',
                referer: self::CHECKOUT,
                expected: self::CHECKOUT,
            ),
            'the form keeps the page behind the logout notice its referer names, without the notice' => self::row(
                entry: 'form',
                referer: 'https://shop.test/customer/account/logoutSuccess/',
                expected: 'https://shop.test/customer/account/',
            ),
            'the form keeps the page of the redirect cookie the browser sent' => self::row(
                entry: 'form',
                cookie: 'form_key=abc; login_redirect=' . rawurlencode(self::CHECKOUT) . '; private_content=1',
                expected: self::CHECKOUT,
            ),
            'the form prefers the redirect cookie to the referer parameter' => self::row(
                entry: 'form',
                referer: self::CART,
                cookie: 'login_redirect=' . rawurlencode(self::CHECKOUT),
                expected: self::CHECKOUT,
            ),
            'the form keeps nothing when the store sends customers to My Account' => self::row(
                entry: 'form',
                toMyAccount: true,
                referer: self::CART,
                cookie: 'login_redirect=' . rawurlencode(self::CHECKOUT),
                expected: null,
            ),
            'the form never goes back to the page it was posted from' => self::row(
                entry: 'form',
                page: self::SIGN_IN_PAGE,
                expected: null,
            ),
            'the pop-up goes back to the page it was opened on, whatever the setting' => self::row(
                entry: 'pop-up',
                toMyAccount: true,
                page: self::CHECKOUT,
                expected: self::CHECKOUT,
            ),
            'the pop-up prefers the redirect cookie to the page it was opened on' => self::row(
                entry: 'pop-up',
                cookie: 'login_redirect=' . rawurlencode(self::CHECKOUT),
                page: self::CART,
                expected: self::CHECKOUT,
            ),
            'a page of another host is refused' => self::row(
                entry: 'pop-up',
                page: self::FOREIGN,
                expected: null,
            ),
            'an address without a host is refused' => self::row(
                entry: 'form',
                referer: '/checkout/',
                expected: null,
            ),
            'the page the pop-up was opened on does not replace a page the session already keeps' => self::row(
                entry: 'pop-up',
                page: self::CHECKOUT,
                kept: self::CART,
                expected: self::CART,
            ),
            'the referer parameter does not replace a page the session already keeps' => self::row(
                entry: 'form',
                referer: self::CART,
                kept: self::WISHLIST,
                expected: self::WISHLIST,
            ),
            'the redirect cookie replaces a page the session already keeps' => self::row(
                entry: 'form',
                cookie: 'login_redirect=' . rawurlencode(self::CHECKOUT),
                kept: self::WISHLIST,
                expected: self::CHECKOUT,
            ),
        ];
    }

    /**
     * One sign-in: how it was sent, what the request carried, and the page kept afterwards
     *
     * @param 'form'|'pop-up' $entry
     * @param string|null $expected
     * @param bool $toMyAccount
     * @param string|null $referer
     * @param string|null $cookie
     * @param string|null $page
     * @param string|null $kept
     * @return array{
     *     entry: 'form'|'pop-up',
     *     toMyAccount: bool,
     *     referer: string|null,
     *     cookie: string|null,
     *     page: string|null,
     *     kept: string|null,
     *     expected: string|null
     * }
     */
    private static function row(
        string $entry,
        ?string $expected,
        bool $toMyAccount = false,
        ?string $referer = null,
        ?string $cookie = null,
        ?string $page = null,
        ?string $kept = null
    ): array {
        return [
            'entry' => $entry,
            'toMyAccount' => $toMyAccount,
            'referer' => $referer,
            'cookie' => $cookie,
            'page' => $page,
            'kept' => $kept,
            'expected' => $expected,
        ];
    }

    /**
     * @param 'form'|'pop-up' $entry
     * @param bool $toMyAccount
     * @param string|null $referer
     * @param string|null $cookie
     * @param string|null $page
     * @param string|null $kept
     * @param string|null $expected
     * @return void
     */
    #[DataProvider('signIns')]
    public function testASignInWaitingForItsSecondStepKeepsWhereThePlatformWouldHaveSentTheCustomer(
        string $entry,
        bool $toMyAccount,
        ?string $referer,
        ?string $cookie,
        ?string $page,
        ?string $kept,
        ?string $expected
    ): void {
        $session = new CustomerSessionFake($kept);
        $destination = $this->destination($session, $toMyAccount, $referer, $cookie, $page);

        if ($entry === 'form') {
            $destination->keepForSignInForm();
        } else {
            $destination->keepForSignInPopUp();
        }

        self::assertSame($expected, $session->beforeAuthUrl);
    }

    public function testTheRedirectCookieAlsoReplacesAPageLeftForAfterSigningIn(): void
    {
        $session = new CustomerSessionFake(self::WISHLIST, self::WISHLIST);

        $this->destination($session, false, null, 'login_redirect=' . rawurlencode(self::CHECKOUT), null)
            ->keepForSignInPopUp();

        self::assertSame(
            ['before' => self::CHECKOUT, 'after' => self::CHECKOUT],
            ['before' => $session->beforeAuthUrl, 'after' => $session->afterAuthUrl]
        );
    }

    /**
     * The destination over a session and a request
     *
     * @param CustomerSessionFake $session
     * @param bool $toMyAccount
     * @param string|null $referer
     * @param string|null $cookie
     * @param string|null $page
     * @return PlatformSignInDestination
     */
    private function destination(
        CustomerSessionFake $session,
        bool $toMyAccount,
        ?string $referer,
        ?string $cookie,
        ?string $page
    ): PlatformSignInDestination {
        return new PlatformSignInDestination(
            $session,
            $this->request($referer, $cookie, $page),
            $this->decoder(),
            $this->hostChecker(),
            new UrlValidator(),
            $this->config($toMyAccount)
        );
    }

    /**
     * A storefront request carrying the referer parameter, the cookies and the page the browser sent
     *
     * @param string|null $referer The address the `referer` parameter names, before the platform's encoding
     * @param string|null $cookie The Cookie header
     * @param string|null $page The Referer header
     * @return Http
     */
    private function request(?string $referer, ?string $cookie, ?string $page): Http
    {
        $request = $this->createMock(Http::class);
        $request->method('getParam')->willReturnCallback(
            static fn (string $name): ?string => $name === 'referer' && $referer !== null
                ? strtr(base64_encode($referer), '+/=', '-_~')
                : null
        );
        $request->method('getHeader')->willReturnCallback(
            static fn (string $name): string|false => match ($name) {
                'Cookie' => $cookie ?? false,
                'Referer' => $page ?? false,
                default => false,
            }
        );

        return $request;
    }

    /**
     * The platform's decoder of an address carried in a parameter
     *
     * @return Decoder
     */
    private function decoder(): Decoder
    {
        $urls = $this->createMock(UrlInterface::class);
        $urls->method('sessionUrlVar')->willReturnArgument(0);

        return new Decoder($urls);
    }

    /**
     * The platform's host check over one store at {@see self::STORE}
     *
     * @return HostChecker
     */
    private function hostChecker(): HostChecker
    {
        $store = $this->createMock(ScopeInterface::class);
        $store->method('getBaseUrl')->willReturn(self::STORE);
        $scopes = $this->createMock(ScopeResolverInterface::class);
        $scopes->method('getScopes')->willReturn([$store]);

        return new HostChecker($scopes);
    }

    /**
     * The store's setting that sends customers to My Account after signing in
     *
     * @param bool $toMyAccount
     * @return ScopeConfigInterface
     */
    private function config(bool $toMyAccount): ScopeConfigInterface
    {
        $config = $this->createMock(ScopeConfigInterface::class);
        $config->method('isSetFlag')->willReturnCallback(
            static fn (string $path): bool => $path === 'customer/startup/redirect_dashboard' && $toMyAccount
        );

        return $config;
    }
}
