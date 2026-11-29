<?php

declare(strict_types=1);

namespace FullStackAppCo\AgentExtras\Console\Commands\Git;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PhpToken;

class ExtractNonEssentialCommentsCommand extends Command
{
    protected const string DIRECTIVE = '/@(phpstan|psalm|phan)-|@codeCoverageIgnore|@noRector|@noinspection|@infection-ignore|phpcs:|php-cs-fixer-ignore/i';

    protected const string PHPDOC_TAG = '/(?:^|[\s*{])@[a-zA-Z]/';

    protected const int CONTEXT_LINES = 3;

    protected $signature = 'agent-extras:nonessential-comments
        {paths?* : The PHP files to inspect, defaulting to the staged PHP files with --staged}
        {--staged : Inspect the staged version of each file, listing only the comments on lines the commit adds}';

    protected $description = 'List the comments and tagless docblocks in the given files, with the code after them.';

    public function handle(): int
    {
        $paths = Collection::make($this->argument('paths'));

        if ($paths->isEmpty() && ! $this->option('staged')) {
            $this->error('Pass the PHP files to inspect, or --staged to inspect the staged PHP files.');

            return self::FAILURE;
        }

        if ($paths->isEmpty()) {
            $paths = $this->stagedPaths();
        }

        $paths
            ->flatMap(fn (string $path): Collection => $this->report($path))
            ->each(function (string $block, int $index): void {
                if ($index > 0) {
                    $this->newLine();
                }

                Str::of($block)->explode(PHP_EOL)->each(fn (string $line) => $this->line($line));
            });

        return self::SUCCESS;
    }

    /**
     * @return Collection<int, string>
     */
    protected function report(string $path): Collection
    {
        $source = $this->option('staged') ? $this->stagedSource($path) : $this->workingSource($path);

        if ($source === null) {
            return new Collection;
        }

        $lines = Str::of($source)->explode("\n")->all();
        $added = $this->option('staged') ? $this->addedLines($path) : null;

        return $this->blocks($source)
            ->filter(fn (Collection $block): bool => $added === null || $this->touches($block, $added))
            ->map(fn (Collection $block): string => $this->render($path, $block, $lines));
    }

    /**
     * @return Collection<int, non-falsy-string>
     */
    protected function stagedPaths(): Collection
    {
        $output = Process::run(['git', 'diff', '--cached', '--name-only', '--relative', '--diff-filter=ACM', '--', '*.php'])->output();

        return Str::of($output)->explode("\n")->filter()->values();
    }

    protected function workingSource(string $path): ?string
    {
        return is_file($path) ? (string) file_get_contents($path) : null;
    }

    protected function stagedSource(string $path): ?string
    {
        $result = Process::run(['git', 'show', ":./{$path}"]);

        return $result->successful() ? $result->output() : null;
    }

    /**
     * @return Collection<int, int>
     */
    protected function addedLines(string $path): Collection
    {
        $diff = Process::run(['git', 'diff', '--cached', '--unified=0', '--no-color', '--', $path])->output();

        preg_match_all('/^@@ -\S+ \+(\d+)(?:,(\d+))? @@/m', $diff, $hunks, PREG_SET_ORDER);

        return Collection::make($hunks)->flatMap(function (array $hunk): array {
            $count = isset($hunk[2]) && $hunk[2] !== '' ? (int) $hunk[2] : 1;

            return $count > 0 ? range((int) $hunk[1], (int) $hunk[1] + $count - 1) : [];
        });
    }

    /**
     * @param  Collection<int, PhpToken>  $block
     * @param  Collection<int, int>  $added
     */
    protected function touches(Collection $block, Collection $added): bool
    {
        $start = $block->first()->line;
        $end = $this->endLine($block->last());

        return $added->contains(fn (int $line): bool => $line >= $start && $line <= $end);
    }

    protected function isComment(PhpToken $token): bool
    {
        if ($token->is(T_DOC_COMMENT)) {
            return preg_match(self::PHPDOC_TAG, $token->text) !== 1;
        }

        return $token->is(T_COMMENT) && preg_match(self::DIRECTIVE, $token->text) !== 1;
    }

    /**
     * Group comments on consecutive lines with no code between them, such as
     * a run of `//` lines, into one block so each is reviewed as a whole.
     *
     * @return Collection<int, Collection<int, PhpToken>>
     */
    protected function blocks(string $source): Collection
    {
        $blocks = [];
        $last = null;

        foreach (PhpToken::tokenize($source) as $token) {
            if ($token->is(T_WHITESPACE)) {
                continue;
            }

            if (! $this->isComment($token)) {
                $last = null;

                continue;
            }

            if ($last instanceof PhpToken && $token->line === $this->endLine($last) + 1) {
                $blocks[array_key_last($blocks)][] = $token;
            } else {
                $blocks[] = [$token];
            }

            $last = $token;
        }

        return Collection::make($blocks)->map(Collection::make(...));
    }

    protected function endLine(PhpToken $token): int
    {
        return $token->line + Str::substrCount(Str::rtrim($token->text, "\n"), "\n");
    }

    /**
     * @param  Collection<int, PhpToken>  $block
     * @param  list<string>  $lines
     */
    protected function render(string $path, Collection $block, array $lines): string
    {
        $start = $block->first()->line;
        $end = $this->endLine($block->last());
        $last = min(count($lines), $end + self::CONTEXT_LINES);
        $range = $start === $end ? "{$start}" : "{$start}-{$end}";

        return Collection::range($start, $last)
            ->map(fn (int $number): string => Str::rtrim(Str::padLeft((string) $number, Str::length((string) $last)).' | '.$lines[$number - 1]))
            ->prepend("{$path}:{$range}")
            ->implode(PHP_EOL);
    }
}
