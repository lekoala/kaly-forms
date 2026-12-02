<?php

declare(strict_types=1);

namespace Kaly\Forms\Examples\ActualCss;

use Kaly\Forms\Field\DateField;
use Kaly\Forms\Interaction\Condition;

/**
 * Example substitution for the semantic date concept. The renderer and the
 * form definition do not need to know which concrete date field is used.
 */
final class ShowcaseDateField extends DateField
{
    /** @param array<string,string|int|float|bool|null> $attributes */
    public static function create(
        string $name,
        ?string $label = null,
        ?string $help = null,
        bool $required = false,
        ?string $min = null,
        ?string $max = null,
        array $attributes = [],
        ?Condition $visibleWhen = null,
    ): self {
        return new self($name, $label, $help, $required, $min, $max, $attributes, $visibleWhen);
    }

    /** @param array<string,string|int|float|bool|null> $attributes */
    public function __construct(
        string $name,
        ?string $label = null,
        ?string $help = null,
        bool $required = false,
        ?string $min = null,
        ?string $max = null,
        array $attributes = [],
        ?Condition $visibleWhen = null,
    ) {
        $attributes += ['data-showcase-date' => 'native'];
        parent::__construct(
            name: $name,
            label: $label,
            help: $help,
            required: $required,
            min: $min,
            max: $max,
            attributes: $attributes,
            visibleWhen: $visibleWhen,
        );
    }
}
