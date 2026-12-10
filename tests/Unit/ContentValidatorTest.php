<?php

namespace Tests\Unit;

use App\Support\ContentValidator;
use PHPUnit\Framework\TestCase;

class ContentValidatorTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().'/laradoc-content-validator-'.uniqid();
        mkdir($this->directory, 0755, true);
    }

    protected function tearDown(): void
    {
        $files = glob($this->directory.'/*.md') ?: [];
        foreach ($files as $file) {
            unlink($file);
        }
        rmdir($this->directory);
        parent::tearDown();
    }

    public function test_reports_missing_required_frontmatter(): void
    {
        file_put_contents($this->directory.'/missing.md', "---\ntitle: Missing date\n---\n\nBody\n");

        $issues = (new ContentValidator)->validate($this->directory);

        $this->assertSame('missing.md', $issues[0]['file']);
        $this->assertStringContainsString('date', $issues[0]['message']);
        $this->assertSame('error', $issues[0]['severity']);
    }

    public function test_reports_broken_local_image_and_duplicate_title(): void
    {
        $content = "---\ntitle: Same title\nexcerpt: A useful article\ndate: 2026-12-10\nimage: /prezet/img/ogimages/missing.webp\n---\n\nBody\n";
        file_put_contents($this->directory.'/one.md', $content);
        file_put_contents($this->directory.'/two.md', $content);

        $issues = (new ContentValidator)->validate($this->directory);
        $messages = array_column($issues, 'message');

        $this->assertTrue(collect($messages)->contains(fn ($message) => str_contains($message, 'does not exist')));
        $this->assertTrue(collect($messages)->contains(fn ($message) => str_contains($message, 'Duplicate title')));
    }

    public function test_accepts_valid_markdown(): void
    {
        file_put_contents($this->directory.'/valid.md', "---\ntitle: Valid article\nexcerpt: A useful article\ndate: 2026-12-10\n---\n\n# Valid article\n\nBody\n");

        $this->assertSame([], (new ContentValidator)->validate($this->directory));
    }
}
