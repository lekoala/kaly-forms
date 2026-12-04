# Defining and rendering forms

## Create a form

The library favors normal PHP objects and named arguments over a metadata language.

```php
use Kaly\Forms\Action\SubmitAction;
use Kaly\Forms\Field\EmailField;
use Kaly\Forms\Field\PasswordField;
use Kaly\Forms\FormFactory;

$forms = new FormFactory();

$form = $forms->create(
    name: 'login',
    action: '/login',
    children: [
        new EmailField(
            name: 'email',
            label: 'Email',
            required: true,
        ),
        new PasswordField(
            name: 'password',
            label: 'Password',
            required: true,
        ),
    ],
    actions: [
        new SubmitAction('login', 'Sign in'),
    ],
);
```

In a PHP template:

```php
<?= $form ?>
```

The template does not need to enumerate or understand the fields.

## Re-render submitted values and errors

```php
use Kaly\Forms\FormError;
use Kaly\Forms\FormState;

$form = $form->withState(FormState::from(
    values: [
        'email' => 'wrong@example.test',
    ],
    errors: [
        new FormError('This account cannot sign in', 'email'),
    ],
));
```

`FormState` is separate from the definition so the same form definition can be reused safely.

## Author fields through Fields

`Fields` is the public authoring API: one typed method per field with named arguments and IDE support.

```php
use Kaly\Forms\Fields;

$fields = new Fields();

$form = $forms->create(
    name: 'registration',
    action: '/registrations',
    children: [
        $fields->text(name: 'firstName', label: 'First name', required: true),
        $fields->email(name: 'email', label: 'Email', required: true),
        $fields->date(name: 'birthDate', label: 'Birth date', max: '2026-12-31'),
    ],
    actions: [new SubmitAction('save', 'Register')],
);
```

Direct construction (`new EmailField(...)`) keeps working. Prefer `Fields` in application code: it delegates to the injected `FieldTypes` registry, so the application can substitute implementations without touching form definitions.

Two independent axes, one rule: substitute the renderer when only the markup changes; substitute the field through `FieldTypes` when the model itself changes. See `decisions.md`.

## Built-in field direction

The standard pack stays in fixed categories. Separate classes exist because the submitted value, the HTML structure or the interaction differs — not as option flags on one configurable type:

```text
Text
  TextField, EmailField, PasswordField, TextareaField, HiddenField

Choice (single string)
  ChoiceField (select, optgroups), RadioGroupField (radios)

Choice (list of strings)
  MultipleSelectField (select multiple), CheckboxGroupField

Temporal (submission strings, mapping belongs to the application)
  DateField, TimeField, DateTimeField

Scalar
  CheckboxField, NumericField (string values, is_numeric check)

Presentation/submission
  ReadonlyField (displayed value + hidden canonical input)
  FileField (presentation only, never refilled)
```

Plus `CustomElementField` as the bridge for custom-element widgets.

Content nodes (not fields, constructed directly, never submitted):

- `Heading`, `Text`, `HtmlBlock` for trusted content;
- `Fieldset` for semantic grouping;
- `Group` for visual grouping with a `Layout` intention (`Layouts::stack()`, `inline()`, `columns(n)`).

## Field notes

### Names are flat

`FormState` is a flat `name => value` map. Field names cannot contain brackets, dots or whitespace: PHP would submit `user[email]` as a nested array and rewrite `a.b` or `a b` to `a_b`, so the value would never come back under the field name. Multi-value fields add `[]` to the submitted name themselves while keeping the logical name.

Generated ids are form-scoped (`kf-<form>-<field>`, `attributes['id']` wins), with derived `-help`, `-label` and `-error-<n>` ids. Two fields that would render the same id throw a `LogicException` when the `Form` is built. Uniqueness is only guaranteed within one form.

### Choices start empty

`ChoiceField` renders a leading `<option value="">` by default, so a create form never submits the first choice implicitly; with `required: true` the browser refuses the empty option. Give it a label with `emptyLabel: 'Choose…'`, or remove it with `emptyLabel: null`.

`strictChoices: true` (choice, radio, checkbox group, multiple select) adds the `InChoices` rule: the structural validator then rejects values outside the static list. It is opt-in, and refused on remote options.

### Readonly is presentation, not trust

