<?php

declare(strict_types=1);

namespace Kaly\Forms\Examples\ActualCss;

use Kaly\Forms\Field\Field;
use Kaly\Forms\Html;
use Kaly\Forms\Node\FormNode;
use Kaly\Forms\Render\ControlKind;
use Kaly\Forms\Render\FormTheme;
use Kaly\Forms\Render\RenderPart;
use Kaly\Forms\Render\RequiredMarkerProvider;
use Kaly\Forms\Render\ThemeContext;

/**
 * Copyable Actual CSS decoration profile for the framework-neutral markup.
 * It decorates roles only; structural adaptations belong to ActualProfile.
 */
final readonly class ActualTheme implements FormTheme, RequiredMarkerProvider
{
    /** @return array<string,string|int|float|bool|null> */
    public function attributes(RenderPart $part, ?FormNode $node, ThemeContext $context): array
    {
        return match ($part) {
            RenderPart::Form => ['class' => 'stack'],
            RenderPart::Field => ['class' => $context->invalid() ? 'field danger' : 'field'],
            RenderPart::Label, RenderPart::Legend => ['class' => 'field-label'],
            RenderPart::Control => ['class' => match ($context->controlKind()) {
                ControlKind::Input => 'input',
                ControlKind::Textarea => 'textarea',
                ControlKind::Select => 'select',
                ControlKind::Checkbox => 'check',
                ControlKind::Radio => 'radio',
                ControlKind::File => 'file',
                default => null,
            }],
            RenderPart::Help => ['class' => 'field-help'],
            RenderPart::Errors => ['class' => $node === null ? 'alert danger' : 'field-error'],
            RenderPart::Actions => ['class' => 'cluster form-actions'],
            RenderPart::Action => ['class' => 'btn primary'],
            RenderPart::Fieldset => ['class' => self::fieldsetClass($node, $context)],
            default => [],
        };
    }

    public function requiredMarker(Field $field, ThemeContext $context): Html
    {
        return new Html(' <span class="required-mark" aria-hidden="true">*</span>');
    }

    private static function fieldsetClass(?FormNode $node, ThemeContext $context): string
    {
        $class = $context->invalid() ? 'field field-group danger' : 'field-group';
        if ($node instanceof DeliveryAddressField) {
            $class .= ' flush stack';
        }
        return $class;
    }
}
