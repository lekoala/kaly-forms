<?php

declare(strict_types=1);

namespace Kaly\Forms\Theme;

use Kaly\Forms\Field\CheckboxField;
use Kaly\Forms\Field\CheckboxGroupField;
use Kaly\Forms\Field\RadioGroupField;
use Kaly\Forms\Html;
use Kaly\Forms\Node\FormNode;
use Kaly\Forms\Render\NodeRendererRegistry;
use Kaly\Forms\Render\RenderContext;
use Kaly\Forms\Render\RenderPart;
use Kaly\Forms\Render\RenderProfile;

/**
 * Reusable Actual CSS rendering profile.
 *
 * This is a composition of the existing HtmlRenderer machinery: the shared
 * default node renderers, ActualTheme decoration, and only the narrow choice
 * control structures Actual CSS documents. It is not a separate form renderer
 * and does not require or distribute Actual CSS itself.
 */
final class ActualProfile
{
    public static function create(): RenderProfile
    {
        $renderers = NodeRendererRegistry::defaults();
        $renderers->register(CheckboxField::class, static function (FormNode $node, RenderContext $context): Html {
            /** @var CheckboxField $field */ $field = $node;
            return self::renderCheckboxControl($field, $context);
        });
        $renderers->register(RadioGroupField::class, static function (FormNode $node, RenderContext $context): Html {
            /** @var RadioGroupField $field */ $field = $node;
            return self::renderChoiceGroup($field, $context, radio: true);
        });
        $renderers->register(CheckboxGroupField::class, static function (FormNode $node, RenderContext $context): Html {
            /** @var CheckboxGroupField $field */ $field = $node;
            return self::renderChoiceGroup($field, $context, radio: false);
        });

        return new RenderProfile(new ActualTheme(), $renderers);
    }

    /**
     * Actual CSS styles the input itself through .radio/.check, but lays out
     * the wrapping label through .choice. Its documented group composition uses
     * an outer .stack.tight so consecutive options do not touch.
     */
    private static function renderChoiceGroup(RadioGroupField|CheckboxGroupField $field, RenderContext $context, bool $radio): Html
    {
        $selected = $radio ? [$context->textValue($context->value($field))] : $context->listValues($field);
        $out = '';
        foreach (array_values($field->choices) as $index => $label) {
            $optionValue = array_keys($field->choices)[$index];
            $controlAttributes = $context->groupItemControlAttributes(
                $field,
                $context->inputControlKind($field, $radio ? 'radio' : 'checkbox'),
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
        }
        return $context->fieldGroup($field, '<div class="stack tight">' . $out . '</div>');
    }

    /**
     * A standalone Actual CSS checkbox is one inline .choice control rather
     * than a text-input-style label followed by a box. The wrapper, help and
     * errors still come from RenderContext so state and accessibility ownership
     * stay unchanged.
     */
    private static function renderCheckboxControl(CheckboxField $field, RenderContext $context): Html
    {
        $control =
            '<input'
            . $context->attrs([
                'id' => $context->controlId($field),
                'name' => $field->name,
                'type' => 'checkbox',
                'value' => '1',
                'data-kf-field' => $field->name,
                'checked' => in_array($context->value($field), [true, 1, '1', 'on'], true),
                ...$context->ruleAttributes($field),
                ...$context->controlAttributes($field, $context->inputControlKind($field, 'checkbox')),
            ])
            . '>';

        $out =
            '<div'
            . $context->attrs(array_merge(
                $context->attributes(RenderPart::Field, $field),
                $context->conditionAttributes($field->visibleWhen),
            ))
            . '>';
        if ($field->label !== null) {
            $out .=
                '<label class="choice">'
                . $control
                . ' <span>'
                . $context->e($field->label)
                . $context->requiredMarker($field)
                . '</span></label>';
        } else {
            $out .= $control;
        }

        return new Html($out . $context->fieldMessages($field) . '</div>');
    }
}
