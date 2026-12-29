<?php

declare(strict_types=1);

namespace Tests\Integration;

use RuntimeException;
use Tests\TestCase;

final class SharedRendererStateTest extends TestCase
{
    public function testStacksAndOnceAreIsolatedOnOneRendererWithNestedIncludes(): void
    {
        $this->createView('fragment', "@push('tail')<b>{{ \$actor }}</b>@endpush");
        $this->createView('page', <<<'ML'
            @include('fragment')
            @once<i>once</i>@endonce
            @stack('tail')
            ML);
        $this->createView('quiet', "@stack('tail')");

        foreach (['alpha', 'beta', 'beta', 'alpha'] as $actor) {
            self::assertSame("<i>once</i><b>$actor</b>", preg_replace('/\s+/', '', $this->renderer->render('page', ['actor' => $actor])));
            self::assertSame('', trim($this->renderer->render('quiet')));
        }
    }

    public function testFailedInlineRenderDoesNotLeaveStackEntries(): void
    {
        $level = ob_get_level();
        try {
            $this->renderer->renderString(<<<'ML'
                @push('tail')discard@endpush
                {{ $fail() }}
                ML, ['fail' => static fn () => throw new RuntimeException('fixture failure')]);
            self::fail('Expected rendering to throw');
        } catch (RuntimeException $error) {
            self::assertStringContainsString('fixture failure', $error->getMessage());
        }

        self::assertSame($level, ob_get_level());
        self::assertSame('', $this->renderer->renderString("@stack('tail')"));
    }
}
