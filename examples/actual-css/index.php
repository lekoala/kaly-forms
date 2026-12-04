<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';
require_once __DIR__ . '/DeliveryAddressField.php';
require_once __DIR__ . '/DeliveryAddressRenderer.php';
require_once __DIR__ . '/ProjectFeatureField.php';
require_once __DIR__ . '/ProjectFeatureRenderer.php';
require_once __DIR__ . '/ShowcaseDateField.php';

use Kaly\Forms\Action\SubmitAction;
use Kaly\Forms\Examples\ActualCss\DeliveryAddressField;
use Kaly\Forms\Examples\ActualCss\DeliveryAddressRenderer;
use Kaly\Forms\Examples\ActualCss\ProjectFeatureField;
use Kaly\Forms\Examples\ActualCss\ProjectFeatureRenderer;
use Kaly\Forms\Examples\ActualCss\ShowcaseDateField;
use Kaly\Forms\Field\DateField;
use Kaly\Forms\Fields;
use Kaly\Forms\FieldTypes;
use Kaly\Forms\FormError;
use Kaly\Forms\FormFactory;
use Kaly\Forms\FormState;
use Kaly\Forms\Interaction\Condition;
use Kaly\Forms\Node\Fieldset;
use Kaly\Forms\Node\FormNode;
use Kaly\Forms\Node\Group;
use Kaly\Forms\Node\Heading;
use Kaly\Forms\Node\Layouts;
use Kaly\Forms\Node\Text;
use Kaly\Forms\Render\DefaultTheme;
use Kaly\Forms\Render\NodeRendererRegistry;
use Kaly\Forms\Render\RenderProfile;
use Kaly\Forms\Theme\ActualProfile;

function showcaseFields(): Fields
{
    $types = FieldTypes::defaults();
    // Field substitution axis: definitions still ask for `$fields->date()`;
    // composition decides which concrete implementation represents that concept.
    $types->register(DateField::class, ShowcaseDateField::create(...));
    return new Fields($types);
}

/** @return list<FormNode> */
function showcaseChoiceChildren(Fields $fields): array
{
    return [
        new Heading(3, 'Choice controls'),
        new Group(children: [
            $fields->choice(
                'country',
                label: 'Single select with optgroups',
                choices: [
                    'Europe' => ['BE' => 'Belgium', 'FR' => 'France', 'NL' => 'Netherlands'],
                    'North America' => ['CA' => 'Canada', 'US' => 'United States'],
                ],
                help: 'A required native select',
                required: true,
                emptyLabel: 'Choose a country',
                strictChoices: true,
            ),
            $fields->multipleSelect(
                'interests',
                label: 'Multiple select with optgroups',
                choices: [
                    'Technical' => ['php' => 'PHP', 'css' => 'CSS'],
                    'Creative' => ['design' => 'Design', 'writing' => 'Writing'],
                ],
                help: 'Native fallback; you can select more than one option',
                size: 6,
            ),
            $fields->radio(
                'contactPreference',
                label: 'Radio group',
                choices: ['email' => 'Email', 'phone' => 'Phone', 'none' => 'No preference'],
                help: 'The Actual profile replaces only this structural renderer',
                required: true,
            ),
            $fields->checkboxGroup(
                'channels',
                label: 'Checkbox group',
                choices: ['email' => 'Email', 'sms' => 'SMS', 'post' => 'Post'],
                help: 'Select at least one channel; multiple values are submitted as a list',
                required: true,
            ),
            new ProjectFeatureField(
                name: 'featureSelection',
                label: 'Choice chips',
                choices: ['php' => 'PHP', 'css' => 'CSS', 'design' => 'Design', 'writing' => 'Writing'],
                help: 'Compact visual selection with the same list submission semantics',
                strictChoices: true,
            ),
            new DeliveryAddressField(
                name: 'deliveryAddress',
                label: 'Delivery address choice cards',
                choices: [
                    'home' => ['label' => 'Home', 'detail' => '12 Rue des Tanneurs, 1000 Brussels'],
                    'work' => ['label' => 'Work', 'detail' => 'Avenue Louise 54, 1050 Ixelles'],
                    'pickup' => ['label' => 'Pickup point', 'detail' => 'Collect within 7 days'],
                ],
                help: 'One custom semantic field rendered as plain radios and as Actual CSS choice cards',
                required: true,
                strictChoices: true,
            ),
            $fields->checkbox('terms', label: 'Required checkbox: I accept the terms', required: true),
        ]),
    ];
}

