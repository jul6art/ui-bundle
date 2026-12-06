<?php

declare(strict_types=1);

namespace Jul6Art\UiBundle\Tests\Functional;

use Jul6Art\UiBundle\Tests\Fixtures\Enum\Priority;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;

/**
 * No native `<select>` reaches the screen: every list of choices carries the application's Select2
 * controller, without any field having to remember it.
 */
#[CoversNothing]
final class Select2ChoiceExtensionTest extends FormRenderingTestCase
{
    private const array CHOICES = ['choices' => ['Low' => 'low', 'High' => 'high']];

    public function testAListOfChoicesBecomesASelect2(): void
    {
        $html = $this->render(ChoiceType::class, self::CHOICES);

        self::assertStringContainsString('<select', $html);
        self::assertStringContainsString('data-controller="ui--select2"', $html);
        self::assertStringContainsString('data-ui--select2-allow-clear-value="false"', $html, 'Required: nothing to clear.');
    }

    public function testAnOptionalFieldOffersTheClearButton(): void
    {
        $html = $this->render(ChoiceType::class, self::CHOICES + ['required' => false]);

        self::assertStringContainsString('data-ui--select2-allow-clear-value="true"', $html);
    }

    /** `EntityType`, `EnumType`, `CountryType`… inherit from `ChoiceType`: one extension covers them all. */
    public function testAChildTypeOfChoiceIsCoveredToo(): void
    {
        self::assertStringContainsString('data-controller="ui--select2"', $this->render(EnumType::class, ['class' => Priority::class]));
    }

    public function testExpandedChoicesAreNotASelect(): void
    {
        $html = $this->render(ChoiceType::class, self::CHOICES + ['expanded' => true]);

        self::assertStringNotContainsString('ui--select2', $html);
    }

    public function testAFieldKeepsItsOwnControllerAndItsOwnClearSetting(): void
    {
        $view = $this->view(ChoiceType::class, self::CHOICES + ['attr' => [
            'data-controller' => 'form--dependent-field',
            'data-ui--select2-allow-clear-value' => 'true',
        ]]);

        $attr = $view->vars['attr'];
        self::assertIsArray($attr);
        self::assertSame('form--dependent-field ui--select2', $attr['data-controller']);
        self::assertSame('true', $attr['data-ui--select2-allow-clear-value'], 'The field decided: it keeps its choice.');

        $already = $this->view(ChoiceType::class, self::CHOICES + ['attr' => ['data-controller' => 'ui--select2']])->vars['attr'];
        self::assertIsArray($already);
        self::assertSame('ui--select2', $already['data-controller'], 'Never twice.');
    }

    /**
     * ⚠️ **A short list opens without a search field** (2.7) : below `select2_minimum_results_for_search` options the
     * controller hides it — on a phone, the keyboard no longer jumps up for three choices. A long list keeps it.
     */
    public function testAShortListOpensWithoutASearchField(): void
    {
        self::assertStringContainsString('data-ui--select2-minimum-results-for-search-value="8"', $this->render(ChoiceType::class, self::CHOICES));

        $html = $this->render(ChoiceType::class, self::CHOICES, bundleConfig: ['select2_minimum_results_for_search' => 0]);
        self::assertStringContainsString('data-ui--select2-minimum-results-for-search-value="0"', $html, '0 = always a search field.');

        $own = $this->view(ChoiceType::class, self::CHOICES + ['attr' => ['data-ui--select2-minimum-results-for-search-value' => '-1']])->vars['attr'];
        self::assertIsArray($own);
        self::assertSame('-1', $own['data-ui--select2-minimum-results-for-search-value'], 'A field that decided keeps its value.');
    }

    public function testTheIdentifierIsTheApplications(): void
    {
        $html = $this->render(ChoiceType::class, self::CHOICES, bundleConfig: ['select2_identifier' => 'forms--select2']);

        self::assertStringContainsString('data-controller="forms--select2"', $html);
        self::assertStringContainsString('data-forms--select2-allow-clear-value="false"', $html);
    }

    public function testAnEmptyIdentifierKeepsNativeSelects(): void
    {
        $html = $this->render(ChoiceType::class, self::CHOICES, bundleConfig: ['select2_identifier' => '']);

        self::assertStringContainsString('<select', $html);
        self::assertStringNotContainsString('data-controller', $html);
    }
}
