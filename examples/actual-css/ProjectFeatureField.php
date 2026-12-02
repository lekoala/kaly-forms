<?php

declare(strict_types=1);

namespace Kaly\Forms\Examples\ActualCss;

use Kaly\Forms\Field\Field;
use Kaly\Forms\Interaction\Condition;
use Kaly\Forms\Validation\InChoices;
use Kaly\Forms\Validation\Required;

/**
 * Application-specific multiple-choice field for a small set of feature flags.
 * Renderers decide whether the same semantic choices are checkboxes or chips.
 */
final class ProjectFeatureField extends Field
{
    /**
     * @param array<string,string> $choices
     * @param array<string,string|int|float|bool|null> $attributes
     */
    public function __construct(
        string $name,
        ?string $label = null,
        public readonly array $choices = [],
        ?string $help = null,
        bool $required = false,
        array $attributes = [],
        ?Condition $visibleWhen = null,
        bool $strictChoices = false,
    ) {
        $rules = $required ? [new Required()] : [];
        if ($strictChoices) {
            $rules[] = new InChoices(array_keys($choices));
        }
        parent::__construct($name, $label, $help, $attributes, $rules, $visibleWhen);
    }
}
