<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Integration\View;

use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordCheckRegistry;
use Hryvinskyi\CustomerSignIn\Model\Session\SignInStampInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInApi\Api\SignInFlowInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\SecondStepPanelChoiceInterface;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\EnforcingTestMethod;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\NoMethodData;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\TestMethods;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Model\Session;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The second-step page shows one panel at a time:
 * - with no choice it shows its first panel, its prompt and the links to the other panels, and the way back is the
 *   form that cancels the sign-in;
 * - a panel the visitor chose is shown instead, the way back is the link to the first panel, and that link is not
 *   among the others;
 * - the recovery code's panel offers the store's help link only when the store names one;
 * - the page's messages, which the storefront's script fills in, are part of the card.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
#[Cache('layout', false)]
class SecondStepPanelsTest extends TestCase
{
    private const HELP_URL = 'customer_sign_in/second_step_page/help_url';
    private const HELP_LABEL = 'customer_sign_in/second_step_page/help_label';

    /**
     * @var TestMethods
     */
    private TestMethods $methods;

    protected function setUp(): void
    {
        $this->methods = TestMethods::install();
        Container::get(DesignInterface::class)->setDefaultDesignTheme();
        Container::get(PasswordCheckRegistry::class)->_resetState();
    }

    protected function tearDown(): void
    {
        Container::get(SignInFlowInterface::class)->cancelPending();
        Container::get(Session::class)->logout();
        Container::get(SignInStampInterface::class)->clear();
        Container::get(PasswordCheckRegistry::class)->_resetState();
        $this->methods->restore();
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testWithNoChoiceThePageShowsItsFirstPanelAndLinksToTheOthers(): void
    {
        $this->waitForSecondStep();

        $html = $this->render();

        self::assertStringContainsString('FIRST-PANEL', $html);
        self::assertStringNotContainsString('SECOND-PANEL', $html);
        self::assertStringNotContainsString('customersignin/recovery/verify', $html, 'The recovery form waits');
        self::assertStringContainsString('Cannot use the first?', $html);
        self::assertSame(
            ['second' => 'Use the second instead', 'recovery' => 'Use a recovery code instead'],
            $this->switchLinks($html)
        );
        self::assertStringContainsString('customersignin/verify/cancel', $html);
        self::assertStringContainsString('Back to sign in', $html);
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testThePanelsFollowTheirPlaceAndOneWithoutLinkWordsCanStillBeOpened(): void
    {
        $this->waitForSecondStep();

        $html = $this->render(
            $this->panel('plain', 'PLAIN-PANEL', null, 'Cannot use the plain one?'),
            $this->panel('late', 'LATE-PANEL', 'Use the late one instead', 'Cannot use the late one?', 50),
            $this->panel('early', 'EARLY-PANEL', 'Use the early one instead', 'Cannot use the early one?', 5)
        );

        self::assertStringContainsString('EARLY-PANEL', $html, 'The lowest place is the home panel');
        self::assertStringNotContainsString('LATE-PANEL', $html);
        self::assertSame(
            [
                'late' => 'Use the late one instead',
                'plain' => 'Use another way to sign in',
                'recovery' => 'Use a recovery code instead',
            ],
            $this->switchLinks($html),
            'A panel without a place follows the methods that give one and precedes the recovery code'
        );
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAChosenPanelIsShownWithTheWayBackToTheFirstOne(): void
    {
        $this->waitForSecondStep();
        Container::get(SecondStepPanelChoiceInterface::class)->remember('second');

        $html = $this->render();

        self::assertStringContainsString('SECOND-PANEL', $html);
        self::assertStringNotContainsString('FIRST-PANEL', $html);
        self::assertStringContainsString('Cannot use the second?', $html);
        self::assertSame(['recovery' => 'Use a recovery code instead'], $this->switchLinks($html));
        self::assertMatchesRegularExpression(
            '#<div class="customer-signin-verify-back">\s*<a class="action back" href="[^"]*method=first[^"]*">\s*'
            . '<span>Use the first instead</span>#',
            $html
        );
        self::assertStringNotContainsString('customersignin/verify/cancel', $html);
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    #[Config(self::HELP_URL, 'contact?topic=sign-in', ScopeInterface::SCOPE_STORE, 'default')]
    #[Config(self::HELP_LABEL, 'Ask your account manager', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheRecoveryPanelOffersTheHelpLinkTheStoreNames(): void
    {
        $this->waitForSecondStep();
        Container::get(SecondStepPanelChoiceInterface::class)->remember('recovery');

        $html = $this->render();

        self::assertStringContainsString('customersignin/recovery/verify', $html);
        self::assertStringContainsString('Don&#039;t have a recovery code?', $html);
        self::assertMatchesRegularExpression(
            '#class="action customer-signin-verify-switch customer-signin-verify-help"\s*'
            . 'href="https?://[^"]+/contact\?topic=sign-in">\s*<span>Ask your account manager</span>#',
            $html
        );
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testTheRecoveryPanelOffersNoHelpLinkWhereTheStoreNamesNone(): void
    {
        $this->waitForSecondStep();
        Container::get(SecondStepPanelChoiceInterface::class)->remember('recovery');

        $html = $this->render();

        self::assertStringContainsString('customersignin/recovery/verify', $html);
        self::assertStringNotContainsString('customer-signin-verify-help', $html);
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testThePagesMessagesArePartOfTheCard(): void
    {
        $this->waitForSecondStep();

        $html = $this->render();

        self::assertMatchesRegularExpression(
            '#<div class="customer-signin-verify-card">\s*<div class="page messages">.*?'
            . 'data-bind="scope: \'messages\'".*?customer-signin-verify-panel#s',
            $html
        );
    }

    /**
     * Give the fixture customer a second step and park their password sign-in until they give it
     *
     * @return void
     */
    private function waitForSecondStep(): void
    {
        Container::get(FactorEnrolmentInterface::class)->enrol(
            Container::fixtureId('customer'),
            EnforcingTestMethod::CODE,
            'Office phone',
            new NoMethodData()
        );
        Container::get(Session::class)->setCustomerDataAsLoggedIn(
            Container::get(AccountManagementInterface::class)->authenticate(
                Container::fixtureEmail('customer'),
                'password'
            )
        );
        self::assertNotNull(Container::get(SignInFlowInterface::class)->pending(), 'The sign-in waits');
    }

    /**
     * Render the page's card with the given panels, by default two that give no place, before the recovery code's own
     *
     * @param string ...$panels Layout blocks from {@see panel()}
     * @return string
     */
    private function render(string ...$panels): string
    {
        $panels = $panels !== [] ? $panels : [
            $this->panel('first', 'FIRST-PANEL', 'Use the first instead', 'Cannot use the first?'),
            $this->panel('second', 'SECOND-PANEL', 'Use the second instead', 'Cannot use the second?'),
        ];
        $page = Container::get(PageFactory::class)->create(false, ['isIsolated' => true]);
        self::assertInstanceOf(Page::class, $page);
        $page->addHandle('customersignin_verify_index');
        $page->addUpdate(
            '<referenceContainer name="customer.signin.verify.methods">'
            . implode('', $panels)
            . '</referenceContainer>'
        );

        return $page->getLayout()->renderElement('customer.signin.verify');
    }

    /**
     * A layout panel that prints a marker
     *
     * @param string $code
     * @param string $text
     * @param string|null $switchLabel Null gives the panel no link words
     * @param string $prompt
     * @param int|null $sortOrder Null gives the panel no place
     * @return string
     */
    private function panel(
        string $code,
        string $text,
        ?string $switchLabel,
        string $prompt,
        ?int $sortOrder = null
    ): string {
        return sprintf(
            '<block class="Magento\Framework\View\Element\Text" name="test.%1$s">'
            . '<arguments><argument name="text" xsi:type="string">%2$s</argument>'
            . '<argument name="panel_code" xsi:type="string">%1$s</argument>'
            . '%3$s'
            . '<argument name="fallback_prompt" xsi:type="string">%4$s</argument>'
            . '%5$s'
            . '</arguments></block>',
            $code,
            $text,
            $switchLabel === null
                ? ''
                : '<argument name="switch_label" xsi:type="string">' . $switchLabel . '</argument>',
            $prompt,
            $sortOrder === null ? '' : '<argument name="sort_order" xsi:type="number">' . $sortOrder . '</argument>'
        );
    }

    /**
     * The links to other panels under the shown one, by the panel each opens
     *
     * @param string $html
     * @return array<string, string>
     */
    private function switchLinks(string $html): array
    {
        preg_match_all(
            '#<a class="action customer-signin-verify-switch"\s*href="[^"]*method=([a-z]+)[^"]*">\s*'
                . '<span>([^<]+)</span>#',
            $html,
            $matches,
            PREG_SET_ORDER
        );
        $links = [];
        foreach ($matches as $match) {
            $links[$match[1]] = html_entity_decode($match[2], ENT_QUOTES);
        }

        return $links;
    }
}
