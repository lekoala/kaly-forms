<?php

declare(strict_types=1);

namespace Kaly\Forms\Tests;

use Kaly\Forms\Action\SubmitAction;
use Kaly\Forms\Field\TextField;
use Kaly\Forms\Fields;
use Kaly\Forms\FormError;
use Kaly\Forms\FormFactory;
use Kaly\Forms\FormState;
use Kaly\Forms\Html;
use Kaly\Forms\Interaction\Condition;
use Kaly\Forms\Node\FormNode;
use Kaly\Forms\Render\FormTheme;
use Kaly\Forms\Render\NodeRendererRegistry;
use Kaly\Forms\Render\RenderContext;
use Kaly\Forms\Render\RenderPart;
use Kaly\Forms\Render\RenderProfile;
use Kaly\Forms\Render\ThemeContext;
use Kaly\Forms\Theme\ActualProfile;
use Kaly\Forms\Theme\ActualTheme;
use PHPUnit\Framework\TestCase;

final class ActualProfileTest extends TestCase
{
    public function testThemeComposesWithTheExistingRendererWithoutDedicatedFormRenderer(): void
    {
        $fields = new Fields();
        $profile = new RenderProfile(new ActualTheme(), NodeRendererRegistry::defaults());
        $form = (new FormFactory(profile: $profile))->create(
            name: 'actual-theme-only',
            action: '/save',
            children: [
                $fields->text('name', label: 'Name', required: true),
                $fields->choice('country', label: 'Country', choices: ['BE' => 'Belgium'], required: true),
            ],
            actions: [new SubmitAction('save', 'Save')],
        )->withState(FormState::from(values: ['name' => 'A <name>', 'country' => 'BE']));

        $html = (string) $form;

        $this->assertMatchesRegularExpression('/<form[^>]*class="stack"/', $html);
        $this->assertMatchesRegularExpression('/<label[^>]*class="field-label"[^>]*for="kf-actual-theme-only-name"/', $html);
        $this->assertStringContainsString('value="A &lt;name&gt;"', $html);
        $this->assertStringContainsString('<span class="required-mark" aria-hidden="true">*</span>', $html);
        $this->assertMatchesRegularExpression('/<select[^>]*class="select"/', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*class="btn primary"/', $html);
    }

    public function testProfileProvidesReusableActualChoiceStructuresAndPreservesContracts(): void
    {
        $fields = new Fields();
        $form = (new FormFactory(profile: ActualProfile::create()))->create(name: 'actual-profile', action: '/save', children: [
            $fields->radio(
                'accountType',
                label: 'Account type',
                choices: ['personal' => 'Personal', 'business' => 'Business'],
                help: 'Choose one',
                required: true,
                attributes: ['id' => 'account-kind', 'aria-describedby' => 'account-note'],
            ),
            $fields->checkboxGroup(
                'channels',
                label: 'Channels',
                choices: ['email' => 'Email', 'sms' => 'SMS'],
                required: true,
                attributes: ['id' => 'channel-group'],
            ),
            $fields->checkbox('terms', label: 'I accept the terms', required: true),
        ])->withState(FormState::from(values: ['accountType' => 'business', 'channels' => ['email'], 'terms' => false], errors: [new FormError('Accept the terms before continuing.', 'terms', 'required')]));

        $html = (string) $form;

        $this->assertSame(2, substr_count($html, '<div class="stack tight">'));
        $this->assertSame(2, preg_match_all('/<label class="choice"><input[^>]*type="radio"/', $html));
        $this->assertSame(3, preg_match_all('/<label class="choice"><input[^>]*type="checkbox"/', $html));
        $this->assertStringContainsString('id="account-kind-0"', $html);
        $this->assertStringContainsString('id="account-kind-1"', $html);
        $this->assertStringNotContainsString('id="account-kind"', $html);
        $this->assertStringContainsString('id="channel-group-0"', $html);
        $this->assertStringContainsString('id="channel-group-1"', $html);
        $this->assertSame(2, substr_count($html, 'aria-describedby="account-note"'));
        $this->assertMatchesRegularExpression('/<input[^>]*name="accountType"[^>]*value="personal"[^>]*required/', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*name="accountType"[^>]*value="business"(?![^>]*required)/', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*name="channels\[\]"[^>]*data-kf-value-kind="list"/', $html);
        $this->assertMatchesRegularExpression(
            '/<div class="field danger"><label class="choice"><input[^>]*name="terms"[^>]*aria-invalid="true"[^>]*> <span>I accept the terms <span class="required-mark"/',
            $html,
        );
        $this->assertStringNotContainsString('for="kf-actual-profile-terms"', $html);
        $this->assertStringContainsString('aria-describedby="kf-actual-profile-terms-error-0"', $html);
        $this->assertStringContainsString('data-kf-field="terms"', $html);
    }

    public function testConditionalRequiredCheckboxDefersNativeRequired(): void
    {
        $fields = new Fields();
        $html = (string) (new FormFactory(profile: ActualProfile::create()))->create(
            name: 'actual-conditional',
            action: '/save',
            children: [
                $fields->checkbox('terms', label: 'Terms', required: true, visibleWhen: Condition::equals('kind', 'pro')),
            ],
        );

        $this->assertMatchesRegularExpression(
            '/<input(?=[^>]*name="terms")(?=[^>]*data-kf-required)(?=[^>]*aria-required="true")[^>]*>/',
            $html,
        );
        $this->assertDoesNotMatchRegularExpression('/<input(?=[^>]*name="terms")(?=[^>]*\srequired[\s>])[^>]*>/', $html);
    }

    public function testGroupItemsPreserveExplicitThemeAriaDescriptions(): void
    {
        $fields = new Fields();
        $theme = new class(new ActualTheme()) implements FormTheme {
            public function __construct(
                private readonly FormTheme $inner,
            ) {}

            public function attributes(RenderPart $part, ?FormNode $node, ThemeContext $context): array
            {
                $attributes = $this->inner->attributes($part, $node, $context);
                if ($part === RenderPart::Control) {
                    $attributes['aria-describedby'] = 'theme-note';
                }
                return $attributes;
            }
        };
        $actual = ActualProfile::create();
        $html = (string) (new FormFactory(profile: new RenderProfile($theme, $actual->renderers)))->create(
            name: 'actual-aria',
            action: '/save',
            children: [
                $fields->radio('level', label: 'Level', choices: ['a' => 'A', 'b' => 'B'], help: 'Pick one'),
            ],
        )->withState(FormState::from(errors: [new FormError('Choose one', 'level')]));

        $this->assertSame(2, substr_count($html, 'aria-describedby="theme-note"'));
        $this->assertStringContainsString('aria-describedby="kf-actual-aria-level-help kf-actual-aria-level-error-0"><legend', $html);
        $this->assertSame(1, substr_count($html, 'aria-describedby="kf-actual-aria-level-help'));
    }

    public function testCreateReturnsIndependentRendererRegistries(): void
    {
        $first = ActualProfile::create();
        $second = ActualProfile::create();
        $first->renderers->register(TextField::class, static fn(FormNode $node, RenderContext $context): Html => new Html('first-only'));

        $fields = new Fields();
        $firstHtml = (string) (new FormFactory(profile: $first))->create(name: 'first', action: '/save', children: [$fields->text('name')]);
        $secondHtml = (string) (new FormFactory(profile: $second))->create(name: 'second', action: '/save', children: [$fields->text(
            'name',
        )]);

        $this->assertStringContainsString('first-only', $firstHtml);
        $this->assertStringNotContainsString('first-only', $secondHtml);
        $this->assertStringContainsString('<input', $secondHtml);
    }
}
