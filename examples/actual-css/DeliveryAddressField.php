<?php

declare(strict_types=1);

namespace Kaly\Forms\Examples\ActualCss;

use Kaly\Forms\Field\Field;
use Kaly\Forms\Interaction\Condition;
use Kaly\Forms\Validation\InChoices;
use Kaly\Forms\Validation\Required;

/**
 * Application-specific single-choice field with structured card content.
 * Renderers decide whether the same semantic choices are plain radios or cards.
 */
final class DeliveryAddressField extends Field
{
    /**
     * @param array<string,array{label:string,detail:string}> $choices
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
