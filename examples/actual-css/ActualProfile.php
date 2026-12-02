<?php

declare(strict_types=1);

namespace Kaly\Forms\Examples\ActualCss;

use Kaly\Forms\Field\CheckboxGroupField;
use Kaly\Forms\Field\RadioGroupField;
use Kaly\Forms\Html;
use Kaly\Forms\Node\FormNode;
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
            return self::renderChoiceGroup($field, $context, radio: true);
        });
        $renderers->register(CheckboxGroupField::class, static function (FormNode $node, RenderContext $context): Html {
            /** @var CheckboxGroupField $field */ $field = $node;
            return self::renderChoiceGroup($field, $context, radio: false);
        });
        $renderers->register(DeliveryAddressField::class, DeliveryAddressRenderer::cards(...));
        $renderers->register(ProjectFeatureField::class, ProjectFeatureRenderer::chips(...));

        return new RenderProfile(new ActualTheme(), $renderers);
    }

    /**
     * Actual CSS styles the input itself through .radio/.check, but it lays
     * out the wrapping label through .choice. Its documented group composition
     * uses an outer .stack.tight so consecutive options do not touch. Both are
     * structure, not field-label attributes, so this profile keeps a narrow
     * renderer override.
     */
    private static function renderChoiceGroup(RadioGroupField|CheckboxGroupField $field, RenderContext $context, bool $radio): Html
    {
        $selected = $radio ? [$context->textValue($context->value($field))] : $context->listValues($field);
        $out = '';
        $index = 0;
        foreach ($field->choices as $optionValue => $label) {
            $controlAttributes = self::groupItemAttributes(
                $context->controlAttributes($field, $context->inputControlKind($field, $radio ? 'radio' : 'checkbox')),
                $index,
            );
            if ($radio && $field instanceof RadioGroupField) {
                $controlAttributes = [...$context->radioRequiredAttributes($field, $index), ...$controlAttributes];
            }

            $out .=
                '<label class="choice"><input'
                . $context->attrs([
                    'type' => $radio ? 'radio' : 'checkbox',
                    'name' => $radio ? $field->name : $context->htmlName($field),
                    'value' => $optionValue,
                    'checked' => in_array((string) $optionValue, $selected, true),
                    'data-kf-field' => $field->name,
                    'data-kf-value-kind' => $radio ? null : 'list',
                    ...$controlAttributes,
                ])
                . '> <span>'
                . $context->e($label)
                . '</span></label>';
            $index++;
        }
        return $context->fieldGroup($field, '<div class="stack tight">' . $out . '</div>');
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
