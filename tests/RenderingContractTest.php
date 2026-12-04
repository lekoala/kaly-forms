<?php

declare(strict_types=1);

namespace Kaly\Forms\Tests;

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
use Kaly\Forms\Field\PasswordField;
use Kaly\Forms\Field\RadioGroupField;
use Kaly\Forms\Field\ReadonlyField;
use Kaly\Forms\Field\TextareaField;
use Kaly\Forms\Field\TextField;
use Kaly\Forms\Field\TimeField;
use Kaly\Forms\Fields;
use Kaly\Forms\FormError;
use Kaly\Forms\FormFactory;
use Kaly\Forms\FormState;
use Kaly\Forms\Html;
use Kaly\Forms\Interaction\Condition;
use Kaly\Forms\Node\FormNode;
use Kaly\Forms\Render\ControlKind;
use Kaly\Forms\Render\DefaultTheme;
use Kaly\Forms\Render\FormTheme;
use Kaly\Forms\Render\NodeRendererRegistry;
use Kaly\Forms\Render\RenderContext;
use Kaly\Forms\Render\RenderPart;
use Kaly\Forms\Render\RenderProfile;
use Kaly\Forms\Render\RequiredMarkerProvider;
use Kaly\Forms\Render\ThemeContext;
use PHPUnit\Framework\TestCase;

final class RenderingContractTest extends TestCase
{
    public function testControlKindMatchesTheDefaultRenderedMarkup(): void
    {
        $fields = new Fields();
        $theme = new ControlKindProbeTheme();
        $form = (new FormFactory(profile: new RenderProfile($theme, NodeRendererRegistry::defaults())))->create(
            name: 'kinds',
            action: '/kinds',
            children: [
                $fields->text('text'),
                $fields->email('email'),
                $fields->password('password'),
                $fields->textarea('textarea'),
                $fields->choice('choice', choices: ['a' => 'A']),
                $fields->multipleSelect('multiple', choices: ['a' => 'A']),
                $fields->checkbox('checkbox'),
                $fields->checkboxGroup('checkboxes', choices: ['a' => 'A']),
                $fields->radio('radio', choices: ['a' => 'A']),
                $fields->date('date'),
                $fields->time('time'),
                $fields->dateTime('datetime'),
                $fields->numeric('number'),
                $fields->file('file'),
                $fields->hidden('hidden'),
                $fields->readonly('readonly'),
                $fields->customElement('custom', 'x-widget'),
            ],
        );

        $form->toHtml();

        $expected = [
            TextField::class => ControlKind::Input,
            EmailField::class => ControlKind::Input,
            PasswordField::class => ControlKind::Input,
            TextareaField::class => ControlKind::Textarea,
            ChoiceField::class => ControlKind::Select,
            MultipleSelectField::class => ControlKind::Select,
            CheckboxField::class => ControlKind::Checkbox,
            CheckboxGroupField::class => ControlKind::Checkbox,
            RadioGroupField::class => ControlKind::Radio,
            DateField::class => ControlKind::Input,
            TimeField::class => ControlKind::Input,
            DateTimeField::class => ControlKind::Input,
            NumericField::class => ControlKind::Input,
            FileField::class => ControlKind::File,
            HiddenField::class => ControlKind::Hidden,
            ReadonlyField::class => ControlKind::Display,
            CustomElementField::class => ControlKind::Custom,
        ];
        foreach ($expected as $class => $kind) {
            $this->assertContains($kind, $theme->kinds[$class] ?? [], $class);
        }
    }

    public function testTextControlKindReflectsTheEffectiveInputType(): void
    {
        $fields = new Fields();
        $theme = new ControlKindProbeTheme();
        $form = (new FormFactory(profile: new RenderProfile($theme, NodeRendererRegistry::defaults())))->create(
            name: 'input-kinds',
            action: '/input-kinds',
            children: [
                $fields->text('attachment', inputType: 'file'),
                $fields->text('mirror', inputType: 'hidden'),
                $fields->text('override', attributes: ['type' => 'file']),
                $fields->text('search', inputType: 'search'),
            ],
        );

        $html = (string) $form;

        $this->assertSame([ControlKind::File], $theme->kindsByName['attachment'] ?? []);
        $this->assertSame([ControlKind::Hidden], $theme->kindsByName['mirror'] ?? []);
        $this->assertSame([ControlKind::File], $theme->kindsByName['override'] ?? []);
        $this->assertSame([ControlKind::Input], $theme->kindsByName['search'] ?? []);
        $this->assertSame(2, substr_count($html, 'type="file"'));
    }

