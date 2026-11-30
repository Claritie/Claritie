<?php

// Inspect first-party PHP source and return line-numbered violations of the mechanically enforced style rules.
function styleViolations(string $source): array
{
    // Collect all violations instead of stopping after the first formatting error.
    $violations = [];
    // Retain physical source lines for blank-line and whitespace validation.
    $lines      = explode("\n", $source);

    // Reject a UTF-8 byte-order mark that could emit output before headers.
    if (str_starts_with($source, "\xEF\xBB\xBF")) $violations[] = '1: UTF-8 BOM is not permitted.';
    // Reject carriage returns so source uses LF consistently.
    if (str_contains($source, "\r")) $violations[] = '1: Use LF line endings.';
    // Require a single trailing newline and no extra blank lines at EOF.
    if (!str_ends_with($source, "\n") || str_ends_with($source, "\n\n")) $violations[] = '1: Use exactly one final newline.';

    // Check physical whitespace on every source line.
    foreach ($lines as $index => $line)
    {
        // Flag trailing spaces or tabs, including whitespace-only blank lines.
        if (preg_match('/[ \t]+$/', $line)) $violations[] = ($index + 1).': Trailing whitespace.';
        // Flag indentation tabs even when preceded by spaces.
        if (preg_match('/^ *\t/', $line)) $violations[] = ($index + 1).': Indent with spaces, not tabs.';
    }

    // Tokenize PHP so keywords and operators in strings or comments are not mistaken for code.
    $tokens = token_get_all($source);
    // Track the current physical line while traversing tokens.
    $line   = 1;

    // Inspect each PHP token and its neighbors for statement and concatenation rules.
    foreach ($tokens as $index => $token)
    {
        // Extract the text consistently from structured tokens and single-character tokens.
        $text = is_array($token) ? $token[1] : $token;

        // Inspect only actual return and throw language tokens.
        if (is_array($token) && in_array($token[0], [T_RETURN, T_THROW], true))
        {
            // Retrieve the complete source line containing the keyword.
            $lineStart = $lines[$line - 1] ?? '';
            // Normalize the diagnostic label and matching expression.
            $keyword   = strtolower($text);

            // Require an own-line keyword, one empty preceding line, and no second empty line above it.
            if (!preg_match('/^ *'.preg_quote($keyword, '/').'\b/i', $lineStart) ||
                $line < 2 || $lines[$line - 2] !== '' ||
                ($line > 2 && $lines[$line - 3] === ''))
            {
                // Report the exact keyword and source line when the statement layout is invalid.
                $violations[] = $line.': Put '.$keyword.' on its own statement line with exactly one empty line above.';
            }
        }

        // Inspect only a literal concatenation operator, not decimal values or quoted dots.
        if ($token === '.')
        {
            // Get the preceding token, if present, to check whitespace before the dot.
            $previous = $tokens[$index - 1] ?? null;
            // Get the following token, if present, to check whitespace after the dot.
            $next     = $tokens[$index + 1] ?? null;

            // Either adjacent whitespace token constitutes a concatenation violation.
            if ((is_array($previous) && $previous[0] === T_WHITESPACE) ||
                (is_array($next) && $next[0] === T_WHITESPACE))
            {
                // Record the operator violation with its physical line number.
                $violations[] = $line.': No whitespace around string concatenation (.).';
            }
        }

        // Advance by the number of embedded newlines so multiline comments and strings remain accounted for.
        $line += substr_count($text, "\n");
    }
    // Return every recorded diagnostic for the caller to report or assert.

    return $violations;
}

// Run the independent style-checker fixtures instead of scanning the repository when requested.
if (in_array('--self-test', $argv, true))
{
    // Represent a correctly spaced return with compact concatenation.
    $valid = "<?php\n\nfunction example()\n{\n\n    return 'a'.'b';\n}\n";
    // Represent inline return, missing throw separation and spaced concatenation violations.
    $invalid = "<?php\nfunction example()\n{\n    if (true) return 'a' . 'b';\n    throw new Exception();\n}\n";
    // Ensure misleading keywords and dots in strings and comments do not trigger rules.
    $literal = "<?php\n// return and throw with a . b\n\$text = 'a . b; return; throw;';\n";
    // Verify that more than one empty line before a return is rejected.
    $multiple = "<?php\n\nfunction example()\n{\n\n\n    return null;\n}\n";
    // Verify indentation tabs and trailing whitespace are detected.
    $leading = "<?php\n\nfunction example()\n{\n    \t\$value = 1; \n\n    return \$value;\n}\n";
    // Pair each source fixture with its exact expected violation count.
    $cases = [
        [0, $valid],
        [3, $invalid],
        [0, $literal],
        [1, $multiple],
        [2, $leading],
    ];

    // Run every fixture through the same token-based checker used in CI.
    foreach ($cases as [$expected, $source])
    {
        // Count detected violations to compare with the known expected result.
        $actual = count(styleViolations($source));

        // Any mismatch means the checker itself is unreliable.
        if ($actual !== $expected)
        {
            fwrite(STDERR, "Style self-test expected $expected, got $actual.\n");
            // Fail the self-test command immediately when a fixture disagrees.
            exit(1);
        }
    }

    echo "5 style self-tests passed.\n";
    // Report success only after every fixture matches its expectation.
    exit(0);
}

// Resolve the project root without relying on the shell working directory.
$root = dirname(__DIR__);
// Start with the root HTTP controller, which is not inside a scanned subdirectory.
$paths = [$root.'/index.php'];

// Include every first-party source, application, fixture and tooling directory.
foreach (['Core', 'Configurations', 'Events', 'Middleware', 'Models', 'UseCases', 'Views', 'Tests', 'Tools', 'public'] as $directory)
{
    // Resolve the next configured directory relative to the project root.
    $path = $root.'/'.$directory;

    // Treat absent application extension directories as empty.
    if (!is_dir($path)) continue;

    // Walk the full directory tree while ignoring dot navigation entries.
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)) as $file)
    {
        // Add only regular PHP files to the lint list, excluding other file types.
        if ($file->isFile() && $file->getExtension() === 'php') $paths[] = $file->getPathname();
    }
}

// Make diagnostic ordering deterministic across platforms and runs.
sort($paths);
// Initialize the aggregate style violation counter.
$count = 0;

// Check every discovered PHP file independently.
foreach ($paths as $path)
{
    // Report every violation from each file using its repository-relative path.
    foreach (styleViolations(file_get_contents($path)) as $violation)
    {
        fwrite(STDERR, substr($path, strlen($root) + 1).':'.$violation."\n");
        // Count each diagnostic so the command can fail if any violation exists.
        $count++;
    }
}

echo count($paths)." PHP files checked; $count style violations.\n";
// Use zero exit status only when all scanned source files conform.
exit($count === 0 ? 0 : 1);
