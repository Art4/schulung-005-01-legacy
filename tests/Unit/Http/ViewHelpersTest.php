<?php

declare(strict_types=1);

namespace Theater\Tests\Unit\Http;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Theater\Http\ViewHelpers;

#[CoversClass(ViewHelpers::class)]
final class ViewHelpersTest extends TestCase
{
    public function testValReturnsStringFieldOrDefault(): void
    {
        self::assertSame('x', ViewHelpers::val(['a' => 'x'], 'a'));
        self::assertSame('', ViewHelpers::val(['a' => 1], 'a'));
        self::assertSame('d', ViewHelpers::val([], 'a', 'd'));
    }

    public function testHEscapesHtml(): void
    {
        self::assertSame('a&amp;b', ViewHelpers::h('a&b'));
        self::assertSame('&lt;tag&gt;', ViewHelpers::h('<tag>'));
    }

    public function testLinkToBuildsQuery(): void
    {
        self::assertSame('/brett?day=2026-11-16', ViewHelpers::linkTo('/brett', '2026-11-16'));
        self::assertSame('/disposition?day=2026-11-16&id=3', ViewHelpers::linkTo('/disposition', '2026-11-16', 3));
    }

    public function testStatusTextMapsKnownCodes(): void
    {
        self::assertSame('Vormerkung', ViewHelpers::statusText('V'));
        self::assertSame('Bestätigt', ViewHelpers::statusText('B'));
        self::assertSame('Abgesagt', ViewHelpers::statusText('X'));
        self::assertSame('', ViewHelpers::statusText('?'));
    }

    public function testPostToOptionsAndDayPickerEchoMarkup(): void
    {
        $_SESSION['token'] = 'tok';
        ob_start();
        ViewHelpers::postTo('/disposition', '2026-11-16', 7);
        $post = ob_get_clean();
        self::assertStringContainsString('method="post"', $post);
        self::assertStringContainsString('name="token" value="tok"', $post);
        self::assertStringContainsString('name="id" value="7"', $post);

        ob_start();
        ViewHelpers::options([['id' => 1, 'name' => 'A']], 1, 'Leer');
        $opts = ob_get_clean();
        self::assertStringContainsString('<option value="">Leer</option>', $opts);
        self::assertStringContainsString('selected', $opts);
        self::assertStringContainsString('>A</option>', $opts);

        ob_start();
        ViewHelpers::dayPicker('/brett', '2026-11-16');
        $picker = ob_get_clean();
        self::assertStringContainsString('action="/brett"', $picker);
        self::assertStringContainsString('value="2026-11-16"', $picker);
    }

    public function testSeiteRendersLayoutWithTitleAndBody(): void
    {
        $html = ViewHelpers::seite('Titel', '<p>Inhalt</p>', '2026-11-16');
        self::assertStringContainsString('Titel', $html);
        self::assertStringContainsString('<p>Inhalt</p>', $html);
        self::assertStringContainsString('Stadttheater', $html);
        self::assertStringContainsString('2026-11-16', $html);
    }
}
