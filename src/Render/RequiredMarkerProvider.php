<?php

declare(strict_types=1);

namespace Kaly\Forms\Render;

use Kaly\Forms\Field\Field;
use Kaly\Forms\Html;

/**
 * Optional presentation hook for a required-field marker inside labels/legends.
 *
 * The returned Html is trusted renderer-generated markup. It must not be the
 * only required indication: native or deferred constraint projection remains
 * the semantic indication, so visual markers should use aria-hidden="true".
 */
interface RequiredMarkerProvider
{
    public function requiredMarker(Field $field, ThemeContext $context): ?Html;
}
