<?php

declare(strict_types=1);

namespace Kaly\Forms\Examples\ActualCss;

use Kaly\Forms\Html;
use Kaly\Forms\Node\FormNode;
use Kaly\Forms\Render\ControlKind;
use Kaly\Forms\Render\RenderContext;

/**
 * Two structures for the same custom semantic field: ordinary radio labels for
 * the plain profile and Actual CSS choice cards for the design-system profile.
 */
final class DeliveryAddressRenderer
{
    public static function plain(FormNode $node, RenderContext $context): Html
    {
        /** @var DeliveryAddressField $field */ $field = $node;
        return self::render($field, $context, cards: false);
    }

    public static function cards(FormNode $node, RenderContext $context): Html
    {
        /** @var DeliveryAddressField $field */ $field = $node;
        return self::render($field, $context, cards: true);
    }

    private static function render(DeliveryAddressField $field, RenderContext $context, bool $cards): Html
    {
        $selected = $context->textValue($context->value($field));
        $out = '';
        $index = 0;
        foreach ($field->choices as $optionValue => $choice) {
            $controlAttributes = $context->controlAttributes($field, ControlKind::Radio);
            unset($controlAttributes['aria-describedby']); // the fieldset owns help/error associations
            $controlAttributes = self::groupItemAttributes($controlAttributes, $index);

            $out .=
                '<label'
                . ($cards ? ' class="choice-card"' : '')
                . '><input'
                . $context->attrs([
                    'type' => 'radio',
                    'name' => $field->name,
                    'value' => $optionValue,
                    'checked' => (string) $optionValue === $selected,
                    ...$context->radioRequiredAttributes($field, $index),
                    'data-kf-field' => $field->name,
                    ...$controlAttributes,
                ])
                . '>';
            if ($cards) {
                $out .=
                    '<strong>'
                    . $context->e($choice['label'])
                    . '</strong>'
                    . '<span class="muted">'
                    . $context->e($choice['detail'])
                    . '</span>';
            } else {
                $out .= ' ' . $context->e($choice['label'] . ' — ' . $choice['detail']);
            }
            $out .= '</label>';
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
