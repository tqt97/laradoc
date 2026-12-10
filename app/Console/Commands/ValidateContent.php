<?php

namespace App\Console\Commands;

use App\Support\ContentValidator;
use Illuminate\Console\Command;

class ValidateContent extends Command
{
    protected $signature = 'content:validate {path? : Markdown directory to validate} {--strict : Treat warnings as errors}';

    protected $description = 'Validate Markdown frontmatter, local images, and duplicate titles';

    public function handle(ContentValidator $validator): int
    {
        $path = $this->argument('path') ?: base_path('prezet/content');
        $issues = $validator->validate($path);

        foreach ($issues as $issue) {
            $line = sprintf('[%s] %s: %s', strtoupper($issue['severity']), $issue['file'], $issue['message']);
            $issue['severity'] === 'error' || $this->option('strict')
                ? $this->error($line)
                : $this->warn($line);
        }

        $errors = count(array_filter($issues, fn (array $issue): bool => $issue['severity'] === 'error'));
        $warnings = count($issues) - $errors;
        $this->line("Validated {$path}: {$errors} error(s), {$warnings} warning(s).");

        return $errors > 0 || ($this->option('strict') && $warnings > 0) ? self::FAILURE : self::SUCCESS;
    }
}
