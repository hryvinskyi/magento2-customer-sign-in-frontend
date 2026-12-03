<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Model;

use Magento\Customer\Model\Account\Redirect as AccountRedirect;
use Magento\Customer\Model\Session;
use Magento\Customer\Model\Url as CustomerUrl;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Url\DecoderInterface;
use Magento\Framework\Url\HostChecker;
use Magento\Framework\Validator\Url as UrlValidator;
use Magento\Store\Model\ScopeInterface;

/**
 * Keeps, for a sign-in that waits for its second step, the page the platform's own sign-in would have sent the
 * customer to
 *
 * A sign-in that is turned into a waiting one never reaches the platform's redirect: the sign-in form and the pop-up
 * drop their redirect cookie, and the pop-up's page is never reloaded. The page is kept in the customer session as
 * the address to go to after signing in, which the platform's redirect after the second step reads.
 *
 * - The sign-in form goes to the page of its redirect cookie, else to the page its `referer` parameter names; both
 *   only when the store does not send customers to My Account after signing in. It never goes back to the page it
 *   was posted from.
 * - The pop-up goes to the page of its redirect cookie under the same setting, else back to the page it was opened
 *   on, whatever the setting, as its script reloads that page.
 * - Only an absolute http(s) address on a host of this installation is kept.
 * - The platform sends a customer to the page of the redirect cookie whatever the session keeps, so that page
 *   replaces both addresses the session may keep for after signing in. The `referer` parameter and the page the
 *   pop-up was opened on never replace a page the session already keeps.
 */
class PlatformSignInDestination
{
    /**
     * The part of an address that names the platform's notice after signing out, which a returning customer skips
     */
    private const SIGNED_OUT_NOTICE = 'logoutSuccess/';

    /**
     * The schemes of an address a customer can be sent to
     */
    private const WEB_SCHEMES = ['http', 'https'];

    /**
     * The customer session's key of the address the customer goes to after signing in
     */
    private const BEFORE_AUTH_URL = 'before_auth_url';

    /**
     * @param Session $session
     * @param Http $request
     * @param DecoderInterface $urlDecoder
     * @param HostChecker $hostChecker
     * @param UrlValidator $urlValidator
     * @param ScopeConfigInterface $config
     */
    public function __construct(
        private readonly Session $session,
        private readonly Http $request,
        private readonly DecoderInterface $urlDecoder,
        private readonly HostChecker $hostChecker,
        private readonly UrlValidator $urlValidator,
        private readonly ScopeConfigInterface $config
    ) {
    }

    /**
     * Keep the page the sign-in form of this request would have sent the customer to
     *
     * @return void
     */
    public function keepForSignInForm(): void
    {
        if (!$this->keepPageOfRedirectCookie()) {
            $this->keepUnlessOneIsKept($this->pageOfRefererParameter());
        }
    }

    /**
     * Keep the page the sign-in pop-up of this request would have sent the customer to
     *
     * @return void
     */
    public function keepForSignInPopUp(): void
    {
        if (!$this->keepPageOfRedirectCookie()) {
            $this->keepUnlessOneIsKept($this->pageTheRequestCameFrom());
        }
    }

    /**
     * Keep the page of the redirect cookie in place of whatever the session keeps, when it is a page of this store
     *
     * The platform's redirect after signing in prefers the address left for after signing in to the one kept before
     * it, so both are set.
     *
     * @return bool Whether a page was kept
     */
    private function keepPageOfRedirectCookie(): bool
    {
        $page = $this->pageOfRedirectCookie();
        if ($page === null || !$this->isPageOfThisStore($page)) {
            return false;
        }
        $this->session->setBeforeAuthUrl($page);
        $this->session->setAfterAuthUrl($page);

        return true;
    }

    /**
     * Keep a page of this store, unless the session already keeps one
     *
     * @param string|null $page
     * @return void
     */
    private function keepUnlessOneIsKept(?string $page): void
    {
        $kept = $this->session->getData(self::BEFORE_AUTH_URL);
        if (is_string($kept) && $kept !== '') {
            return;
        }
        if ($page !== null && $this->isPageOfThisStore($page)) {
            $this->session->setBeforeAuthUrl($page);
        }
    }

    /**
     * The page of the redirect cookie the browser sent, when the store lets customers stay where they signed in
     *
     * The platform deletes that cookie from the request's cookies while it answers, so the cookie is read from the
     * header the browser sent.
     *
     * @return string|null
     */
    private function pageOfRedirectCookie(): ?string
    {
        if ($this->sendsCustomersToMyAccount()) {
            return null;
        }

        return $this->cookieSent(AccountRedirect::LOGIN_REDIRECT_URL);
    }

    /**
     * The page the `referer` parameter names, when the store lets customers stay where they signed in
     *
     * The parameter is decoded as the platform decodes it.
     *
     * @return string|null
     */
    private function pageOfRefererParameter(): ?string
    {
        if ($this->sendsCustomersToMyAccount()) {
            return null;
        }
        $encoded = $this->request->getParam(CustomerUrl::REFERER_QUERY_PARAM_NAME);
        if (!is_string($encoded) || $encoded === '') {
            return null;
        }

        return str_replace(self::SIGNED_OUT_NOTICE, '', $this->urlDecoder->decode($encoded));
    }

    /**
     * The page whose script sent this request
     *
     * @return string|null
     */
    private function pageTheRequestCameFrom(): ?string
    {
        $page = $this->request->getHeader('Referer');

        return is_string($page) && $page !== '' ? $page : null;
    }

    /**
     * Whether the store sends every customer to My Account after signing in
     *
     * @return bool
     */
    private function sendsCustomersToMyAccount(): bool
    {
        return $this->config->isSetFlag(
            CustomerUrl::XML_PATH_CUSTOMER_STARTUP_REDIRECT_TO_DASHBOARD,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * The value of a cookie in the Cookie header of the request, decoded as the platform decodes cookies
     *
     * @param string $name
     * @return string|null
     */
    private function cookieSent(string $name): ?string
    {
        $header = $this->request->getHeader('Cookie');
        if (!is_string($header)) {
            return null;
        }
        foreach (explode(';', $header) as $pair) {
            $parts = explode('=', $pair, 2);
            if (count($parts) === 2 && trim($parts[0]) === $name) {
                return urldecode(trim($parts[1]));
            }
        }

        return null;
    }

    /**
     * Whether an address is an absolute web address on a host of this installation
     *
     * @param string $url
     * @return bool
     */
    private function isPageOfThisStore(string $url): bool
    {
        return $this->urlValidator->isValid($url, self::WEB_SCHEMES)
            && $this->hostChecker->isOwnOrigin($url);
    }
}