    public function testInputControlKindReflectsTypeOverridesAcrossInputRenderers(): void
    {
        $fields = new Fields();
        $theme = new ControlKindProbeTheme();
        $form = (new FormFactory(profile: new RenderProfile($theme, NodeRendererRegistry::defaults())))->create(
            name: 'type-overrides',
            action: '/type-overrides',
            children: [
                $fields->email('emailFile', attributes: ['type' => 'file']),
                $fields->date('dateHidden', attributes: ['type' => 'hidden']),
                $fields->file('fileText', attributes: ['type' => 'text']),
                $fields->hidden('hiddenText', attributes: ['type' => 'text']),
                $fields->checkbox('checkboxText', attributes: ['type' => 'text']),
                $fields->radio('radioText', choices: ['a' => 'A'], attributes: ['type' => 'text']),
                $fields->checkboxGroup('checkboxesText', choices: ['a' => 'A'], attributes: ['type' => 'text']),
            ],
        );

        $form->toHtml();

        $this->assertSame([ControlKind::File], $theme->kindsByName['emailFile'] ?? []);
        $this->assertSame([ControlKind::Hidden], $theme->kindsByName['dateHidden'] ?? []);
        $this->assertSame([ControlKind::Input], $theme->kindsByName['fileText'] ?? []);
        $this->assertSame([ControlKind::Input], $theme->kindsByName['hiddenText'] ?? []);
        $this->assertSame([ControlKind::Input], $theme->kindsByName['checkboxText'] ?? []);
        $this->assertSame([ControlKind::Input], $theme->kindsByName['radioText'] ?? []);
        $this->assertSame([ControlKind::Input], $theme->kindsByName['checkboxesText'] ?? []);
    }

    public function testPasswordInputsNeverRestituteValuesThroughTypeOverridesOrCase(): void
    {
        $fields = new Fields();
        $form = (new FormFactory())->create(name: 'passwords', action: '/passwords', children: [
            $fields->text('uppercase', inputType: 'PASSWORD'),
            $fields->text('effective', inputType: 'text', attributes: ['type' => 'password']),
            $fields->text('semantic', inputType: 'password', attributes: ['type' => 'text']),
            $fields->password('native', attributes: ['type' => 'text']),
            $fields->email('maskedEmail', attributes: ['type' => 'password']),
        ]);

        $html = (string) $form->withState(FormState::from(values: [
            'uppercase' => 'value-one',
            'effective' => 'value-two',
            'semantic' => 'value-three',
            'native' => 'value-four',
            'maskedEmail' => 'value-five',
        ]));

        foreach (['value-one', 'value-two', 'value-three', 'value-four', 'value-five'] as $value) {
            $this->assertStringNotContainsString($value, $html);
        }
        $this->assertStringContainsString('type="PASSWORD"', $html);
        $this->assertSame(4, substr_count($html, 'type="password"') + substr_count($html, 'type="text"'));
    }

    public function testCustomRendererCanDeclareItsActualControlKind(): void
    {
        $renderers = NodeRendererRegistry::defaults();
        $renderers->register(ContractMoneyField::class, static function (FormNode $node, RenderContext $context): Html {
            /** @var ContractMoneyField $field */ $field = $node;
            $control =
                '<input'
                . $context->attrs([
                    'type' => 'text',
                    'inputmode' => 'decimal',
                    'id' => $context->controlId($field),
                    'name' => $field->name,
                    ...$context->controlAttributes($field, ControlKind::Input),
                ])
                . '>';
            return $context->fieldRow($field, $control);
        });
        $theme = new ControlKindProbeTheme();
        $form = (new FormFactory(profile: new RenderProfile($theme, $renderers)))->create(
            name: 'money-form',
            action: '/money',
            children: [new ContractMoneyField('amount', label: 'Amount')],
        );

        $html = (string) $form;

        $this->assertSame([ControlKind::Input], $theme->kinds[ContractMoneyField::class] ?? []);
        $this->assertStringContainsString('id="kf-money-form-amount"', $html);
    }

    public function testLegacyCustomRendererKeepsWorkingWithoutControlKind(): void
    {
        $renderers = NodeRendererRegistry::defaults();
        $renderers->register(TextField::class, static function (FormNode $node, RenderContext $context): Html {
            /** @var TextField $field */ $field = $node;
            $control = '<output' . $context->attrs($context->controlAttributes($field)) . '>0</output>';
            return $context->fieldRow($field, $control);
        });
        $theme = new ControlKindProbeTheme();
        $form = (new FormFactory(profile: new RenderProfile($theme, $renderers)))->create(
            name: 'money-form',
            action: '/money',
            children: [new TextField('amount', label: 'Amount')],
        );

        $html = (string) $form;

        $this->assertSame([null], $theme->kinds[TextField::class] ?? []);
        $this->assertStringContainsString('<output', $html);
    }

