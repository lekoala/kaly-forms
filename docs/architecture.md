# Architecture

## What kaly-forms is

`kaly-forms` models the **presentation and interaction contract of an HTML form**.

It intentionally does not try to become the application's request mapper, domain validator, ORM mapper or workflow engine.

The core flow is:

```text
request / existing model
        ↓
application/framework mapping
        ↓
values + errors
        ↓
FormState
        ↓
Form definition + RenderProfile
        ↓
HTML
```

A consuming application may use Kaly `RequestInput`, a PSR-7 body array, Symfony Validator, its own validator, or something else entirely.

## The concepts

### Form definition

`Form` holds a tree of `FormNode` children plus `SubmitAction` actions. Three node families stay distinct:

```text
Field          submitted data (name, value, rules, conditions)
SemanticNode   meaningful content without data (Heading, Text, Fieldset, HtmlBlock)
LayoutNode     visual grouping without data (Group + Layout intention)
```

A `Group` carries composition intent (`Layouts::columns(2)`), never CSS: renderers interpret it, the model stays decoupled. `Fieldset` is different on purpose: it means real `<fieldset>` HTML with accessibility semantics.

Definitions should be safe to reuse. Submitted values and errors do not mutate them.

### Form state

`FormState` contains values and errors for one render:

```php
$state = FormState::from(
    values: $submitted,
    errors: $errors,
);

$form = $form->withState($state);
```

This makes an important distinction explicit:

```text
what the form is        !=        what the user submitted
```

### Structural rules

Rules such as required/length/email are intentionally small. They may serve two roles:

1. optional server-side structural validation;
2. projection to native HTML attributes such as `required` or `minlength`.

They are not a replacement for application/business validation.

The two layers overlap by nature, but they are distinct responsibilities:

```text
Field structural metadata
required / email / minLength / max / pattern
        |
        v
HTML constraints
        | optionally
        v
StructuralValidator
       (optional, standalone)

Application validation
cross-field / availability / ownership / domain rules
        |
        v
authoritative server validation
```

`StructuralValidator` is an optional standalone validator, convenient for a
light Slim/PSR-7 application. An application that already uses an external
validation layer should use that layer as the server authority, translate its
result into `FormError` objects and pass them into `FormState`. Do not run both
validators for the same submission unless this is intentional: the library never
claims the two layers must be synchronized automatically.

### Rendering

`Form` implements `HtmlRenderable`, so a plain PHP template can use:

```php
<?= $form ?>
```

This is convenience, not coupling: `Form::toHtml()` delegates to `RendererInterface`, and the definition carries a replaceable `RenderProfile` (theme + node renderers):

```text
Form definition
     +
FormState
     +
RenderProfile
     =
renderable Form
```

Four independent axes, each replaceable on its own:

```text
1. FieldTypes      concept → model ("which Field?")
2. FormNode tree   what the form contains
3. NodeRenderers   model → markup ("which HTML structure?")
4. Theme           roles → classes/attributes ("how is it decorated?")
```

If only styling changes, change the theme. If markup changes, change the renderer. If the model itself changes, substitute the field.

The renderer owns:

- form/row/control markup;
- escaping;
- labels/help/errors;
- action markup;
- mapping semantic node types to controls.

Decoration (classes, attributes per rendering role) belongs to the theme, which receives a small read-only context instead of the whole renderer, so the two layers cannot merge. In addition to `invalid`/`disabled`/`required`/`layout`, control decoration can expose a `ControlKind` supplied by the renderer. It describes the markup being emitted rather than the PHP field class: a substituted date implementation can still render as an input, a readonly field renders a display value plus a hidden mirror, a custom element remains `Custom`, and a composite renderer can classify each control separately.

A theme is not a second HTML renderer. When markup structure must change (for example, a design system that requires a `<label class="choice">` wrapper around every radio), replace the relevant node renderer and reuse `RenderContext` for state, ids, escaping, aria associations and recursion. `RenderContext` also centralizes effective input-type classification, password-value omission and grouped-choice item plumbing for custom renderers. When only classes/attributes change, keep the default renderers and change the theme.

Required-field presentation follows the same boundary. `required` is semantic rule metadata and projects to native or conditionally deferred constraints; when projection is deferred, singular controls and required radio groups expose `aria-required` as accessible metadata. A marker is presentation. Themes can decorate labels/legends because `ThemeContext::required()` is already exposed. If a design system requires marker markup rather than a pseudo-element, the optional `RequiredMarkerProvider` interface is the narrow structural seam shared by the default row/group renderers. Fields do not acquire presentation-only `requiredMark` properties.

This permits an application to render the same definition through Plain, Actual, Bootstrap or Tailwind profiles without changing form definitions.

### Visibility is presentation state

`visibleWhen` controls rendering and may neutralize structural constraints of inactive fields, but it never filters submitted values: not rendered, not validated and not accepted are three different concepts, and only the application decides what it accepts. An attacker can always submit a hidden field.

## Why the form renders itself

The template should not have to know the form schema.

Instead of:

```php
<?= $forms->row($form->field('email')) ?>
<?= $forms->row($form->field('password')) ?>
```

simple pages can use:

```php
<?= $form ?>
```

A richer renderer can still expose lower-level rendering APIs later if applications need selective layout control.

The important rule is:

> self-rendering is an ergonomic façade over a replaceable renderer, not HTML embedded inside the form model.

## Framework boundary

The core must not depend on:

- Kaly `HttpContext` or `RequestInput`;
- PSR-7 request objects;
- Twig/Latte;
- Doctrine/Cycle;
- a DI container;
- a router;
- a CSRF implementation.

Framework adapters may bridge these concerns explicitly. Optional adapters under
`Kaly\Forms\Bridge\*` (Twig, Latte) are the documented exception: each one
requires its engine as an optional dependency, is loaded only when used, and
never changes the core (`src/` outside `Bridge/`) dependency set. Engines with
explicit escaping (kaly-tpl, plain PHP) need no adapter.

## Rich forms

Rich behavior is split into two categories.

### Interaction metadata owned by the form

Examples:

- conditional visibility;
- remote option source;
- custom element identity;
- structural client hints.

The form can expose these as semantic metadata and the renderer can project them to HTML/data attributes.

### Workflow owned by the application

Examples:

- multi-step booking tunnel;
- persisted drafts;
- slot holds;
- step authorization;
- expiration;
- resumability.

Those belong outside `kaly-forms`. Each step may simply expose a form.