`ReadonlyField` preserves a value through HTML submission with a hidden input, which the client can always modify:

```text
price displayed readonly
≠
price accepted from hidden input
```

Server-side code must still derive or validate protected values. The name describes the UI, not a security property.

### Files live outside scalar values

`FileField` presents the control (`accept`, `multiple`) and switches the form to `multipart/form-data`, but uploaded files never enter `FormState::values()`. With Kaly/Slim/PSR-7, `$request->getUploadedFiles()` remains the source; the application owns the upload lifecycle. File inputs are never refilled, even after a failed submission.

`FileField(required: true)` renders native `required`, but structural validation can only enforce it when the validator knows about uploads: pass a `FilePresence` adapter (`new StructuralValidator($files)`) backed by your request's uploaded files. Without an adapter, the required-file check is skipped server-side and the application must validate the upload itself — `required` alone is not a server guarantee.

## Theme and renderer contract

The separation is deliberate:

```text
FormTheme           decorates existing markup through attributes
NodeRenderer        owns markup structure
Field               describes the semantic control and constraints
FormState           carries one render's values and errors
```

A theme never receives the renderer and never returns HTML for ordinary
`RenderPart` decoration. It receives a small `ThemeContext` with:

- `invalid()` — the node has field errors;
- `disabled()` — the field attributes contain `disabled`;
- `required()` — the field has a structural required/checked rule, including a
  conditionally deferred one;
- `layout()` — the semantic layout intention of a `Group`;
- `controlKind()` — the family of the control actually being rendered when the
  current part is `RenderPart::Control`.

`ControlKind` is renderer metadata, not a field-class alias. The default
renderers pass the kind of the markup they emit (`Input`, `Textarea`, `Select`,
`Checkbox`, `Radio`, `File`, `Hidden`, `Display` or `Custom`). Input renderers
use the effective lowercase input type, so a generic `attributes['type']`
override is reflected in `ControlKind` for single inputs and radio/checkbox
group items. This is an escape hatch, not a semantic conversion API: prefer
the field class matching the control. Password state values are never
re-emitted when either the semantic or effective input type is `password`
(case-insensitive). A custom renderer should pass the same information when it
calls `controlAttributes()`:

```php
$attrs = $context->controlAttributes($field, ControlKind::Input);
```

Input renderers can reuse the same effective-type and password-safety helpers
as the default renderers:

```php
$kind = $context->inputControlKind($field, 'text');
$value = $context->inputStateValue($field, 'text');
```

Renderers written before this hook can keep calling `controlAttributes($field)`:
they remain compatible and expose `null` instead of letting the library guess a
wrong native category from the PHP class. Composite renderers may pass a
different kind for each control they emit.

Custom radio-like single-choice renderers can also reuse
`radioRequiredAttributes($field, $index)`: it accepts any `Field`, projects
native `required` only on the first control of the group, and preserves the
conditional `data-kf-required`/`aria-required` contract. The Actual CSS
choice-cards example uses this for a custom semantic field rendered either as
plain radios or as card markup. `groupItemControlAttributes()` centralizes the
same per-item id suffixing and fieldset-owned generated help/error association
for custom radio/checkbox-like groups, while explicit descriptions stay on the
controls.

### Required markers

Requiredness remains semantic rule metadata. There is deliberately no
`requiredMark` property on every field: whether a required field shows an
asterisk, text, or nothing is presentation policy.

For many design systems, decorating the existing label or legend is enough:
`RenderPart::Label` and `RenderPart::Legend` already receive
`ThemeContext::required()`, so a theme can add a class and CSS can paint a
marker. Native `required` remains the primary semantic indication when it can
be projected. In a conditional branch, `data-kf-required` is only enhancement
metadata; the renderer also exposes `aria-required="true"` so assistive
technology does not depend on the visual marker.

When the design system requires real marker markup — Actual CSS documents a
`<span class="required-mark" aria-hidden="true">` inside the label — implement
the narrow optional `RequiredMarkerProvider` interface on the theme. This is
what the shipped `Kaly\Forms\Theme\ActualTheme` does:

```php
final readonly class ActualTheme implements FormTheme, RequiredMarkerProvider
{
    public function requiredMarker(Field $field, ThemeContext $context): Html
    {
        return new Html(' <span class="required-mark" aria-hidden="true">*</span>');
    }

    // attributes() implementation...
}
```

