# Design decisions and non-goals

## Why not Symfony Form as the core model?

Symfony Form solves a broader problem: bidirectional data mapping, normalized/model/view data, transformers, nested object graphs, form types, extensions, events and theming.

Those features are useful when an application needs them. `kaly-forms` deliberately starts with a narrower goal: server-rendered form presentation and interaction metadata over values + errors supplied by the application.

Using Symfony Form as a third-party library or migration bridge remains valid.

## Structural rules vs application validation

`kaly-forms` ships small structural rules so a light application can validate a
submission and project the same constraints to native HTML. `StructuralValidator`
is an **optional standalone** validator for that purpose.

An application that already owns validation (Kaly, Symfony Validator, a domain
service, ...) must keep that layer as the server authority and pass its result
into `FormState` as `FormError` objects. Running both validators on the same
submission is allowed but must be deliberate. The library never requires the
structural layer and the application layer to stay automatically synchronized:
rich server validation and HTML constraints overlap, and pretending they must
always match would turn the form into a business-rule source of truth.

The boundary is:

```text
Field structural metadata  -> HTML constraints -> StructuralValidator (optional)
Application validation     -> authoritative
```

## Why not infer the UI from an input DTO?

A PHP type can describe accepted data but cannot fully describe presentation.

For example, `string $country` does not answer whether the UI should be:

- text input;
- select;
- searchable autocomplete;
- custom element;
- conditionally visible field.

Presentation therefore remains an explicit form definition rather than annotations/reflection on request DTOs.

## Why self-rendering?

The common case should be ergonomic:

```php
<?= $form ?>
```

But `Form` does not construct HTML itself; it delegates to the injected renderer. This keeps definitions reusable across themes/frameworks.

## Why no wizard abstraction?

Multi-step flows are workflows with domain/application state. Treating them as a generic form feature would pull persistence, transitions, guards and resumability into the forms package.

## Why no JavaScript framework?

The library exposes interaction semantics. Consumers choose vanilla JS, sco-pe, custom elements, Alpine, Stimulus or another enhancer.

## Why no automatic ORM binding?

A form is not an entity editor. Accepted input should be transformed into an application command/use case explicitly. This avoids coupling presentation to persistence and prevents accidental partial entity mutation.

## What would justify expanding the core?

A feature should normally satisfy all of these:

1. it appears in several unrelated real forms;
2. it cannot be expressed cleanly as a custom field/renderer/application helper;
3. it belongs to presentation/interaction rather than HTTP/domain/workflow;
4. its lifecycle can remain explicit and framework-independent.

## Why control kinds instead of more render parts?

The first Actual CSS integration had to use `instanceof` in its theme because
one `RenderPart::Control` decorates inputs, textareas, selects, checkboxes,
radios, files, hidden controls, readonly displays and custom elements. That was
real friction, but adding one render part per family would have made composite
and custom markup harder, not simpler: a field can emit zero, one or several
controls, and hidden mirrors are not visible controls at all.

`ControlKind` is therefore renderer-supplied metadata on `ThemeContext`, not a
field-classification API. The renderer that emits a control says what it emitted;
a custom renderer can pass the kind to `controlAttributes()`, and unknown custom
renderers can honestly expose `null`. Themes stay declarative without turning
`RenderPart` into a markup matrix.

Radio/checkbox item labels were re-examined separately. Actual CSS does not
fully implement its documented choice layout with the standard unclassed
`<label><input …> text</label>` markup: `.check`/`.radio` style the input,
`.choice` owns the label layout, and `.stack.tight`/`.cluster` compose spacing
between consecutive options. A new item-label or option-list render part could
avoid the renderer override, but it would either change output for existing
label themes or require a parallel opt-in decoration API. With only one
demonstrated design system needing it, the narrow structural renderer override
remains the smaller and more compatible extension point.

The reusable helpers added to `RenderContext` are different in kind: they do
not create a rendering role or policy. They centralize effective input-type
classification, password-value omission and group-item id/aria plumbing so
custom input or choice renderers do not have to duplicate security- and
accessibility-sensitive logic.

## Why ship an Actual CSS profile but no design-system dependency?

