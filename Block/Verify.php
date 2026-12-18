<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInFrontend\Block;

use Hryvinskyi\CustomerSignInFrontend\Model\SecondStepHelpLinkInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\SecondStepPanelChoiceInterface;
use Hryvinskyi\CustomerSignInFrontend\Model\ShownPanelInterface;
use Magento\Framework\Phrase;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * The second-step page, which shows one of its panels and links to the others
 *
 * Each way to answer the second step places its panel in the `methods` container and may give it these arguments:
 * - `panel_code`: the panel's code in the page's address (`?method=<code>`); the block's layout name when absent;
 * - `sort_order`: the panel's place among the others, lowest first; {@see self::DEFAULT_SORT_ORDER} when absent, and
 *   panels of the same place keep the container's order;
 * - `switch_label`: the words of the link that opens the panel from another one (translated); a general wording when
 *   absent, so every panel the page offers can be reached;
 * - `fallback_prompt`: the question shown under the panel, above the links to the other panels (translated);
 * - `help_link`: a {@see SecondStepHelpLinkInterface} offered under the panel, after its prompt.
 *
 * A panel that renders nothing is not offered. The page's first panel is its home: from any other panel the link back
 * to it is shown apart, where the home panel shows the link that cancels the sign-in.
 */
class Verify extends Template
{
    /**
     * The route of the second-step page
     */
    private const SECOND_STEP_PAGE = 'customersignin/verify';

    /**
     * The place of a panel that gives no `sort_order`: after the methods this suite ships, before the recovery code
     */
    public const DEFAULT_SORT_ORDER = 100;

    /**
     * The panels the page offers, rendered, once worked out
     *
     * @var list<array{code: string, html: string, switch: string, prompt: string|null, help: mixed}>|null
     */
    private ?array $panels = null;

    /**
     * Whether the shown panel is worked out yet
     *
     * @var bool
     */
    private bool $picked = false;

    /**
     * The shown panel, once worked out
     *
     * @var array{code: string, html: string, switch: string, prompt: string|null, help: mixed}|null
     */
    private ?array $shown = null;

    /**
     * @param Context $context
     * @param SecondStepPanelChoiceInterface $choice
     * @param ShownPanelInterface $shownPanel
     * @param mixed[] $data
     */
    public function __construct(
        Context $context,
        private readonly SecondStepPanelChoiceInterface $choice,
        private readonly ShownPanelInterface $shownPanel,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Get the panel the page shows
     *
     * @return array{code: string, html: string, prompt: string|null, help: array{label: string, url: string}|null}|null
     *     Null when the page offers no panel
     */
    public function getShownPanel(): ?array
    {
        $shown = $this->shown();
        if ($shown === null) {
            return null;
        }

        return [
            'code' => $shown['code'],
            'html' => $shown['html'],
            'prompt' => $shown['prompt'],
            'help' => $this->helpOf($shown['help']),
        ];
    }

    /**
     * Get the links that open the other panels, under the shown panel's prompt
     *
     * The link back to the home panel is not among them while another panel is shown: {@see getHomeLink()}.
     *
     * @return list<array{label: string, url: string}>
     */
    public function getSwitchLinks(): array
    {
        $shown = $this->shown()['code'] ?? null;
        $home = $this->panels()[0]['code'] ?? null;
        $links = [];
        foreach ($this->panels() as $panel) {
            $code = $panel['code'];
            if ($code === $shown || ($code === $home && $shown !== $home)) {
                continue;
            }
            $links[] = ['label' => $panel['switch'], 'url' => $this->switchUrl($panel['code'])];
        }

        return $links;
    }

    /**
     * Get the link back to the home panel
     *
     * @return array{label: string, url: string}|null Null while the home panel is shown
     */
    public function getHomeLink(): ?array
    {
        $home = $this->panels()[0] ?? null;
        if ($home === null || $home['code'] === ($this->shown()['code'] ?? null)) {
            return null;
        }

        return ['label' => $home['switch'], 'url' => $this->switchUrl($home['code'])];
    }

    /**
     * The panel the page shows
     *
     * @return array{code: string, html: string, switch: string, prompt: string|null, help: mixed}|null
     */
    private function shown(): ?array
    {
        if ($this->picked) {
            return $this->shown;
        }
        $this->picked = true;
        $panels = $this->panels();
        $code = $this->shownPanel->pick(array_column($panels, 'code'), $this->choice->chosen());
        foreach ($panels as $panel) {
            if ($panel['code'] === $code) {
                $this->shown = $panel;
            }
        }

        return $this->shown;
    }

    /**
     * The panels the page offers, by their `sort_order`
     *
     * @return list<array{code: string, html: string, switch: string, prompt: string|null, help: mixed}>
     */
    private function panels(): array
    {
        if ($this->panels !== null) {
            return $this->panels;
        }
        $this->panels = [];
        $layout = $this->getLayout();
        $container = $layout->getChildName((string) $this->getNameInLayout(), 'methods');
        if (!is_string($container) || $container === '') {
            return $this->panels;
        }
        $offered = [];
        foreach ($layout->getChildNames($container) as $name) {
            if (!is_string($name)) {
                continue;
            }
            $html = $layout->renderElement($name, false);
            if (trim($html) === '') {
                continue;
            }
            $panel = $layout->getBlock($name);
            $panel = $panel instanceof AbstractBlock ? $panel : null;
            $offered[] = [
                'code' => $this->text($panel?->getData('panel_code')) ?? $name,
                'html' => $html,
                'switch' => $this->text($panel?->getData('switch_label'))
                    ?? (string) __('Use another way to sign in'),
                'prompt' => $this->text($panel?->getData('fallback_prompt')),
                'help' => $panel?->getData('help_link'),
                'place' => $this->place($panel?->getData('sort_order')),
            ];
        }
        usort($offered, static fn (array $one, array $other): int => $one['place'] <=> $other['place']);
        foreach ($offered as $panel) {
            unset($panel['place']);
            $this->panels[] = $panel;
        }

        return $this->panels;
    }

    /**
     * A panel's place among the others, from its `sort_order` argument
     *
     * @param mixed $value
     * @return int
     */
    private function place(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : self::DEFAULT_SORT_ORDER;
    }

    /**
     * The help link a panel offers, when it names a place to turn to
     *
     * @param mixed $help The panel's `help_link` argument
     * @return array{label: string, url: string}|null
     */
    private function helpOf(mixed $help): ?array
    {
        if (!$help instanceof SecondStepHelpLinkInterface) {
            return null;
        }
        $url = $help->getUrl();

        return $url === null ? null : ['label' => $help->getLabel(), 'url' => $url];
    }

    /**
     * The address that opens a panel
     *
     * @param string $code The panel's code
     * @return string
     */
    private function switchUrl(string $code): string
    {
        return $this->getUrl(self::SECOND_STEP_PAGE, ['_query' => ['method' => $code]]);
    }

    /**
     * A layout argument's words, when it gave some
     *
     * @param mixed $value
     * @return string|null
     */
    private function text(mixed $value): ?string
    {
        if ($value instanceof Phrase) {
            $value = $value->render();
        }

        return is_string($value) && trim($value) !== '' ? $value : null;
    }
}
