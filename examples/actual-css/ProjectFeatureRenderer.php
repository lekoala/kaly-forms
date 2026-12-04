<?php

declare(strict_types=1);

namespace Kaly\Forms\Examples\ActualCss;

use Kaly\Forms\Html;
use Kaly\Forms\Node\FormNode;
use Kaly\Forms\Render\ControlKind;
use Kaly\Forms\Render\RenderContext;

/**
 * Two structures for the same custom semantic multiple-choice field:
 * ordinary checkbox labels for the plain profile and compact Actual CSS chips.
 */
final class ProjectFeatureRenderer
{
    public static function plain(FormNode $node, RenderContext $context): Html
    {
        /** @var ProjectFeatureField $field */ $field = $node;
        return self::render($field, $context, chips: false);
    }

    public static function chips(FormNode $node, RenderContext $context): Html
    {
        /** @var ProjectFeatureField $field */ $field = $node;
        return self::render($field, $context, chips: true);
    }

    private static function render(ProjectFeatureField $field, RenderContext $context, bool $chips): Html
    {
        $selected = $context->listValues($field);
        $out = '';
        $index = 0;
        foreach ($field->choices as $optionValue => $label) {
            $controlAttributes = $context->groupItemControlAttributes($field, ControlKind::Checkbox, $index);

            $out .=
                '<label'
                . ($chips ? ' class="choice-card chip"' : '')
                . '><input'
                . $context->attrs([
                    'type' => 'checkbox',
                    'name' => $field->name . '[]',
                    'value' => $optionValue,
                    'checked' => in_array((string) $optionValue, $selected, true),
                    'data-kf-field' => $field->name,
                    'data-kf-value-kind' => 'list',
                    ...$controlAttributes,
                ])
                . '>'
                . ($chips ? '' : ' ')
                . $context->e($label)
                . '</label>';
            $index++;
        }
        if ($chips) {
            $out = '<div class="cluster">' . $out . '</div>';
        }
        return $context->fieldGroup($field, $out);
    }
}
