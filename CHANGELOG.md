# Changelog

All notable changes to this project are documented here. This project follows
[Semantic Versioning](https://semver.org/) and is currently pre-1.0: the public
API may change between minor releases until 1.0.

## 0.4.0

### Added

- `Kaly\Forms\Theme\ActualTheme`: reusable optional Actual CSS decoration
  theme implementing the existing `FormTheme` and `RequiredMarkerProvider`
  contracts. It emits the Actual CSS class contract only; the stylesheet is
  still application-owned and no Composer dependency is added.
- `Kaly\Forms\Theme\ActualProfile`: reusable composition of the existing
  renderer machinery with `ActualTheme`, default node renderers and narrow
  Actual CSS structural overrides for standalone checkboxes, radio groups and
  checkbox groups (`.choice` plus `.stack.tight`). This is not a separate form
  renderer and preserves the `data-kf-*` progressive-enhancement contract.
- `RenderContext::groupItemControlAttributes()` for custom radio/checkbox-like
  group renderers: per-item id suffixing plus fieldset-owned generated
  help/error association, while explicit descriptions stay on the controls.
- `RenderContext::requiredMarker()` and `fieldMessages()` are public extension
  helpers for narrow structural renderers that must change label/control
  composition while keeping theme and accessibility ownership centralized.
- `RenderContext::fieldGroup()` accepts optional additional fieldset attributes
  for design-system compositions such as Actual CSS `flush stack` choice-card
  groups.
- `docs/integrations/actual-css.md`: minimal plain-PHP integration recipe,
  extension guidance, tested Actual CSS baseline (0.22.0) and its explicit
  `data-theme` light/dark mechanism.

### Changed

- The Actual CSS showcase consumes the shipped `ActualProfile` instead of a
  copied example theme/profile. Only showcase-specific semantic card/chip
  fields and renderers remain in `examples/`.
- Standalone Actual CSS checkboxes render as inline `.choice` labels so the
  label spacing follows the upstream design-system contract.

### Fixed

- Grouped radio/checkbox controls preserve explicitly supplied field or theme
  `aria-describedby` references while generated help/error descriptions remain
  owned by the wrapping fieldset.
- The Actual CSS showcase no longer redeclares a competing root `color-scheme`
  rule, so the upstream `<html data-theme="dark">` override works as documented.

### Compatibility notes

- The default profile and `FormTheme` contract are unchanged.
- New `RenderContext` parameters are optional trailing parameters; existing
  renderers calling `fieldGroup($field, $control)` remain source-compatible.
- The previously documented `FormError`/`FormState` boundary remains the
  generic error-handling API. No framework-specific `FormErrors` adapter or
  Kaly dependency is introduced.

## 0.3.0

### Added

- `ControlKind` and `ThemeContext::controlKind()`: renderers can expose the
  family of the control they actually emit (`Input`, `Textarea`, `Select`,
  `Checkbox`, `Radio`, `File`, `Hidden`, `Display` or `Custom`). Default
  renderers pass explicit kinds; custom renderers may pass one to
  `RenderContext::controlAttributes()`. Existing renderers remain compatible and
  expose `null` when they do not declare their output. Input control kinds
  follow the effective input type, including a field-level `type` attribute
  override; password state values are never re-emitted when the semantic or
  effective input type is `password` (case-insensitive).
- Optional `RequiredMarkerProvider` for themes/profiles that need real
  required-marker markup inside labels or legends (for example Actual CSS
  `.required-mark`). Label text remains escaped and the semantic required
  constraint remains the accessible indication.
- `RenderContext::inputControlKind()` and `RenderContext::inputStateValue()`
  helpers for custom input renderers. `RenderContext::radioRequired()` and
  `radioRequiredAttributes()` now accept any `Field`, so custom single-choice
  renderers (for example card-style radios) can reuse the same required
  projection without extending the final `RadioGroupField` class.
- Conditionally required singular controls and radio groups expose
  `aria-required="true"` when native `required` is deferred as
  `data-kf-required`.
- Comprehensive plain-PHP rendering showcase under `examples/actual-css/`,
  using the published Actual CSS 0.22.0 stylesheet as a vendored versioned
  asset. The same definition and state render through the default and Actual
  CSS profiles; the example also covers renderer replacement, `FieldTypes`
  substitution and custom semantic fields rendered as plain radios/checkboxes
  or as Actual CSS choice cards and chips. Actual radio and checkbox groups use
  the documented `.choice` plus `.stack.tight` composition so consecutive
  options do not touch.
- `docs/rendering-consolidation.md`, recording confirmed friction, implemented
  improvements, solutions that required no API change and deferred proposals.

### Compatibility notes

- `FormTheme` is unchanged; `RequiredMarkerProvider` is opt-in.
- `ThemeContext`, `RenderContext::attributes()` and
  `RenderContext::controlAttributes()` only gain optional trailing parameters.
  Widening `radioRequired()` and `radioRequiredAttributes()` from
  `RadioGroupField` to `Field` is source-compatible for existing callers.
- Hidden fields still receive `RenderPart::Control`; themes can now distinguish
  them with `ControlKind::Hidden`. Hidden mirrors inside readonly and custom
  element controls remain undecorated submission plumbing.
- The default profile output is unchanged unless a profile opts into the new
  metadata or marker provider, except that conditionally required controls now
  carry additive `aria-required` accessibility metadata.

## 0.2.0

### Added

- `Range` (numeric min/max/step) and `TemporalRange` (date/time/datetime-local
  format + min/max) structural rules. `NumericField`, `DateField`, `TimeField`
  and `DateTimeField` now express their bounds as rules, so `StructuralValidator`
  enforces what the HTML projects.
- `Form::unmatchedErrors()`: field errors with no visible field (absent from
  the tree, on a `HiddenField`, or in a branch inactive for the state values).
  `HtmlRenderer` shows them with global errors, prefixed by the field label
  when the field has one.
- Accessibility: help and errors get ids, controls get `aria-describedby` and
  `aria-invalid`; radio/checkbox groups reference them from the fieldset.
- `ChoiceField::$emptyLabel`: a leading `<option value="">`, present by default
  (blank label); pass `null` to omit it.
- Opt-in `strictChoices` on choice/radio/checkbox-group/multi-select fields,
  backed by the new `InChoices` rule. Refused on remote options: the
  application validates those against its canonical source.
- `RenderPart::Action` (submit buttons) and `RenderPart::Legend` (fieldset and
  group legends) so themes can decorate them.
- Id collisions (generated, explicit, and derived `-help`/`-label`/`-error-n`/
  group item ids) throw a `LogicException` when the `Form` is built.

### Changed

- Per-field errors no longer carry `role="alert"`; only global errors do.
- Conditional fields keep their non-required constraints (`maxlength`, `min`...)
  and render `data-kf-required` instead of `required`; `enhance.js` restores
  `required` when the branch is visible.
- `enhance.js` reads controls in a hidden branch as empty (chained conditions
  match the server) and re-applies conditions on form reset.
- Explicit `attributes` win over convenience parameters (`rows`, `autocomplete`).
- `ReadonlyField` label references the value with `aria-labelledby` instead of
  an invalid `for`.
- `ChoiceField` renders an empty first option by default: a create form no
  longer submits the first choice implicitly.
- An attribute also projected by a field rule (`min`, `maxlength`, `required`...)
  is refused: constraints have a single, server-validated source.
- `NumericField` always projects and validates its step, 1 by default like the
  native control: pass `step: 'any'` or `'0.01'` for decimals.
- Conditional fields also defer `min`, `max` and `pattern` (as `data-kf-min`...),
  not only `required`: without JS, an inactive branch with a pre-filled value
  can no longer block submission.
- `Form` refuses `name`/`action`/`method`/`enctype` in `attributes`: they would
  override (and bypass the validation of) the constructor parameters.
- Field names cannot contain dots or whitespace (PHP rewrites them to `_`).
- `assets/enhance.js` is now a reference example, not a supported API.
  It exposes an idempotent `enhanceForms(root)` to re-apply conditions to
  swapped-in HTML (sco-pe, htmx...).
- `mago guard` removed from `composer test` and CI (no perimeter rules).

### Fixed

- Radio and checkbox group wrappers now use `RenderPart::Fieldset`, matching
  explicit fieldsets. `DefaultTheme` preserves their `form-field` and
  `is-invalid` classes.
- Invalid HTML attribute names and custom element tags are rejected instead of
  being written into markup (attribute injection).
- A remote `ChoiceField` keeps its submitted value as a selected option on re-render.
- `Length` counts CRLF as one character, like the browser `maxlength`.
- `TemporalRange` compares fractional seconds by value (`12:00:00.1` equals
  `12:00:00.100`), and supports time ranges wrapping around midnight.
- `Range` checks the step exactly on plain decimals: the tolerance no longer
  grows with the value (`1000000000.5` is off a step of 1).
- `Form` rejects methods other than get/post/dialog (browsers send them as GET).
- Field names containing brackets are rejected (`FormState` is flat).
- Closest registered ancestor renderer wins, regardless of registration order.
- A custom `id` on a radio/checkbox group is suffixed per box, not duplicated.
- List conditions with invalid UTF-8 throw instead of rendering broken metadata.

## 0.1.0

First experimental release. API is deliberately not frozen yet.

### Added

- Form definition, state and rendering model: `Form`, `FormState`, `RendererInterface`.
- Built-in fields: text/email/password/textarea/hidden, choice/radio/multi-select,
  checkbox, date/time/datetime, numeric, readonly, file, trusted HTML, custom element.
- Semantic nodes: heading, text, fieldset, group + layout intentions.
- Custom node renderer registry, themes and render profiles.
- `FormState` values + `FormError` errors, with per-field and global errors.
- Optional structural rules: required, length, email, numeric, checked.
- Optional standalone `StructuralValidator`.
- Interaction metadata: conditional visibility and remote option sources.
- Optional template-engine bridges for auto-escaping engines:
  `Kaly\Forms\Bridge\Twig\FormExtension` and
  `Kaly\Forms\Bridge\Latte\FormExtension`.

### Notes

- `StructuralValidator` is optional: applications that own server validation
  should pass resolved errors into `FormState` instead.
- Accuracy of generated browser constraints does not replace application/business
  validation; only structural rules project to HTML attributes.
- kaly-tpl and plain PHP do not auto-escape, so `<?= $form ?>` works without an
  adapter.
