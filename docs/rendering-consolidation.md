# Rendering consolidation report

This report records the outcome of validating `kaly-forms` against the real
Kaly demo integration and the standalone Actual CSS showcase in
`examples/actual-css/`.

> Update: the stable rendering contract validated here has since been promoted
> to `Kaly\Forms\Theme\ActualTheme` and `ActualProfile`. The showcase now
> consumes those shipped classes; only application-specific card/chip semantic
> fields remain examples. See `integrations/actual-css.md`.

## Evidence used

The demo application integration (`lekoala/kaly-demo-app`, reference commit
`ae1b16f`) showed that the core architecture already works: the application
keeps authoritative validation, the form definition stays independent of the
design system, and no framework coupling is required. The observed friction was
limited to rendering extension points.

The standalone showcase renders the same child nodes and `FormState` through:

1. the default profile;
2. the example Actual CSS profile.

It covers the standard field pack, optgroups, groups, fieldsets, layout
intentions, required/optional/disabled/invalid states, help and errors, hidden
and readonly values, custom elements, conditional visibility metadata, initial
values and submitted values. It uses the published Actual CSS 0.22.0 stylesheet
as a versioned local asset and no frontend build pipeline.

## Comparison of extension mechanisms

| Requirement | Existing mechanism | Assessment |
| --- | --- | --- |
| Add form, wrapper, label, help, error or action classes | `FormTheme::attributes()` with `RenderPart` | Already sufficient; no structural API needed. |
| Choose `input`/`textarea`/`select`/`check`/`radio`/`file` classes | `instanceof` checks in the theme | Worked for built-in fields but described PHP classes rather than rendered markup and became unreliable with custom renderers or substituted fields. |
| Add a class to each radio/checkbox item label and compose consecutive options | Theme alone | Not sufficient: Actual CSS styles inputs with `.check`/`.radio`, lays out item labels with `.choice`, and separates consecutive options through an outer `.stack.tight` or `.cluster`. That markup is structure emitted by the group renderer, so a narrow renderer override remains the correct compatible axis. |
| Show a required marker as a CSS pseudo-element | `ThemeContext::required()` on `Label`/`Legend` | Already sufficient when the design system accepts pseudo-elements. |
| Insert Actual CSS `.required-mark` markup inside a label/legend | Theme attributes alone | Not sufficient: attributes cannot add child markup. A general label HTML hook would make the theme a second renderer. |
| Replace control markup while retaining semantics | `NodeRendererRegistry` | Sufficient and validated by the showcase, including custom semantic fields rendered as plain radios/checkboxes in one profile and as Actual CSS choice cards or chips in another. |
| Substitute a concrete implementation for a semantic field concept | `FieldTypes` | Already sufficient and validated by the date-field substitution in the showcase. |
| Distinguish global and inline errors | `RenderPart::Errors` plus `$node === null` | Sufficient; now documented and tested rather than expanded. |
| Distinguish hidden submission controls | No explicit metadata | Real gap for safe decoration; fixed through `ControlKind::Hidden` without removing the existing decoration hook. |

## Confirmed problems

1. **Control-family detection was class-based.** A real theme had to inspect
   field objects with `instanceof`. That was fragile precisely at the two
   supported extension seams: renderer replacement and field substitution.
2. **Actual CSS required-marker markup could not be produced.** CSS decoration
   was enough for pseudo-element markers, but not for the documented
   `.required-mark` span with `aria-hidden`.
3. **Hidden controls were hard to distinguish.** Themes received `Control` for
   hidden inputs but had no declarative way to know they were hidden submission
   values rather than visible controls.
4. **Group item structure is design-system structure.** Actual CSS expects a
   `label.choice` wrapper around radio/checkbox items and a layout wrapper
   between consecutive items. This is not an attribute problem and therefore
   correctly requires a renderer override.

## Improvements implemented

- Added `ControlKind` and `ThemeContext::controlKind()`.
- Default renderers now declare the control family of the markup they emit.
- `RenderContext::controlAttributes()` accepts an optional explicit kind for
  custom renderers while preserving the old one-argument call.
- Added optional `RequiredMarkerProvider`; default row/group rendering inserts
  the trusted marker after the escaped label text in labels and legends.
- Added `RenderContext::inputControlKind()` and `inputStateValue()` so custom
  input renderers can reuse effective input-type classification and
  password-value omission instead of duplicating security-sensitive logic.
- Widened `RenderContext::radioRequired()` and `radioRequiredAttributes()` to
  accept any `Field`, because the choice-cards example demonstrated that a
  custom radio-like field otherwise had to duplicate required projection when
  the final `RadioGroupField` class could not be extended.
- Conditionally required singular controls and required radio groups expose
  `aria-required` when native `required` is deferred.
- Added regression tests for control metadata, input type overrides, password
  value omission, custom renderer compatibility, required markers, conditional
  required metadata, hidden mirrors, global versus inline errors, escaping,
  accessibility associations and cross-profile choice-card/chip submission
  semantics.
