<?php

declare(strict_types=1);

namespace Kaly\Forms\Examples\ActualCss;

use Kaly\Forms\Field\CheckboxGroupField;
use Kaly\Forms\Field\RadioGroupField;
use Kaly\Forms\Html;
use Kaly\Forms\Node\FormNode;
use Kaly\Forms\Render\ControlKind;
use Kaly\Forms\Render\NodeRendererRegistry;
use Kaly\Forms\Render\RenderContext;
use Kaly\Forms\Render\RenderProfile;

/**
 * Complete example profile: ActualTheme plus only the structural overrides
 * Actual CSS genuinely needs. Everything else uses the default renderers.
 */
final class ActualProfile
{
    public static function create(): RenderProfile
    {
        $renderers = NodeRendererRegistry::defaults();
        $renderers->register(RadioGroupField::class, static function (FormNode $node, RenderContext $context): Html {
            /** @var RadioGroupField $field */ $field = $node;
            return self::renderRadioGroup($field, $context);
        });
        $renderers->register(CheckboxGroupField::class, static function (FormNode $node, RenderContext $context): Html {
            /** @var CheckboxGroupField $field */ $field = $node;
            return self::renderCheckboxGroup($field, $context);
        });

        return new RenderProfile(new ActualTheme(), $renderers);
    }

    private static function renderRadioGroup(RadioGroupField $field, RenderContext $context): Html
    {
        $value = $context->textValue($context->value($field));
        $out = '';
        $index = 0;
        foreach ($field->choices as $optionValue => $label) {
            $out .=
                '<label class="choice"><input'
                . $context->attrs([
                    'type' => 'radio',
                    'name' => $field->name,
                    'value' => $optionValue,
                    'checked' => (string) $optionValue === $value,
                    ...$context->radioRequiredAttributes($field, $index),
                    'data-kf-field' => $field->name,
                    ...self::groupItemAttributes($context->controlAttributes($field, ControlKind::Radio), $index),
                ])
                . '> <span>'
                . $context->e($label)
                . '</span></label>';
            $index++;
        }
        return $context->fieldGroup($field, $out);
    }

    private static function renderCheckboxGroup(CheckboxGroupField $field, RenderContext $context): Html
    {
        $selected = $context->listValues($field);
        $out = '';
        $index = 0;
        foreach ($field->choices as $optionValue => $label) {
            $out .=
                '<label class="choice"><input'
                . $context->attrs([
                    'type' => 'checkbox',
                    'name' => $context->htmlName($field),
                    'value' => $optionValue,
                    'checked' => in_array((string) $optionValue, $selected, true),
                    'data-kf-field' => $field->name,
                    'data-kf-value-kind' => 'list',
                    ...self::groupItemAttributes($context->controlAttributes($field, ControlKind::Checkbox), $index),
                ])
                . '> <span>'
                . $context->e($label)
                . '</span></label>';
            $index++;
        }
        return $context->fieldGroup($field, $out);
    }

    /**
     * @param array<string,string|int|float|bool|null> $attributes
     * @return array<string,string|int|float|bool|null>
     */
    private static function groupItemAttributes(array $attributes, int $index): array
    {
        if (isset($attributes['id']) && $attributes['id'] !== '') {
            $attributes['id'] .= '-' . $index;
        }
        return $attributes;
    }
}
