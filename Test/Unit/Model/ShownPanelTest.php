<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Test\Unit\Model;

use Hryvinskyi\CustomerSignInFrontend\Model\ShownPanel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which panel the second-step page shows:
 * - the one the visitor chose, while the page offers it;
 * - else the page's first panel, also when the visitor chose one the page does not offer (a method switched off,
 *   recovery codes used up, an address typed by hand);
 * - none when the page offers none.
 */
class ShownPanelTest extends TestCase
{
    /**
     * @param list<string> $offered
     * @param string|null $chosen
     * @param string|null $shown
     * @return void
     */
    #[DataProvider('choices')]
    public function testThePageShowsTheChosenPanelWhileItOffersItElseItsFirst(
        array $offered,
        ?string $chosen,
        ?string $shown
    ): void {
        self::assertSame($shown, (new ShownPanel())->pick($offered, $chosen));
    }

    /**
     * @return array<string, array{list<string>, string|null, string|null}>
     */
    public static function choices(): array
    {
        return [
            'a panel the page offers is shown' => [['passkey', 'app', 'recovery'], 'recovery', 'recovery'],
            'no choice shows the first panel' => [['passkey', 'app', 'recovery'], null, 'passkey'],
            'a panel the page does not offer shows the first' => [['app', 'recovery'], 'passkey', 'app'],
            'nothing is shown when the page offers nothing' => [[], 'recovery', null],
        ];
    }
}
