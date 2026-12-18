<?php

namespace App\Support;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class ContentValidator
{
    /**
     * @return list<array{severity: string, file: string, message: string}>
     */
    public function validate(string $directory): array
    {
        $files = $this->markdownFiles($directory);
        $issues = [];
        $titles = [];

        foreach ($files as $file) {
            $relativePath = ltrim(str_replace(rtrim($directory, DIRECTORY_SEPARATOR), '', $file->getPathname()), DIRECTORY_SEPARATOR);
            $document = $this->readDocument($file->getPathname());

            foreach (['title', 'date'] as $field) {
                if (empty($document['frontmatter'][$field])) {
                    $issues[] = $this->issue('error', $relativePath, "Missing required frontmatter field: {$field}");
                }
            }

            if (empty($document['frontmatter']['excerpt']) && empty($document['frontmatter']['description'])) {
                $issues[] = $this->issue('error', $relativePath, 'Missing required frontmatter field: excerpt or description');
            }

            foreach (['verified_at', 'examples_verified_at'] as $dateField) {
                $verificationDate = trim((string) ($document['frontmatter'][$dateField] ?? ''));
                if ($verificationDate !== '' && strtotime($verificationDate) === false) {
                    $issues[] = $this->issue('error', $relativePath, "Frontmatter {$dateField} must be a valid date.");
                }
            }

            $version = trim((string) ($document['frontmatter']['laravel_version'] ?? ''));
            if ($version !== '' && ! preg_match('/^\d+(?:\.\d+){0,2}(?:\+)?$/', $version)) {
                $issues[] = $this->issue('warning', $relativePath, 'laravel_version should use a version such as 12 or 12.1.');
            }

            $title = trim((string) ($document['frontmatter']['title'] ?? ''));
            if ($title !== '') {
                $titles[mb_strtolower($title)][] = $relativePath;
            }

            $image = trim((string) ($document['frontmatter']['image'] ?? ''));
            if (str_starts_with($image, '/prezet/img/')) {
                $projectRoot = function_exists('base_path') && method_exists(app(), 'basePath')
                    ? base_path()
                    : dirname(__DIR__, 2);
                $imagePath = $projectRoot.'/prezet/images/'.substr($image, strlen('/prezet/img/'));
                if (! is_file($imagePath)) {
                    $issues[] = $this->issue('error', $relativePath, "Local image does not exist: {$image}");
                }
            }
        }

        foreach ($titles as $title => $paths) {
            if (count($paths) < 2) {
                continue;
            }

            foreach (array_slice($paths, 1) as $path) {
                $issues[] = $this->issue('warning', $path, "Duplicate title: {$title}; canonical file: {$paths[0]}");
            }
        }

        usort($issues, fn (array $left, array $right): int => [$left['severity'], $left['file'], $left['message']] <=> [$right['severity'], $right['file'], $right['message']]);

        return $issues;
    }

    /**
     * @return list<SplFileInfo>
     */
    private function markdownFiles(string $directory): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'md') {
                $files[] = $file;
            }
        }

        usort($files, fn (SplFileInfo $left, SplFileInfo $right): int => $left->getPathname() <=> $right->getPathname());

        return $files;
    }

    /**
     * @return array{frontmatter: array<string, string>, body: string}
     */
    private function readDocument(string $path): array
    {
        $content = file_get_contents($path) ?: '';
        $frontmatter = [];

        if (str_starts_with($content, "---\n")) {
            $end = strpos($content, "\n---", 4);
            if ($end !== false) {
                $frontmatter = $this->parseFrontmatter(substr($content, 4, $end - 4));
            }
        }

        return [
            'frontmatter' => $frontmatter,
            'body' => $content,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function parseFrontmatter(string $frontmatter): array
    {
        $values = [];

        foreach (preg_split('/\R/', $frontmatter) ?: [] as $line) {
            if (preg_match('/^([A-Za-z_][A-Za-z0-9_-]*):\s*(.*)$/', trim($line), $matches)) {
                $values[$matches[1]] = trim($matches[2], " \t\"'");
            }
        }

        return $values;
    }

    /** @return array{severity: string, file: string, message: string} */
    private function issue(string $severity, string $file, string $message): array
    {
        return compact('severity', 'file', 'message');
    }
}