/** @return list<FormNode> */
function showcaseChildren(Fields $fields): array
{
    return [
        new Heading(2, 'Complete field pack'),
        new Text('One semantic definition rendered by the default profile and by the example Actual CSS profile.'),
        $fields->hidden('_csrf'),

        new Group(layout: Layouts::columns(2), children: [
            $fields->text(
                'name',
                label: 'Text input',
                help: 'Required text with a length hint',
                required: true,
                maxLength: 80,
                autocomplete: 'name',
            ),
            $fields->email('email', label: 'Email input', help: 'Invalid in the submitted example', required: true),
            $fields->password('password', label: 'Password input', help: 'Passwords are never refilled', required: true, minLength: 12),
            $fields->text('phone', label: 'Telephone input', help: 'Optional telephone number', inputType: 'tel', autocomplete: 'tel'),
        ]),

        $fields->textarea('bio', label: 'Textarea', help: 'Multi-line text with initial or submitted content', rows: 4, maxLength: 500),

        new Group(layout: Layouts::columns(2), children: [
            $fields->numeric(
                'quantity',
                label: 'Numeric input',
                help: 'Between 1 and 10, step 1',
                required: true,
                min: 1,
                max: 10,
                step: 1,
            ),
            $fields->date(
                'birthDate',
                label: 'Date input',
                help: 'Substituted through FieldTypes',
                required: true,
                min: '1900-01-01',
                max: '2026-12-31',
            ),
            $fields->time('startsAt', label: 'Time input', min: '08:00', max: '20:00'),
            $fields->dateTime('publishAt', label: 'Datetime input', help: 'Native datetime-local control'),
        ]),

        ...showcaseChoiceChildren($fields),

        new Fieldset(legend: 'States and custom controls', children: [
            $fields->readonly('reference', label: 'Readonly value', help: 'Visible display plus a hidden submission mirror'),
            $fields->file(
                'attachments',
                label: 'File input',
                help: 'Files are never refilled',
                accept: ['image/png', 'image/jpeg'],
                multiple: true,
            ),
            $fields->text('disabledCode', label: 'Disabled input', help: 'Disabled state conveyed by attributes', attributes: [
                'disabled' => true,
            ]),
            $fields->customElement(
                'accentColor',
                'x-color-picker',
                label: 'Custom element',
                help: 'The hidden input remains the canonical submitted value',
                attributes: ['data-demo-widget' => 'color'],
            ),
        ]),

        $fields->radio(
            'accountType',
            label: 'Account type',
            choices: ['personal' => 'Personal', 'business' => 'Business'],
            help: 'Controls conditional visibility metadata',
            required: true,
        ),
        new Group(layout: Layouts::columns(2), visibleWhen: Condition::equals('accountType', 'business'), children: [
            $fields->text('company', label: 'Company', help: 'Conditionally required presentation metadata', required: true),
            $fields->text('vatNumber', label: 'VAT number', help: 'Conditional constraints are deferred for enhancement'),
        ]),
    ];
}

