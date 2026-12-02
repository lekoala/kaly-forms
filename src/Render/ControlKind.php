<?php

declare(strict_types=1);

namespace Kaly\Forms\Render;

/**
 * Family of the rendered control, as opposed to the PHP field class.
 * Null means the renderer produces no single classifiable native control,
 * or that a custom renderer did not declare what it emits.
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
}
