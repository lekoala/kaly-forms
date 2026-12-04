<?php

declare(strict_types=1);

namespace Kaly\Forms\Tests;

use Kaly\Forms\Action\SubmitAction;
use Kaly\Forms\Fields;
use Kaly\Forms\FormError;
use Kaly\Forms\FormFactory;
use Kaly\Forms\FormState;
use Kaly\Forms\Render\NodeRendererRegistry;
use Kaly\Forms\Render\RenderProfile;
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
                attributes: ['id' => 'account-kind'],
            ),
            $fields->checkboxGroup('channels', label: 'Channels', choices: ['email' => 'Email', 'sms' => 'SMS'], required: true),
            $fields->checkbox('terms', label: 'I accept the terms', required: true),
        ])->withState(FormState::from(values: ['accountType' => 'business', 'channels' => ['email'], 'terms' => false], errors: [new FormError('Accept the terms before continuing.', 'terms', 'required')]));

        $html = (string) $form;

        $this->assertSame(2, substr_count($html, '<div class="stack tight">'));
        $this->assertSame(2, preg_match_all('/<label class="choice"><input[^>]*type="radio"/', $html));
        $this->assertSame(3, preg_match_all('/<label class="choice"><input[^>]*type="checkbox"/', $html));
        $this->assertStringContainsString('id="account-kind-0"', $html);
        $this->assertStringContainsString('id="account-kind-1"', $html);
        $this->assertStringNotContainsString('id="account-kind"', $html);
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
}
