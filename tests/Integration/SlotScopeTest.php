<?php

declare(strict_types=1);

namespace Tests\Integration;

use MonkeysLegion\Template\Renderer;
use MonkeysLegion\Template\Parser;
use MonkeysLegion\Template\Compiler;
use MonkeysLegion\Template\Loader;
use PHPUnit\Framework\TestCase;

class SlotScopeTest extends TestCase
{
    private string $tempDir = '';
    private ?Renderer $renderer = null;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/ml_test_' . uniqid();
        mkdir($this->tempDir, 0755, true);
        mkdir($this->tempDir . '/components', 0755, true);

        $cachePath = $this->tempDir . '/cache';
        mkdir($cachePath, 0755, true);
        $loader = new Loader($this->tempDir, $cachePath);
        $this->renderer = new Renderer(new Parser(), new Compiler(new Parser()), $loader, false, $cachePath);

    }

    protected function tearDown(): void
    {
        if ($this->tempDir !== '' && is_dir($this->tempDir)) {
            $this->removeDirectory($this->tempDir);
        }
    }

    private function removeDirectory(string $path): void
    {
        $files = glob($path . '/*') ?: [];
        foreach ($files as $file) {
            is_dir($file) ? $this->removeDirectory($file) : unlink($file);
        }
        rmdir($path);
    }

    public function testSlotCanAccessVariablesFromParentScope(): void
    {
        // 1. Create a component that renders a slot
        $componentSource = <<<'EOT'
<div class="card">
    {{ $slots->header }}
    {{ $slot }}
</div>
EOT;
        file_put_contents($this->tempDir . '/components/card.ml.php', $componentSource);

        // 2. Create a page that uses the component and a slot
        $pageSource = <<<'EOT'
<x-card>
    @slot('header')
        <h1>Header: {{ $title }}</h1>
    @endslot
    
    <p>Body content</p>
</x-card>
EOT;
        file_put_contents($this->tempDir . '/page.ml.php', $pageSource);

        // 3. Render and expect success
        $this->assertNotNull($this->renderer);
        foreach (['First & Title', 'Second Title'] as $title) {
            $output = $this->renderer->render('page', ['title' => $title]);
            self::assertStringContainsString('<h1>Header: ' . htmlspecialchars($title) . '</h1>', $output);
            self::assertStringContainsString('<p>Body content</p>', $output);
        }
        self::assertStringNotContainsString('First &amp; Title', $output);
    }

    public function testSlotCanAccessVariablesDefinedInTemplate(): void
    {
        // 1. Create a component that renders a slot
        $componentSource = <<<'EOT'
<div class="card">
    {{ $slots->header }}
    {{ $slot }}
</div>
EOT;
        file_put_contents($this->tempDir . '/components/card.ml.php', $componentSource);

        // 2. Create a page that defines a local variable and uses the component
        $pageSource = <<<'EOT'
@php($localTitle = trim($title) . ' (local)')
<x-card>
    @slot('header')
        <h1>Header: {{ $localTitle }}</h1>
    @endslot
</x-card>
EOT;
        file_put_contents($this->tempDir . '/page_local.ml.php', $pageSource);

        // 3. Render and expect success
        $this->assertNotNull($this->renderer);
        foreach (['First', 'Second'] as $title) {
            $output = $this->renderer->render('page_local', ['title' => $title]);
            self::assertStringContainsString("<h1>Header: $title (local)</h1>", $output);
        }
        self::assertStringNotContainsString('First (local)', $output);
    }

    public function testSlotTagCanReceiveExplicitDataWithoutReplacingCallerValues(): void
    {
        file_put_contents($this->tempDir . '/components/card.ml.php', <<<'ML'
            {!! $slots->get('header', '', ['title' => 'Override']) !!}
            {{ $slots->header }}
            ML);
        file_put_contents($this->tempDir . '/page.ml.php', <<<'ML'
            <x-card><x-slot:header><b>{{ $title }}</b></x-slot:header></x-card>
            ML);

        self::assertNotNull($this->renderer);
        $output = $this->renderer->render('page', ['title' => 'Caller']);
        self::assertSame('<b>Override</b><b>Caller</b>', preg_replace('/\s+/', '', $output));
    }
}