function showcaseState(string $mode): FormState
{
    if ($mode !== 'invalid') {
        return FormState::from(values: [
            '_csrf' => 'example-token',
            'reference' => 'KF-2026-0001',
            'deliveryAddress' => 'home',
            'featureSelection' => ['php'],
            'accentColor' => '#3366ff',
            'disabledCode' => 'LOCKED',
        ]);
    }

    return FormState::from(values: [
        '_csrf' => 'example-token',
        'name' => 'Ada <Lovelace>',
        'email' => 'not-an-email',
        'password' => '',
        'phone' => '+32 2 000 00 00',
        'bio' => "First line with <escaped> markup.\nSecond line.",
        'quantity' => '99',
        'birthDate' => '1985-07-15',
        'startsAt' => '09:30',
        'publishAt' => '2026-01-01T10:30',
        'country' => 'BE',
        'interests' => ['php', 'design'],
        'contactPreference' => 'email',
        'channels' => ['email', 'sms'],
        'deliveryAddress' => 'work',
        'featureSelection' => ['php', 'design'],
        'terms' => false,
        'reference' => 'KF-2026-0001',
        'accentColor' => '#3366ff',
        'disabledCode' => 'LOCKED',
        'accountType' => 'business',
        'company' => '',
        'vatNumber' => 'BE0123456789',
    ], errors: [
        new FormError('Review the highlighted fields before submitting again.'),
        new FormError('Enter a valid email address.', 'email', 'email'),
        new FormError('Quantity must be between 1 and 10.', 'quantity', 'max'),
        new FormError('Accept the terms before continuing.', 'terms', 'required'),
        new FormError('The session token must be refreshed.', '_csrf', 'csrf'),
    ]);
}

$mode = $_GET['state'] ?? 'invalid';
$mode = is_string($mode) && in_array($mode, ['initial', 'invalid'], true) ? $mode : 'invalid';

$fields = showcaseFields();
$children = showcaseChildren($fields);
$state = showcaseState($mode);

$plainRenderers = NodeRendererRegistry::defaults();
$plainRenderers->register(DeliveryAddressField::class, DeliveryAddressRenderer::plain(...));
$plainRenderers->register(ProjectFeatureField::class, ProjectFeatureRenderer::plain(...));
$plainProfile = new RenderProfile(new DefaultTheme(), $plainRenderers);

$plainForm = (new FormFactory(profile: $plainProfile))->create(
    name: 'plain-showcase',
    action: '/showcase',
    children: $children,
    actions: [new SubmitAction('save', 'Save showcase')],
)->withState($state);

$actualProfile = ActualProfile::create();
$actualProfile->renderers->register(DeliveryAddressField::class, DeliveryAddressRenderer::cards(...));
$actualProfile->renderers->register(ProjectFeatureField::class, ProjectFeatureRenderer::chips(...));

$actualForm = (new FormFactory(profile: $actualProfile))->create(
    name: 'actual-showcase',
    action: '/showcase',
    children: $children,
    actions: [new SubmitAction('save', 'Save showcase')],
)->withState($state);

$plainHtml = (string) $plainForm;
$actualHtml = (string) $actualForm;

if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/html; charset=utf-8');
}

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light dark">
  <title>kaly-forms Actual CSS rendering showcase</title>
  <link rel="stylesheet" href="assets/actual-css/0.22.0/actual.full.min.css">
  <link rel="stylesheet" href="example.css">
</head>
<body>
<main class="showcase-shell">
  <header class="showcase-header">
    <h1>kaly-forms rendering showcase</h1>
    <p>
      The exact same child nodes and FormState render through both profiles.
      Actual CSS 0.22.0 is vendored as a reproducible asset; no framework,
      frontend build step or JavaScript enhancement is required.
    </p>
    <p class="cluster">
      <a class="btn <?= $mode === 'initial' ? 'primary' : 'outline' ?>" href="?state=initial">Initial state</a>
      <a class="btn <?= $mode === 'invalid' ? 'primary' : 'outline' ?>" href="?state=invalid">Submitted invalid state</a>
    </p>
    <p class="showcase-note">
      The date field implementation is substituted through FieldTypes; radio
      and checkbox groups use structural renderer overrides in the Actual
      profile. Custom semantic fields render as plain radios/checkboxes in
      the default profile and as choice cards or chips in the Actual profile.
      IDs, names, help references and error associations stay owned
      by RenderContext.
    </p>
  </header>

  <div class="profile-grid">
    <section class="profile-panel" aria-labelledby="plain-title">
      <h2 id="plain-title">Default profile</h2>
      <?= $plainHtml ?>
    </section>

    <section class="profile-panel" aria-labelledby="actual-title">
      <h2 id="actual-title">Actual CSS profile</h2>
      <?= $actualHtml ?>
    </section>
  </div>
</main>
</body>
</html>
