# Actual CSS integration

`kaly-forms` ships an optional Actual CSS rendering profile. It emits the class
and choice-control structure documented by Actual CSS, but it does **not**
require, install or distribute Actual CSS. The stylesheet remains owned by the
application.

The profile has been exercised with the vendored **Actual CSS 0.22.0**
stylesheet in `examples/actual-css/`. Treat that version as the tested baseline;
re-check the visual showcase before adopting a different upstream version.

## Minimal plain-PHP integration

```php
use Kaly\Forms\FormFactory;
use Kaly\Forms\Theme\ActualProfile;

$forms = new FormFactory(profile: ActualProfile::create());

$form = $forms->create(
    name: 'company',
    action: '/company',
    children: [
        // ordinary kaly-forms fields
    ],
);

// In a plain PHP template:
echo $form;
```

Include Actual CSS in the page yourself, for example:

```html
<link rel="stylesheet" href="/assets/actual-css/0.22.0/actual.full.min.css">
```

Actual CSS 0.22.0 uses `color-scheme` and `light-dark()` rather than
`prefers-color-scheme` media queries. Its default `:root` rule follows the
operating system automatically, while `<html data-theme="light">` or
`<html data-theme="dark">` is the explicit application-controlled override.
The showcase exercises that explicit root mechanism; applications should avoid
redeclaring a competing `:root { color-scheme: ... }` rule after the library.

There is no separate `ActualRenderer` and no JavaScript runtime requirement.
`ActualProfile::create()` composes the existing `HtmlRenderer` machinery with:

- `ActualTheme` decoration (`input`, `textarea`, `select`, `check`, `radio`,
  `field-*`, `required-mark`, actions and error classes);
- the default node renderers for ordinary controls;
- narrow structural overrides only where Actual CSS documents different choice
  markup: standalone checkboxes, radio groups and checkbox groups use `.choice`,
  with `.stack.tight` spacing for groups.

The `data-kf-*` progressive-enhancement contract, escaping, ids, labels,
help/error associations and server-side state semantics are the same as in the
default profile.

## Extending the profile

The returned `RenderProfile` remains the normal extension point. Register custom
semantic fields or replace one structural renderer at the composition root:

```php
$profile = ActualProfile::create();
$profile->renderers->register(MoneyField::class, $renderMoney(...));

$forms = new FormFactory(profile: $profile);
```

For grouped custom choices, `RenderContext::groupItemControlAttributes()`
centralizes per-item ids, keeps generated help/error descriptions on the
fieldset and preserves explicit descriptions on the controls.
`RenderContext::radioRequiredAttributes()` preserves the native/deferred
required contract for single-choice groups. `fieldGroup()` accepts optional
fieldset attributes when a custom structure needs a documented design-system
composition such as `flush stack`.

## Theme-only composition

Applications that intentionally provide their own choice-control structure can
reuse only the decoration layer:

```php
use Kaly\Forms\Render\NodeRendererRegistry;
use Kaly\Forms\Render\RenderProfile;
use Kaly\Forms\Theme\ActualTheme;

$profile = new RenderProfile(new ActualTheme(), NodeRendererRegistry::defaults());
```

Do not use this lighter composition expecting correct Actual CSS choice layout:
the theme cannot turn unclassed radio/checkbox labels into `.choice` structures
because that is markup structure, not decoration.

## Reference showcase

`examples/actual-css/index.php` renders the complete field pack through the
default and Actual CSS profiles from the same definition and `FormState`. It is
the visual reference for selects, radio groups, checkbox spacing, invalid
states, required markers, disabled controls, escaping and custom choice cards.
