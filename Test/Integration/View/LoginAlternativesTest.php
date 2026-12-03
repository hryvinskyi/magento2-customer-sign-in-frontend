<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Integration\View;

use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\CustomerSignInFrontend\ViewModel\LoginAlternatives;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Text;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Cache;
use PHPUnit\Framework\TestCase;

/**
 * The section of other ways to sign in, which sign-in method modules add their actions to on the sign-in page:
 * - an action added to the section by name is printed inside the sign-in form, in a section printed hidden under the
 *   word "or", and the section's widget is started with the sign-in form's actions toolbar;
 * - the section is printed only when one of its actions prints something.
 */
#[AppArea('frontend')]
#[Cache('layout', false)]
class LoginAlternativesTest extends TestCase
{
    private const WIDGET = 'Hryvinskyi_CustomerSignInFrontend/js/login-alternatives';
    private const ACTION = '<b class="test-action">Another way</b>';

    protected function setUp(): void
    {
        Container::get(DesignInterface::class)->setDefaultDesignTheme();
    }

    public function testAnActionAddedToTheSectionIsPrintedInsideTheSignInFormHiddenUnderTheWordOr(): void
    {
        $page = $this->page();
        $page->addHandle('customer_account_login');
        $page->addUpdate($this->action('customer.signin.login.alternatives', self::ACTION));

        $form = $page->getLayout()->renderElement('customer_form_login');

        self::assertMatchesRegularExpression(
            '#<form[^>]+id="login-form"(?:(?!</form>).)*<div id="customer-signin-alternatives" hidden>'
            . '(?:(?!</form>).)*>or<(?:(?!</form>).)*' . preg_quote(self::ACTION, '#') . '#s',
            $form
        );
        self::assertSame(
            ['#customer-signin-alternatives' => ['toolbarSelector' => '.actions-toolbar']],
            $this->widgetInit($form)
        );
    }

    public function testTheSectionIsPrintedOnlyWhenOneOfItsActionsPrintsSomething(): void
    {
        $silent = $this->renderSection('');
        $printing = $this->renderSection(self::ACTION);

        self::assertSame('', trim($silent));
        self::assertStringContainsString(self::ACTION, $printing);
    }

    /**
     * Render the section's template on its own, with one action that prints the given markup
     *
     * @param string $action
     * @return string
     */
    private function renderSection(string $action): string
    {
        $page = $this->page();
        $page->addUpdate(sprintf(
            '<block class="%s" name="test.section"'
            . ' template="Hryvinskyi_CustomerSignInFrontend::login/alternatives.phtml">'
            . '<arguments><argument name="view_model" xsi:type="object">%s</argument></arguments>'
            . '<container name="test.section.actions" as="actions"/></block>%s',
            Template::class,
            LoginAlternatives::class,
            $this->action('test.section.actions', $action)
        ));

        return $page->getLayout()->renderElement('test.section');
    }

    /**
     * A layout update that adds an action printing the given markup to a container
     *
     * @param string $container
     * @param string $markup
     * @return string
     */
    private function action(string $container, string $markup): string
    {
        return sprintf(
            '<referenceContainer name="%s"><block class="%s" name="test.action">'
            . '<action method="setText"><argument name="text" xsi:type="string">%s</argument></action>'
            . '</block></referenceContainer>',
            $container,
            Text::class,
            htmlspecialchars($markup, ENT_XML1)
        );
    }

    /**
     * A page with a layout of its own
     *
     * @return Page
     */
    private function page(): Page
    {
        $page = Container::get(PageFactory::class)->create(false, ['isIsolated' => true]);
        self::assertInstanceOf(Page::class, $page);

        return $page;
    }

    /**
     * What `x-magento-init` in the markup starts the section's widget with, by the element it starts it on
     *
     * @param string $html
     * @return array<mixed>
     */
    private function widgetInit(string $html): array
    {
        preg_match_all('#<script type="text/x-magento-init">(.*?)</script>#s', $html, $scripts);
        $starts = [];
        foreach ($scripts[1] as $script) {
            $init = json_decode($script, true);
            foreach (is_array($init) ? $init : [] as $selector => $components) {
                if (is_array($components) && array_key_exists(self::WIDGET, $components)) {
                    $starts[$selector] = $components[self::WIDGET];
                }
            }
        }

        return $starts;
    }
}
