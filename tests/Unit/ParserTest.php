<?php

declare(strict_types=1);

namespace Tests\Unit;

use MonkeysLegion\Template\Parser;
use PHPUnit\Framework\TestCase;

class ParserTest extends TestCase
{
    private Parser $parser;

    protected function setUp(): void
    {
        $this->parser = new Parser();
    }

    public function testItRemovesPropsDirectives(): void
    {
        $source = <<<'EOT'
@props(['title', 'active' => false])
<div class="test"></div>
EOT;
        $parsed = $this->parser->removePropsDirectives($source);

        $this->assertStringNotContainsString('@props', $parsed);
        $this->assertStringContainsString('<div class="test"></div>', $parsed);
    }

    public function testItExtractsComponentParams(): void
    {
        $source = "@props(['title' => 'Hello', 'count' => 5])";
        $params = $this->parser->extractComponentParams($source);

        $this->assertEquals(['title' => 'Hello', 'count' => 5], $params);
    }

    public function testItExtractsLegacyParamDirective(): void
    {
        $source = "@param(['type' => 'primary'])";
        $params = $this->parser->extractComponentParams($source);

        $this->assertEquals(['type' => 'primary'], $params);
    }

    public function testItParsesExtendsDirective(): void
    {
        $source = "@extends('layouts.app')";
        $parsed = $this->parser->parse($source);

        $this->assertStringContainsString("<?php \$__ml_extends = 'layouts/app'; ?>", $parsed);
    }

    public function testItParsesSectionAndYield(): void
    {
        $source = <<<'EOT'
@section('content')
    <p>Test</p>
@endsection
@yield('content')
EOT;
        $parsed = $this->parser->parse($source);

        $this->assertStringContainsString("\$__ml_sections['content'] = ob_get_clean();", $parsed);
        $this->assertStringContainsString("echo \$__ml_sections['content'] ?? '';", $parsed);
    }

    public function testItParsesIncludes(): void
    {
        $source = "@include('partials.header', ['foo' => 'bar'])";
        $parsed = $this->parser->parse($source);

        $this->assertStringContainsString("\$this->render('partials.header'", $parsed);
        $this->assertStringContainsString("['foo' => 'bar']", $parsed);
    }

    public function testItParsesComponents(): void
    {
        $source = '<x-ui.button type="submit" :disabled="true">Submit</x-ui.button>';
        $parsed = $this->parser->parse($source);

        $this->assertStringContainsString("/* Component: ui.button */", $parsed);
        $this->assertStringContainsString("\$this->resolveComponent('ui.button')", $parsed);
        // Check attributes parsing
        $this->assertStringContainsString("'type' => 'submit'", $parsed);
        // Check bound attribute
        $this->assertStringContainsString("'disabled' => true", $parsed);
    }

    public function testItParsesSlots(): void
    {
        $source = <<<'EOT'
<x-layout>
    <x-slot:header>Header Content</x-slot:header>
    Main Content
</x-layout>
EOT;
        $parsed = $this->parser->parse($source);

        $this->assertStringContainsString("\$__component_slots['header'] = function (array", $parsed);
        $this->assertStringContainsString("Header Content", $parsed);
    }

    public function testMismatchedTagsPassThrough(): void
    {
        // v2 Parser does not throw on mismatched tags — it passes them through
        $source = <<<'EOT'
<x-alert>
    Content
</x-card>
EOT;
        $parsed = $this->parser->parse($source);

        // Mismatched closing tag is left as plain text
        $this->assertStringContainsString('Content', $parsed);
    }

    public function testComponentSlotsAreSanitized(): void
    {
        $source = '<x-button slots="malicious-string" />';
        $parsed = $this->parser->parse($source);

        // v2 Parser initializes $__component_slots as empty array,
        // preventing user-supplied 'slots' attribute from injecting
        $this->assertStringContainsString('$__component_slots = [];', $parsed);
    }

    public function testBalancedSectionsParse(): void
    {
        // Balanced section should parse successfully
        $source = <<<'EOT'
@section('main')
    Content
@endsection
EOT;
        $parsed = $this->parser->parse($source);

        $this->assertStringContainsString("__ml_sections['main']", $parsed);
    }
}