    public function testRequiredMarkerIsAvailableInLabelsAndLegendsWithoutChangingLabelEscaping(): void
    {
        $fields = new Fields();
        $theme = new RequiredMarkerTheme();
        $form = (new FormFactory(profile: new RenderProfile($theme, NodeRendererRegistry::defaults())))->create(
            name: 'requireds',
            action: '/requireds',
            children: [
                $fields->text('name', label: '<b>Name</b>', required: true),
                $fields->text('optional', label: 'Optional'),
                $fields->radio('level', label: 'Level', choices: ['a' => 'A', 'b' => 'B'], required: true),
                $fields->text('company', label: 'Company', required: true, visibleWhen: Condition::equals('kind', 'pro')),
            ],
        );

        $html = (string) $form;

        $marker = '<span class="required-mark" aria-hidden="true">*</span>';
        $this->assertStringContainsString('&lt;b&gt;Name&lt;/b&gt;' . $marker, $html);
        $this->assertStringContainsString('<legend class="field-label">Level' . $marker . '</legend>', $html);
        $this->assertStringNotContainsString('Optional' . $marker, $html);
        $this->assertSame(3, substr_count($html, 'required-mark'));
        $this->assertMatchesRegularExpression('/<input[^>]+name="name"[^>]+required/', $html);
        $this->assertMatchesRegularExpression('/<input[^>]+type="radio"[^>]+required/', $html);
        $this->assertStringContainsString('data-kf-required', $html);
        $this->assertStringNotContainsString('aria-label="required"', $html);
    }

    public function testConditionallyRequiredControlsKeepAccessibleRequiredMetadata(): void
    {
        $fields = new Fields();
        $form = (new FormFactory())->create(name: 'conditional-required', action: '/conditional-required', children: [
            $fields->text('company', label: 'Company', required: true, visibleWhen: Condition::equals('kind', 'pro')),
            $fields->radio('level', label: 'Level', choices: ['a' => 'A'], required: true, visibleWhen: Condition::equals('kind', 'pro')),
            $fields->checkboxGroup(
                'channels',
                label: 'Channels',
                choices: ['email' => 'Email'],
                required: true,
                visibleWhen: Condition::equals('kind', 'pro'),
            ),
            $fields->checkbox('terms', label: 'Terms', required: true, visibleWhen: Condition::equals('kind', 'pro')),
        ]);

        $html = (string) $form;

        $this->assertMatchesRegularExpression(
            '/<input(?=[^>]*name="company")(?=[^>]*data-kf-required)(?=[^>]*aria-required="true")[^>]*>/',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/<input(?=[^>]*name="level")(?=[^>]*data-kf-required)(?=[^>]*aria-required="true")[^>]*>/',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/<input(?=[^>]*name="terms")(?=[^>]*data-kf-required)(?=[^>]*aria-required="true")[^>]*>/',
            $html,
        );
        $this->assertDoesNotMatchRegularExpression('/<input(?=[^>]*name="terms")(?=[^>]*\srequired[\s>])[^>]*>/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input(?=[^>]*name="channels\[\]")(?=[^>]*aria-required)[^>]*>/', $html);
    }

    public function testGroupItemsPreserveExplicitThemeAndFieldAriaDescriptions(): void
    {
        $fields = new Fields();
        $theme = new class extends DefaultTheme {
            public function attributes(RenderPart $part, ?FormNode $node, ThemeContext $context): array
            {
                $attributes = parent::attributes($part, $node, $context);
                if ($part === RenderPart::Control && $node instanceof RadioGroupField) {
                    $attributes['aria-describedby'] = 'theme-note';
                }
                return $attributes;
            }
        };
        $form = (new FormFactory(profile: new RenderProfile($theme, NodeRendererRegistry::defaults())))->create(
            name: 'aria',
            action: '/aria',
            children: [
                $fields->radio('themed', label: 'Themed', choices: ['a' => 'A', 'b' => 'B'], help: 'Pick one'),
                $fields->radio('fielded', label: 'Fielded', choices: ['a' => 'A', 'b' => 'B'], help: 'Pick one', attributes: [
                    'aria-describedby' => 'field-note',
                ]),
            ],
        )->withState(FormState::from(errors: [
            new FormError('Choose one', 'themed'),
            new FormError('Choose one', 'fielded'),
        ]));

        $html = (string) $form;

        $this->assertSame(2, substr_count($html, 'aria-describedby="theme-note"'));
        $this->assertSame(2, substr_count($html, 'aria-describedby="field-note"'));
        $this->assertStringContainsString('aria-describedby="kf-aria-themed-help kf-aria-themed-error-0"><legend>', $html);
        $this->assertStringContainsString('aria-describedby="kf-aria-fielded-help kf-aria-fielded-error-0"><legend>', $html);
        $this->assertSame(1, substr_count($html, 'aria-describedby="kf-aria-themed-help'));
        $this->assertSame(1, substr_count($html, 'aria-describedby="kf-aria-fielded-help'));
    }

