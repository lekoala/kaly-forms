<?php

declare(strict_types=1);

namespace Kaly\Forms\Tests;

use PHPUnit\Framework\TestCase;

final class ActualCssShowcaseTest extends TestCase
{
    public function testChoiceCardsKeepOneSemanticSubmissionContractAcrossProfiles(): void
    {
        $_GET['state'] = 'invalid';
        ob_start();
        require dirname(__DIR__) . '/examples/actual-css/index.php';
        $html = (string) ob_get_clean();
        unset($_GET['state']);

        $this->assertSame(2, substr_count($html, 'Delivery address choice cards'));
        $this->assertSame(3, substr_count($html, 'class="choice-card"'));
        $this->assertStringContainsString('class="field-group flush stack"', $html);
        $this->assertStringContainsString('<strong>Work</strong><span class="muted">Avenue Louise 54, 1050 Ixelles</span>', $html);

        preg_match_all('/<input[^>]*name="deliveryAddress"[^>]*>/', $html, $matches);
        $inputs = $matches[0];
        $this->assertCount(6, $inputs);
        $this->assertSame(2, substr_count(implode('', $inputs), ' checked'));
        $this->assertSame(2, substr_count(implode('', $inputs), ' required'));
        foreach ($inputs as $input) {
            $this->assertStringContainsString('type="radio"', $input);
            $this->assertStringContainsString('data-kf-field="deliveryAddress"', $input);
        }
    }
}
