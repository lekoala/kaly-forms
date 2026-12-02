<?php

declare(strict_types=1);

namespace Kaly\Forms\Render;

use Kaly\Forms\Field\CheckboxField;
use Kaly\Forms\Field\CheckboxGroupField;
use Kaly\Forms\Field\ChoiceField;
use Kaly\Forms\Field\CustomElementField;
use Kaly\Forms\Field\DateField;
use Kaly\Forms\Field\DateTimeField;
use Kaly\Forms\Field\EmailField;
use Kaly\Forms\Field\Field;
use Kaly\Forms\Field\FileField;
use Kaly\Forms\Field\HiddenField;
use Kaly\Forms\Field\MultipleSelectField;
use Kaly\Forms\Field\NumericField;
use Kaly\Forms\Field\RadioGroupField;
use Kaly\Forms\Field\ReadonlyField;
use Kaly\Forms\Field\TextareaField;
use Kaly\Forms\Field\TextField;
use Kaly\Forms\Field\TimeField;

/**
 * Family of the rendered control, as opposed to the PHP field class.
 * Null means the renderer produces no single classifiable native control.
 */
enum ControlKind
{
    /** Native text-like input, including email, password, numeric and temporal inputs. */
    case Input;
    case Textarea;
    case Select;
    case Checkbox;
    case Radio;
    case File;
    /** Hidden submission input. */
    case Hidden;
    /** Non-input rendered value, such as the visible span of a readonly field. */
    case Display;
    /** Custom element control; it is not forced into a native input category. */
    case Custom;

    /**
     * Compatibility fallback for renderers written before control kinds existed.
     * Default renderers pass their actual kind explicitly instead of relying on this map.
     */
    public static function defaultFor(Field $field): ?self
    {
        return match (true) {
            $field instanceof TextareaField => self::Textarea,
            $field instanceof ChoiceField, $field instanceof MultipleSelectField => self::Select,
            $field instanceof CheckboxField, $field instanceof CheckboxGroupField => self::Checkbox,
            $field instanceof RadioGroupField => self::Radio,
            $field instanceof FileField => self::File,
            $field instanceof HiddenField => self::Hidden,
            $field instanceof ReadonlyField => self::Display,
            $field instanceof CustomElementField => self::Custom,
            $field instanceof TextField,
            $field instanceof EmailField,
            $field instanceof DateField,
            $field instanceof TimeField,
            $field instanceof DateTimeField,
            $field instanceof NumericField,
                => self::Input,
            default => null,
        };
    }
}
