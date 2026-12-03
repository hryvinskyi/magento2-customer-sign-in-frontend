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
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\EnforcingTestMethod;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\FactorLabelsBlock;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\NoMethodData;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\TestMethods;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Model\Session;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The places sign-in method modules add their parts to, as a module's layout reaches them by name:
 * - a block added to the sections of the Sign-in & Security page is shown there, and the page's view model hands it
 *   the signed-in customer's factors of its method;
 * - a block added to the methods of the second-step page is shown there, and the page's view model hands it the
 *   waiting customer's factors of its method.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
#[Cache('layout', false)]
class MethodContainersTest extends TestCase
{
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
    public function testAMethodPartInTheSecuritySectionsIsShownWithTheCustomersFactorsOfItsMethod(): void
    {
        $customerId = Container::fixtureId('customer');
        $this->enrol($customerId, 'Office phone');
        Container::get(Session::class)->loginById($customerId);

        $html = $this->render(
            'customersignin_security_index',
            'customer.signin.security.sections',
            \Hryvinskyi\CustomerSignInFrontend\ViewModel\Security::class,
            'customer.signin.security'
        );

        self::assertStringContainsString('<div class="test-factors">Office phone</div>', $html);
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAMethodPartInTheSecondStepMethodsIsShownWithTheWaitingCustomersFactorsOfItsMethod(): void
    {
        $this->enrol(Container::fixtureId('customer'), 'Office phone');
        Container::get(Session::class)->setCustomerDataAsLoggedIn(
            Container::get(AccountManagementInterface::class)->authenticate(
                Container::fixtureEmail('customer'),
                'password'
            )
        );

        $html = $this->render(
            'customersignin_verify_index',
            'customer.signin.verify.methods',
            \Hryvinskyi\CustomerSignInFrontend\ViewModel\Pending::class,
            'customer.signin.verify'
        );

        self::assertStringContainsString('<div class="test-factors">Office phone</div>', $html);
    }

    /**
     * Give a customer a factor of the enforcing test method
     *
     * @param int $customerId
     * @param string $label
     * @return void
     */
    private function enrol(int $customerId, string $label): void
    {
        Container::get(FactorEnrolmentInterface::class)
            ->enrol($customerId, EnforcingTestMethod::CODE, $label, new NoMethodData());
    }

    /**
     * Render a page's main block, with a method's part added to one of its containers by a layout update
     *
     * @param string $handle The page's layout handle
     * @param string $container The container a method module adds its part to
     * @param class-string $viewModel The view model the part is given
     * @param string $mainBlock The block that holds the container
     * @return string
     */
    private function render(string $handle, string $container, string $viewModel, string $mainBlock): string
    {
        $page = Container::get(PageFactory::class)->create(false, ['isIsolated' => true]);
        self::assertInstanceOf(Page::class, $page);
        $page->addHandle($handle);
        $page->addUpdate(sprintf(
            '<referenceContainer name="%s">'
            . '<block class="%s" name="test.method.part">'
            . '<arguments><argument name="view_model" xsi:type="object">%s</argument></arguments>'
            . '</block></referenceContainer>',
            $container,
            FactorLabelsBlock::class,
            $viewModel
        ));

        return $page->getLayout()->renderElement($mainBlock);
    }
}