The default `fieldRow()` and `fieldGroup()` insert that trusted marker after the
escaped label text. It covers labels and legends of grouped controls, preserves
`for`/`id` and `aria` associations, and does not duplicate an accessible
announcement when the marker uses `aria-hidden="true"`. Do not use a visual
marker as the only indication: keep the structural rule on the field.

Requiredness has three edge cases:

- **Checkbox groups:** HTML `required` on every checkbox would mean “every box
  must be checked”, not “at least one”. The library therefore does not project
  it. State the group requirement in the legend or help text; `fieldGroup()`
  links that help through `aria-describedby`, and server validation remains
  authoritative.
- **Conditional fields:** browser-blocking native constraints are deferred as
  `data-kf-*` because a no-JavaScript client cannot know which branches the
  enhancer will hide. Singular required controls and the first radio of a
  required group still receive `aria-required="true"`; an enhancer may restore
  native `required` while the branch is visible.
- **Custom elements:** a hidden mirror cannot carry the user-facing control's
  constraint semantics. The custom element or its custom renderer must expose
  an appropriate role and required state itself (for example
  `aria-required="true"` through field attributes or text in its accessible
  description). Server-side validation remains required either way.

### Hidden controls and errors

A `HiddenField` is still rendered through `RenderPart::Control` because existing
consumers may rely on that decoration hook. It is now distinguishable through
`ControlKind::Hidden`, so a theme can opt out without the library silently
changing compatibility. Hidden mirrors owned by `ReadonlyField` and
`CustomElementField` are submission plumbing, not visible controls: they do not
receive visible-control decoration.

`RenderPart::Errors` intentionally has two meanings distinguished by the node:
`$node === null` is a form-level error summary (the renderer adds
`role="alert"`), while a field node is inline field feedback referenced by
`aria-describedby`. Errors attached to hidden, unknown or inactive fields are
surfaced with the global errors instead of disappearing.

## Custom fields

Applications should be able to define semantic fields without modifying the package.

```php
final class MoneyField extends Field
{
    public function __construct(
        string $name,
        ?string $label = null,
        public readonly string $currency = 'EUR',
    ) {
        parent::__construct($name, $label);
    }
}
```

Register the rendering policy separately on the profile renderers.
The closure receives the node plus a `RenderContext` toolkit (state, recursion, escaping, theme access):

```php
$renderers->register(
    MoneyField::class,
    static function (FormNode $node, RenderContext $context): Html {
        /** @var MoneyField $field */
        $field = $node;

        $control = new Html(/* application markup */);
        return $context->fieldRow($field, $control->value());
    },
);
```

This is the primary extension mechanism. Prefer it over core feature growth for application-specific widgets.

Application-defined semantic types can also be registered in `FieldTypes` so form definitions keep requesting the concept while the application decides the implementation:

```php
$types->register(DateField::class, fn(...): Field => new CalendarDateField(...));

$fields = new Fields($types);
$fields->date(name: 'birthDate', label: 'Birth date'); // CalendarDateField
```

`FieldTypes` is mutable during application composition; treat it as read-only once forms are being created.

## Renderer replacement

`RenderProfile` (theme + node renderers) travels with the form definition, so the same form renders through any profile:

```php
$plain = (new FormFactory())->create(name: 'registration', action: '/registrations', children: [...]);

$profile = new RenderProfile($actualTheme, $actualRenderers);
$styled = (new FormFactory(profile: $profile))->create(name: 'registration', action: '/registrations', children: [...]);
```

For Actual CSS, the reusable shipped composition is directly available:

```php
use Kaly\Forms\Theme\ActualProfile;

$styled = (new FormFactory(profile: ActualProfile::create()))->create(...);
```

The form definitions and state remain unchanged.

This is the intended seam for any design system or CSS framework. The same profile mechanism can carry Bootstrap, Tailwind, Pico, a company design system, or plain semantic HTML. Shipping `ActualProfile` does not make Actual CSS a dependency: it is only a class/markup contract, while applications own the stylesheet.

Rule of thumb: if only styling changes, change the theme; if markup structure changes, replace the node renderer. A profile is typically 90% default renderers plus a theme plus a few structural overrides.
