<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class IncludeDataTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function data(): iterable
    {
        yield 'array value' => ["['v' => \$post['title']]", 'Hello'];
        yield 'nested literal' => ["['v' => implode(',', [1, [2, 3][0]])]", '1,2'];
        yield 'bracket in a string' => ["['v' => 'a ] b [ c']", 'a ] b [ c'];
        yield 'quote and bracket in a string' => ["['v' => 'it\\'s ])']", 'it&#039;s ])'];
        yield 'several lines' => ["[\n    'x' => \$post['title'],\n    'v' => 'ok',\n]", 'ok'];
        yield 'empty array' => ['[]', 'none'];
    }

    #[DataProvider('data')]
    public function testIncludeAcceptsAnyArray(string $data, string $expected): void
    {
        $this->createView('part', "{{ \$v ?? 'none' }}");
        $this->createView('page', "@include('part', {$data})");
        self::assertSame($expected, trim($this->renderer->render('page', ['post' => ['title' => 'Hello']])));
    }

    public function testDataOfOneIncludeDoesNotReachTheNext(): void
    {
        $this->createView('part', "[{{ \$v ?? 'none' }} {{ \$type ?? 'text' }} {{ \$shared }}]");
        $this->createView('page', "@include('part', ['v' => 1, 'type' => 'date'])@include('part')@include('part', ['v' => 2])");
        self::assertSame('[1 date yes][none text yes][2 text yes]', trim($this->renderer->render('page', ['shared' => 'yes'])));
    }
}