The first Actual CSS integration was deliberately a copyable example. Once a
second real consumer copied the same classes, the stable part crossed the
threshold for reuse: class names per `RenderPart`, required-marker markup, and
the narrow `.choice`/`.stack.tight` structures required by Actual CSS. Those
parts now ship as `Kaly\Forms\Theme\ActualTheme` and `ActualProfile`.

This does not invert the dependency direction. Actual CSS remains responsible
for visual design and distribution of its stylesheet; kaly-forms only emits
HTML and state metadata. `ActualProfile` is a composition of the existing
`HtmlRenderer` extension points, not a parallel form renderer, and applications
that do not use Actual CSS never load or install anything else.

Example-specific pieces stay examples: semantic card/chip fields and their
renderers belong to the showcase/application. Likewise no `FormErrors` helper
is promoted merely to convert framework violations: `FormError` and `FormState`
are already the generic framework-independent error boundary, while Kaly (or
another validator) conversion remains an optional adapter owned outside the
core.

## Why a required-marker provider instead of field metadata?

Asterisks and other markers are presentation policy, so `requiredMark` does not
belong on every semantic field. Decorating the existing label/legend with a
class is sufficient for a CSS pseudo-element and remains the smallest solution.
The observed Actual CSS contract, however, requires real child markup
(`<span class="required-mark" aria-hidden="true">`) inside labels. Attributes
cannot express that, while letting `FormTheme` return arbitrary label HTML would
make it a second renderer.

The optional `RequiredMarkerProvider` interface is the narrow compromise: the
theme/profile decides whether a marker exists and what trusted renderer-generated
markup it uses; default row/group renderers still own insertion, escaping of the
label text, labels/legends and associations. The semantic required rule remains
the accessible indication, so the visual marker can be `aria-hidden`.

## Why FieldTypes instead of a container in Form?

An application should be able to decide late which concrete implementation represents a standard UI concept (a date is a native input here, a calendar picker there) without the form knowing that decision. A container inside `Form` would make the form a service locator and tie the library to a container API.

Instead, field creation is an explicit seam with independent axes:

```text
FieldTypes
    concept requested → concrete Field implementation/factory

NodeRendererRegistry
    node → HTML structure

FormTheme
    rendering role → classes/attributes
```

The rule:

> Substitute the renderer when only the markup changes; substitute the field through `FieldTypes` when the model itself changes; change the theme when only decoration changes.

Visibility is presentation state: it may neutralize structural constraints of inactive fields, but submitted values are never filtered by it. Not rendered, not validated and not accepted stay three separate decisions; only the application defines what it accepts.

```php
// Same model, different markup.
$renderers->register(DateField::class, new CalendarDateFieldRenderer());

// Different model: extra interaction semantics.
$types->register(DateField::class, fn(...): Field => new CalendarDateField(...));
```

`Fields` is the typed authoring API (`$fields->date(...)`); `FieldTypes` is the composition/extensibility API configured once at the composition root. Factories are plain closures, so a factory needing a service captures it from the composition scope instead of the field resolving it:

```php
$types->register(
    DirectoryField::class,
    static fn(string $name, ?string $label = null): Field => new DirectoryField($name, $label, $countries),
);
```

`FieldTypes` is therefore deliberately mutable during composition, with `FieldTypes::defaults()` giving tests a fresh registry instead of a shared singleton. No `freeze()`/`lock()` until a real use case needs it.

Factories stay closures for now; introduce a `FooFieldSpec` only when a signature becomes painful to replicate, needs real normalization, or several substantial implementations must share exactly the same contract.

## Why separate field types instead of option flags?

`ChoiceField`, `RadioGroupField`, `MultipleSelectField` and `CheckboxGroupField` stay distinct because their submitted value (`string|null` vs `list<string>`), their HTML structure and their interaction differ. A `multiple: true, expanded: true` matrix on one type drifts toward a behavior matrix where one class means many things.

`ConfirmedPasswordField` is deliberately not a core field either: two `PasswordField` controls in a `Group` plus cross-validation compose the same UI. If that ever feels painful, the composition seam needs work, not another class. Same reasoning keeps tabs and toggles as nodes and interactions rather than fields.
