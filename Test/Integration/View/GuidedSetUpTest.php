<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Integration\View;

use Hryvinskyi\CustomerSignIn\Model\EnrolmentAdmissions;
use Hryvinskyi\CustomerSignIn\Model\Guard\PasswordCheckRegistry;
use Hryvinskyi\CustomerSignInApi\Api\EnrolmentAdmissionInterface;
use Hryvinskyi\CustomerSignInApi\Api\FactorEnrolmentInterface;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\EnforcingTestMethod;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\NoMethodData;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\TestMethods;
use Magento\Customer\Model\Session;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\Phrase;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

/**
 * The Sign-in & Security page guides a customer through their first second step:
 * - while they have none, a section that offers its method instead of the first one is folded behind those words,
 *   and a section that offers nothing is shown open;
 * - once they have one, every section is shown as it is;
 * - while the store holds them back from adding a method, the reason is shown and no section is.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
#[Cache('layout', false)]
class GuidedSetUpTest extends TestCase
{
    private const FOLDED = '#<details class="customer-signin-alternative">\s*'
        . '<summary>Use the second instead</summary>\s*SECOND-SECTION\s*</details>#';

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
        Container::get(Session::class)->logout();
        $this->objects()->removeSharedInstance(EnrolmentAdmissions::class);
        $this->methods->restore();
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testAFirstSetUpShowsTheFirstSectionAndFoldsTheAlternative(): void
    {
        Container::get(Session::class)->loginById(Container::fixtureId('customer'));

        $html = $this->render();

        self::assertMatchesRegularExpression(self::FOLDED, $html);
        self::assertStringContainsString(
            'FIRST-SECTION',
            (string) preg_replace('#<details.*?</details>#s', '', $html),
            'A section that offers no alternative is shown open.'
        );
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testACustomerWithASecondStepSeesEverySectionUnfolded(): void
    {
        $customerId = Container::fixtureId('customer');
        Container::get(FactorEnrolmentInterface::class)
            ->enrol($customerId, EnforcingTestMethod::CODE, 'Office phone', new NoMethodData());
        Container::get(Session::class)->loginById($customerId);

        $html = $this->render();

        self::assertStringNotContainsString('<details', $html);
        self::assertStringContainsString('FIRST-SECTION', $html);
        self::assertStringContainsString('SECOND-SECTION', $html);
    }

    #[DataFixture(CustomerFixture::class, as: 'customer')]
    public function testACustomerTheStoreHoldsBackSeesWhyAndNoSection(): void
    {
        $this->objects()->addSharedInstance(
            $this->objects()->create(EnrolmentAdmissions::class, ['admissions' => [
                'test' => new class implements EnrolmentAdmissionInterface {
                    public function refusal(int $customerId): Phrase
                    {
                        return __('Confirm your e-mail address before you add a sign-in method.');
                    }
                },
            ]]),
            EnrolmentAdmissions::class
        );
        Container::get(Session::class)->loginById(Container::fixtureId('customer'));

        $html = $this->render();

        self::assertStringContainsString('Confirm your e-mail address before you add a sign-in method.', $html);
        self::assertStringNotContainsString('FIRST-SECTION', $html);
        self::assertStringNotContainsString('SECOND-SECTION', $html);
    }

    /**
     * Render the page's main block with two method sections, the second offering its method instead of the first
     *
     * @return string
     */
    private function render(): string
    {
        $page = Container::get(PageFactory::class)->create(false, ['isIsolated' => true]);
        self::assertInstanceOf(Page::class, $page);
        $page->addHandle('customersignin_security_index');
        $page->addUpdate(
            '<referenceContainer name="customer.signin.security.sections">'
            . '<block class="Magento\Framework\View\Element\Text" name="test.first">'
            . '<arguments><argument name="text" xsi:type="string">FIRST-SECTION</argument></arguments></block>'
            . '<block class="Magento\Framework\View\Element\Text" name="test.second">'
            . '<arguments><argument name="text" xsi:type="string">SECOND-SECTION</argument>'
            . '<argument name="alternative_label" xsi:type="string">Use the second instead</argument>'
            . '</arguments></block>'
            . '</referenceContainer>'
        );

        return $page->getLayout()->renderElement('customer.signin.security');
    }

    /**
     * @return ObjectManager
     */
    private function objects(): ObjectManager
    {
        $objects = Bootstrap::getObjectManager();
        self::assertInstanceOf(ObjectManager::class, $objects);

        return $objects;
    }
}