    public function testHiddenSubmissionMirrorsAreNotDecoratedAsVisibleControls(): void
    {
        $fields = new Fields();
        $theme = new class implements FormTheme {
            public function attributes(RenderPart $part, ?FormNode $node, ThemeContext $context): array
            {
                if ($part !== RenderPart::Control) {
                    return [];
                }
                $kind = $context->controlKind();
                return ['class' => 'kind-' . strtolower($kind === null ? 'none' : $kind->name)];
            }
        };
        $form = (new FormFactory(profile: new RenderProfile($theme, NodeRendererRegistry::defaults())))->create(
            name: 'mirrors',
            action: '/mirrors',
            children: [
                $fields->hidden('opaque'),
                $fields->readonly('reference', label: 'Reference'),
                $fields->customElement('date', 'date-picker', label: 'Date'),
            ],
        );

        $html = (string) $form->withState(FormState::from([
            'opaque' => 'hidden-value',
            'reference' => 'REF-1',
            'date' => '2026-01-01',
        ]));

        $this->assertMatchesRegularExpression('/<input name="opaque" type="hidden" value="hidden-value" class="kind-hidden">/', $html);
        $this->assertStringContainsString(
            '<span id="kf-mirrors-reference" aria-labelledby="kf-mirrors-reference-label" class="kind-display">REF-1</span>',
            $html,
        );
        $this->assertMatchesRegularExpression('/<input type="hidden" name="reference" value="REF-1">/', $html);
        $this->assertMatchesRegularExpression(
            '/<input type="hidden" name="date" value="2026-01-01" data-kf-mirror-for="kf-mirrors-date" data-kf-field="date">/',
            $html,
        );
        $this->assertStringContainsString(
            '<date-picker id="kf-mirrors-date" data-kf-field="date" value="2026-01-01" class="kind-custom"></date-picker>',
            $html,
        );
    }

    public function testGlobalAndFieldErrorsKeepDistinctThemeNodes(): void
    {
        $fields = new Fields();
        $theme = new class implements FormTheme {
            /** @var list<bool> */
            public array $errorNodeWasNull = [];

            public function attributes(RenderPart $part, ?FormNode $node, ThemeContext $context): array
            {
                if ($part === RenderPart::Errors) {
                    $this->errorNodeWasNull[] = $node === null;
                }
                return [];
            }
        };
        $form = (new FormFactory(profile: new RenderProfile($theme, NodeRendererRegistry::defaults())))->create(
            name: 'errors',
            action: '/errors',
            children: [$fields->text('name', label: 'Name')],
        );

        $html = (string) $form->withState(FormState::from(errors: [
            new FormError('Global problem'),
            new FormError('Field problem', 'name'),
        ]));

        $this->assertSame([true, false], $theme->errorNodeWasNull);
        $this->assertSame(1, substr_count($html, 'role="alert"'));
    }
}

final class ControlKindProbeTheme implements FormTheme
{
    /** @var array<class-string<FormNode>, list<ControlKind|null>> */
    public array $kinds = [];

    /** @var array<string, list<ControlKind|null>> */
    public array $kindsByName = [];

    public function attributes(RenderPart $part, ?FormNode $node, ThemeContext $context): array
    {
        if ($part === RenderPart::Control && $node !== null) {
            $this->kinds[$node::class][] = $context->controlKind();
            if ($node instanceof Field) {
                $this->kindsByName[$node->name][] = $context->controlKind();
            }
        }
        return [];
    }
}

final class RequiredMarkerTheme extends DefaultTheme implements RequiredMarkerProvider
{
    public function attributes(RenderPart $part, ?FormNode $node, ThemeContext $context): array
    {
        return match ($part) {
            RenderPart::Label, RenderPart::Legend => ['class' => 'field-label'],
            default => parent::attributes($part, $node, $context),
        };
    }

    public function requiredMarker(Field $field, ThemeContext $context): Html
    {
        return new Html('<span class="required-mark" aria-hidden="true">*</span>');
    }
}

final class ContractMoneyField extends Field {}
