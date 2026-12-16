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
        $this->assertSame('x', (new ViewHelpers())->val(['a' => 'x'], 'a'));
        $this->assertSame('', (new ViewHelpers())->val(['a' => 1], 'a'));
        $this->assertSame('d', (new ViewHelpers())->val([], 'a', 'd'));
    }

    public function testHEscapesHtml(): void
    {
        $this->assertSame('a&amp;b', (new ViewHelpers())->h('a&b'));
        $this->assertSame('&lt;tag&gt;', (new ViewHelpers())->h('<tag>'));
    }

    public function testLinkToBuildsQuery(): void
    {
        $this->assertSame('/brett?day=2026-11-16', (new ViewHelpers())->linkTo('/brett', '2026-11-16'));
        $this->assertSame('/disposition?day=2026-11-16&id=3', (new ViewHelpers())->linkTo('/disposition', '2026-11-16', 3));
    }

    public function testStatusTextMapsKnownCodes(): void
    {
        $this->assertSame('Vormerkung', (new ViewHelpers())->statusText('V'));
        $this->assertSame('Bestätigt', (new ViewHelpers())->statusText('B'));
        $this->assertSame('Abgesagt', (new ViewHelpers())->statusText('X'));
        $this->assertSame('', (new ViewHelpers())->statusText('?'));
    }

    public function testPostToOptionsAndDayPickerEchoMarkup(): void
    {
        $_SESSION['token'] = 'tok';
        ob_start();
        (new ViewHelpers())->postTo('/disposition', '2026-11-16', 7);
        $post = ob_get_clean();
        $this->assertIsString($post);
        $this->assertStringContainsString('method="post"', $post);
        $this->assertStringContainsString('name="token" value="tok"', $post);
        $this->assertStringContainsString('name="id" value="7"', $post);

        ob_start();
        (new ViewHelpers())->options([['id' => 1, 'name' => 'A']], 1, 'Leer');
        $opts = ob_get_clean();
        $this->assertIsString($opts);
        $this->assertStringContainsString('<option value="">Leer</option>', $opts);
        $this->assertStringContainsString('selected', $opts);
        $this->assertStringContainsString('>A</option>', $opts);

        ob_start();
        (new ViewHelpers())->dayPicker('/brett', '2026-11-16');
        $picker = ob_get_clean();
        $this->assertIsString($picker);
        $this->assertStringContainsString('action="/brett"', $picker);
        $this->assertStringContainsString('value="2026-11-16"', $picker);
    }

    public function testSeiteRendersLayoutWithTitleAndBody(): void
    {
        $html = (new ViewHelpers())->seite('Titel', '<p>Inhalt</p>', '2026-11-16');
        $this->assertStringContainsString('Titel', $html);
        $this->assertStringContainsString('<p>Inhalt</p>', $html);
        $this->assertStringContainsString('Stadttheater', $html);
        $this->assertStringContainsString('2026-11-16', $html);
    }

    public function testRenderTemplateExtractsVarsIntoTemplate(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'theater-tpl-');
        $this->assertNotFalse($path);
        file_put_contents($path, '<?= $label ?>-<?= $n ?>');
        try {
            $html = (new ViewHelpers())->renderTemplate($path, ['label' => 'Hi', 'n' => 3]);
            $this->assertSame('Hi-3', $html);
        } finally {
            unlink($path);
        }
    }
}
