<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordCheckRegistry;
use Hryvinskyi\CustomerSignIn\Model\Session\SignInStampInterface;
use Hryvinskyi\CustomerSignInApi\Api\CustomerFactorsInterface;
use Hryvinskyi\CustomerSignInApi\Api\Data\EnrolmentResultInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Laminas\Http\Header\HeaderInterface;
use Laminas\Http\Headers;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * One browser on the storefront across several requests, with the enforcing test method in the method pool
 *
 * Each request after the first starts from an empty request and response, as the browser's next request does, while
 * the session goes on. A new request has verified no password and shows no message of the one before.
 */
abstract class StorefrontTestCase extends AbstractController
{
    /**
     * The password the customer data fixture gives every customer
     */
    protected const PASSWORD = 'password';

    /**
     * The cookie that holds the version of the customer data the browser cached
     */
    protected const CUSTOMER_DATA_VERSION_COOKIE = 'mage-cache-sessid';

    /**
     * @var TestMethods
     */
    private TestMethods $methods;

    /**
     * @var SentMails
     */
    protected SentMails $mails;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->methods = TestMethods::install();
        $this->mails = SentMails::capture();
        Container::get(PasswordCheckRegistry::class)->_resetState();
    }

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        Container::get(SignInFlowInterface::class)->cancelPending();
        $this->session()->logout();
        Container::get(SignInStampInterface::class)->clear();
        Container::get(PasswordCheckRegistry::class)->_resetState();
        Container::get(ManagerInterface::class)->getMessages(true);
        unset($_COOKIE[self::CUSTOMER_DATA_VERSION_COOKIE]);
        $this->mails->stop();
        $this->methods->restore();
        parent::tearDown();
    }

    /**
     * Enrol a factor of the enforcing test method for a customer, which gives them a second step
     *
     * @param int $customerId
     * @param string $label
     * @return EnrolmentResultInterface
     */
    protected function enrolSecondStep(int $customerId, string $label = 'My phone'): EnrolmentResultInterface
    {
        return Container::get(FactorEnrolmentInterface::class)
            ->enrol($customerId, EnforcingTestMethod::CODE, $label, new NoMethodData());
    }

    /**
     * The labels of a customer's factors
     *
     * @param int $customerId
     * @return list<string>
     */
    protected function factorLabels(int $customerId): array
    {
        return array_map(
            static fn ($factor): string => $factor->getLabel(),
            Container::get(CustomerFactorsInterface::class)->listFor($customerId)
        );
    }

    /**
     * Open a session for a customer whose identity was proven some minutes ago
     *
     * @param int $customerId
     * @param int $minutesAgo
     * @return void
     */
    protected function signedInMinutesAgo(int $customerId, int $minutesAgo): void
    {
        $this->session()->loginById($customerId);
        Container::get(SignInStampInterface::class)->record(
            $customerId,
            Container::get(UtcClockInterface::class)->now()->modify(sprintf('-%d minutes', $minutesAgo))
        );
    }

    /**
     * Post the storefront's sign-in form
     *
     * @param string $email
     * @param string $password
     * @return void
     */
    protected function signInWithPassword(string $email, string $password = self::PASSWORD): void
    {
        $this->post('customer/account/loginPost', ['login' => ['username' => $email, 'password' => $password]]);
    }

    /**
     * Dispatch a storefront GET
     *
     * @param string $uri
     * @return void
     */
    protected function get(string $uri): void
    {
        $this->httpRequest()->setMethod(HttpRequest::METHOD_GET);
        $this->dispatch($uri);
    }

    /**
     * Dispatch a storefront form POST; without a form_key of its own it carries the session's
     *
     * @param string $uri
     * @param array<string, mixed> $fields
     * @return void
     */
    protected function post(string $uri, array $fields = []): void
    {
        $request = $this->httpRequest();
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue($fields);
        $this->dispatch($uri);
    }

    /**
     * Dispatch a POST of a JSON body from a page script
     *
     * @param string $uri
     * @param array<string, string> $data
     * @param string|null $page The address of the page the script runs on, which the browser sends as the referrer
     * @return void
     */
    protected function postJsonFromScript(string $uri, array $data, ?string $page = null): void
    {
        $request = $this->httpRequest();
        $request->setMethod(HttpRequest::METHOD_POST);
        $this->requestHeaders()->addHeaderLine('X-Requested-With', 'XMLHttpRequest');
        if ($page !== null) {
            $this->requestHeaders()->addHeaderLine('Referer', $page);
        }
        $request->setContent((string)json_encode($data));
        $this->dispatch($uri);
    }

    /**
     * Start the browser's next request: an empty request and response, in the same session
     *
     * The framework's reset of a request keeps the path the request first resolved, so the next dispatch would route
     * the previous address; a new request has none.
     *
     * @return void
     */
    protected function nextRequest(): void
    {
        $request = $this->httpRequest();
        $request->_resetState();
        (new \ReflectionProperty(HttpRequest::class, 'originalPathInfo'))->setValue($request, '');
        $this->requestHeaders()->clearHeaders();
        $request->setContent('');
        $response = $this->httpResponse();
        $response->clearHeaders();
        $response->setHttpResponseCode(200);
        $response->setBody('');
        Container::get(PasswordCheckRegistry::class)->_resetState();
        Container::get(ManagerInterface::class)->getMessages(true);
        unset($_COOKIE['mage-messages']);
    }

    /**
     * The value of a header of the response, or an empty string when it has none
     *
     * @param string $name
     * @return string
     */
    protected function header(string $name): string
    {
        $header = $this->httpResponse()->getHeader($name);

        return $header instanceof HeaderInterface ? $header->getFieldValue() : '';
    }

    /**
     * The address the response redirects to, or an empty string
     *
     * @return string
     */
    protected function location(): string
    {
        return $this->httpResponse()->isRedirect() ? $this->header('Location') : '';
    }

    /**
     * The body of the response
     *
     * @return string
     */
    protected function body(): string
    {
        return $this->httpResponse()->getBody();
    }

    /**
     * Texts of the messages of a type the visitor is shown next
     *
     * A storefront redirect moves the session's messages into the messages cookie, so both are read.
     *
     * @param string $type
     * @return list<string>
     */
    protected function messages(string $type): array
    {
        return array_values(array_map(
            static fn (mixed $message): string => is_scalar($message) || $message instanceof \Stringable
                ? (string)$message
                : '',
            array_merge($this->getSessionMessages($type), $this->getCookieMessages($type))
        ));
    }

    /**
     * The id of the customer signed in to the session, or null
     *
     * @return int|null
     */
    protected function signedInCustomerId(): ?int
    {
        $id = $this->session()->getCustomerId();

        return $this->session()->isLoggedIn() && is_numeric($id) ? (int)$id : null;
    }

    /**
     * Assert that the page the response rendered is one the full-page cache never stores
     *
     * With the cache built into the platform a stored page still leaves with private headers, so the headers do not
     * show it; the layout that rendered the page decides whether it is stored.
     *
     * @return void
     */
    protected function assertNotStoredByThePageCache(): void
    {
        self::assertSame(200, $this->httpResponse()->getHttpResponseCode());
        self::assertFalse(Container::get(LayoutInterface::class)->isCacheable());
    }

    /**
     * @return Session
     */
    protected function session(): Session
    {
        return Container::get(Session::class);
    }

    /**
     * @return HttpRequest
     */
    protected function httpRequest(): HttpRequest
    {
        $request = $this->getRequest();
        if (!$request instanceof HttpRequest) {
            throw new \LogicException('The storefront request is not an HTTP request.');
        }

        return $request;
    }

    /**
     * The headers of the storefront request
     *
     * @return Headers
     */
    private function requestHeaders(): Headers
    {
        $headers = $this->httpRequest()->getHeaders();
        if (!$headers instanceof Headers) {
            throw new \LogicException('The storefront request has no header list.');
        }

        return $headers;
    }

    /**
     * @return HttpResponse
     */
    protected function httpResponse(): HttpResponse
    {
        $response = $this->getResponse();
        if (!$response instanceof HttpResponse) {
            throw new \LogicException('The storefront response is not an HTTP response.');
        }

        return $response;
    }
}
