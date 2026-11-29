<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands\Git;

use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExtractNonEssentialCommentsCommandTest extends TestCase
{
    protected string $path;

    protected function setUp(): void
    {
        parent::setUp();

        $this->path = tempnam(sys_get_temp_dir(), 'comments');
    }

    protected function tearDown(): void
    {
        @unlink($this->path);

        parent::tearDown();
    }

    #[Test]
    public function it_lists_the_comments_with_the_code_after_them(): void
    {
        file_put_contents($this->path, <<<'PHP'
            <?php

            $a = 1;
            // Loop over the items
            // and add them up
            $b = 2;
            PHP);

        $this->artisan('agent-extras:nonessential-comments', ['paths' => [$this->path]])
            ->expectsOutputToContain("{$this->path}:4-5")
            ->expectsOutputToContain('4 | // Loop over the items')
            ->expectsOutputToContain('6 | $b = 2;')
            ->assertSuccessful();
    }

    #[Test]
    public function it_ignores_docblocks_with_phpdoc_tags_and_tool_directives(): void
    {
        file_put_contents($this->path, <<<'PHP'
            <?php

            /**
             * A docblock.
             *
             * @return void
             */
            function foo(): void {}
            /** {@inheritDoc} */
            function bar(): void {}
            // @phpstan-ignore-next-line
            $a = foo();
            /* phpcs:ignore */
            $b = 2;
            PHP);

        $this->artisan('agent-extras:nonessential-comments', ['paths' => [$this->path]])
            ->doesntExpectOutputToContain($this->path)
            ->assertSuccessful();
    }

    #[Test]
    public function it_lists_docblocks_without_phpdoc_tags(): void
    {
        file_put_contents($this->path, <<<'PHP'
            <?php

            /**
             * Get the user.
             */
            function getUser(): void {}
            PHP);

        $this->artisan('agent-extras:nonessential-comments', ['paths' => [$this->path]])
            ->expectsOutputToContain("{$this->path}:3-5")
            ->expectsOutputToContain('4 |  * Get the user.')
            ->assertSuccessful();
    }

    #[Test]
    public function it_splits_comments_separated_by_code_into_blocks(): void
    {
        file_put_contents($this->path, <<<'PHP'
            <?php

            // First
            $a = 1;
            // Second
            $b = 2;
            PHP);

        $this->artisan('agent-extras:nonessential-comments', ['paths' => [$this->path]])
            ->expectsOutputToContain("{$this->path}:3")
            ->expectsOutputToContain("{$this->path}:5")
            ->assertSuccessful();
    }

    #[Test]
    public function it_skips_missing_files(): void
    {
        $this->artisan('agent-extras:nonessential-comments', ['paths' => ['missing/Foo.php']])
            ->doesntExpectOutputToContain('missing/Foo.php')
            ->assertSuccessful();
    }

    #[Test]
    public function it_handles_windows_line_endings(): void
    {
        file_put_contents($this->path, "<?php\r\n\r\n/*\r\n * One\r\n */\r\n// Two\r\n\$a = 1;\r\n");

        $this->artisan('agent-extras:nonessential-comments', ['paths' => [$this->path]])
            ->expectsOutputToContain("{$this->path}:3-6")
            ->expectsOutputToContain('7 | $a = 1;')
            ->assertSuccessful();
    }

    #[Test]
    public function it_lists_only_the_comments_on_added_lines_when_staged(): void
    {
        Process::fake([
            '*git*show*' => Process::result(<<<'PHP'
                <?php

                // Old comment
                $a = 1;
                // New comment
                $b = 2;
                PHP),
            '*git*diff*--cached*' => Process::result("@@ -4,0 +5 @@\n+// New comment\n"),
        ]);

        $this->artisan('agent-extras:nonessential-comments', ['paths' => ['src/Foo.php'], '--staged' => true])
            ->expectsOutputToContain('src/Foo.php:5')
            ->doesntExpectOutputToContain('src/Foo.php:3')
            ->assertSuccessful();
    }

    #[Test]
    public function it_lists_a_block_when_any_of_its_lines_are_added_when_staged(): void
    {
        Process::fake([
            '*git*show*' => Process::result(<<<'PHP'
                <?php

                // First line
                // Second line
                $a = 1;
                PHP),
            '*git*diff*--cached*' => Process::result("@@ -3,2 +3,2 @@\n-// First\n-// Second\n+// First line\n+// Second line\n"),
        ]);

        $this->artisan('agent-extras:nonessential-comments', ['paths' => ['src/Foo.php'], '--staged' => true])
            ->expectsOutputToContain('src/Foo.php:3-4')
            ->assertSuccessful();
    }

    #[Test]
    public function it_ignores_hunks_that_only_remove_lines_when_staged(): void
    {
        Process::fake([
            '*git*show*' => Process::result("<?php\n\n// Kept\n\$a = 1;\n"),
            '*git*diff*--cached*' => Process::result("@@ -3,1 +2,0 @@\n-\$b = 2;\n"),
        ]);

        $this->artisan('agent-extras:nonessential-comments', ['paths' => ['src/Foo.php'], '--staged' => true])
            ->doesntExpectOutputToContain('src/Foo.php')
            ->assertSuccessful();
    }

    #[Test]
    public function it_reads_the_staged_version_of_the_file_when_staged(): void
    {
        Process::fake([
            '*git*show*' => Process::result("<?php\n\n// Staged\n\$a = 1;\n"),
            '*git*diff*--cached*' => Process::result("@@ -0,0 +1,4 @@\n"),
        ]);

        $this->artisan('agent-extras:nonessential-comments', ['paths' => ['src/Foo.php'], '--staged' => true])
            ->expectsOutputToContain('3 | // Staged')
            ->assertSuccessful();

        Process::assertRan(fn ($process): bool => $process->command === ['git', 'show', ':./src/Foo.php']);
    }

    #[Test]
    public function it_skips_files_that_are_not_staged_when_staged(): void
    {
        Process::fake([
            '*git*show*' => Process::result('', 'fatal: path not in the index', 128),
        ]);

        $this->artisan('agent-extras:nonessential-comments', ['paths' => ['src/Foo.php'], '--staged' => true])
            ->doesntExpectOutputToContain('src/Foo.php')
            ->assertSuccessful();
    }

    #[Test]
    public function it_inspects_the_staged_php_files_when_staged_without_paths(): void
    {
        Process::fake([
            '*git*diff*--name-only*' => Process::result("src/Foo.php\nsrc/Bar.php\n"),
            '*git*show*Foo.php*' => Process::result("<?php\n\n// Foo comment\n\$a = 1;\n"),
            '*git*show*Bar.php*' => Process::result("<?php\n\n// Bar comment\n\$a = 1;\n"),
            '*git*diff*--cached*' => Process::result("@@ -0,0 +1,4 @@\n"),
        ]);

        $this->artisan('agent-extras:nonessential-comments', ['--staged' => true])
            ->expectsOutputToContain('src/Foo.php:3')
            ->expectsOutputToContain('src/Bar.php:3')
            ->assertSuccessful();

        Process::assertRan(fn ($process): bool => $process->command === ['git', 'diff', '--cached', '--name-only', '--relative', '--diff-filter=ACM', '--', '*.php']);
    }

    #[Test]
    public function it_fails_without_paths_when_not_staged(): void
    {
        $this->artisan('agent-extras:nonessential-comments')
            ->expectsOutputToContain('Pass the PHP files to inspect, or --staged to inspect the staged PHP files.')
            ->assertFailed();
    }
}