- Added the comprehensive plain-PHP Actual CSS showcase, including Actual CSS
  choice cards and chips as advanced custom-component integrations. Radio and
  checkbox groups use the documented `.choice` item markup inside an outer
  `.stack.tight`, so options wrap cleanly instead of touching.

## Problems resolved without API changes

- Ordinary design-system classes were already possible through attributes.
- Radio/checkbox item wrappers and inter-option composition were solved by
  replacing only their node renderers in the example profile; no new render
  part was needed. The two overrides now share one private implementation.
- Multiple-choice ergonomics follow the upstream Actual CSS policy: use
  checkboxes or chips for a short visible set, a multi-value combobox for a
  long searchable set, and a native `<select multiple size="...">` only as the
  fallback. No upstream report or vendored stylesheet patch is needed.
- Field implementation substitution already worked through `FieldTypes`; the
  showcase proves the application definition does not change.
- Global versus field errors did not need another `RenderPart`: `$node === null`
  is now an explicit documented contract.
- Kaly error conversion remains an application-owned adapter; one use does not
  justify a package.
- Conditional constraints already defer browser-blocking native attributes and
  keep semantic metadata available to an enhancer.

## Proposals deliberately deferred

- A Kaly-side optional `ValidationResult`/`Violation` to `FormError` helper, if
  repeated use across applications justifies it. That proposal belongs to the
  Kaly repository and must stay optional.
- Any automatic DTO-to-form generation or reflection synchronization between
  request input schemas and browser hints.
- Any bridge package or mandatory dependency on Kaly, kaly-tpl or Actual CSS.
- Adapting the current `kaly-demo-app` `ActualTheme` after `kaly-forms` 0.3.0
  is published, then running its complete suite. That is release-follow-up
  integration work, not a change to this library pre-release pull request.
- Additional render parts for control families, item labels, option-list
  composition or error kinds. Current evidence does not justify that
  complexity.
- Reference enhancement JavaScript as a supported API. `assets/enhance.js`
  remains an example around the `data-kf-*` contract.

## Compatibility implications

The release is pre-1.0, but the changes are intended to be additive:

- Existing `FormTheme` implementations still implement only `attributes()`.
- Existing calls to `ThemeContext` constructor arguments remain valid; the
  control kind is a new optional trailing constructor value.
- Existing calls to `RenderContext::attributes()` and `controlAttributes()`
  remain valid because the new parameters are optional. The input type/value
  helpers are additive methods; custom renderers that do not use them keep
  working. Widening the radio-required helper parameters to `Field` is
  source-compatible for callers passing `RadioGroupField`.
- Renderers that do not declare a control kind keep working and expose `null`
  rather than an incorrect native family guessed from the PHP field class.
- `RequiredMarkerProvider` is opt-in. The default profile output is unchanged
  except for additive `aria-required` metadata on conditionally required
  controls.
- Hidden fields still receive `RenderPart::Control`; consumers relying on that
  hook are not broken. They can now opt out with `ControlKind::Hidden`.
- Hidden mirrors inside readonly/custom-element controls remain undecorated
  submission plumbing.

## Validation performed

- `composer test` passes in `kaly-forms`: 127 PHPUnit tests / 465 assertions,
  PHPStan, Mago lint and format checks.
- The showcase was inspected in a real browser at desktop and mobile widths, in
  light and dark color schemes, with initial and invalid states and no
  JavaScript. Both profiles rendered the same field pack; Actual CSS styling,
  required markers, invalid states, errors, disabled controls and conditional
  visibility metadata were visible as expected, without duplicate ids or mobile
  overflow. The final shared choice-group implementation was re-inspected for
  regressions, and the conditional Company control exposed
  `aria-required="true"`.
- A browser A/B comparison confirmed that unclassed
  `<label><input …> text</label>` markup does not receive Actual CSS inline
  choice layout merely by styling the inputs: wrapping text loses alignment and
  hanging indentation. Keeping the narrow `.choice` structural override is
  therefore justified; no additional render part or helper was added.
- The choice-cards example was inspected in the invalid state in both profiles:
  Actual CSS cards exposed the same radio names, values, checked state, first-
  control `required` projection and help associations as the plain profile, and
  a real mouse click on a card body selected its radio without a visual
  regression to the existing `.choice` controls.
- A final headless-Chrome measured pass covered desktop/mobile widths in light
  and dark schemes. Radio/checkbox items had 8px separation inside their
  groups, chips computed as pill-shaped flex items with distinct checked
  backgrounds, the single select kept its chevron and the multiple select kept
  `background-image: none` at its six-row listbox height.
- The branch was copied into the local `vendor/lekoala/kaly-forms` installation
  of `lekoala/kaly-demo-app` at commit `ae1b16f`. The unmodified demo theme and
  contact flow passed the complete demo suite: 38 tests / 203 assertions.
- The demo theme was then temporarily adapted to consume `ControlKind` and
  `RequiredMarkerProvider` instead of field-class `instanceof` checks. The same
  38-test suite passed, and the rendered contact page contained three Actual CSS
  `required-mark` spans, three `.input` controls and one `.textarea` control.
  That temporary application patch was only validation evidence and is not part
  of this library pull request.
