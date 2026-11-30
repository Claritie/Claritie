<?php

/** Inspect source text and PHP tokens for enforceable Claritie formatting rules. */
function styleViolations(string $source): array
{
    // Collect every violation rather than stopping at the first one.
    $violations = [];
    // Retain physical source lines for whitespace and preceding-line checks.
    $lines      = explode("\n", $source);

    // Reject a byte-order mark before PHP output.
    if (str_starts_with($source, "\xEF\xBB\xBF")) $violations[] = '1: UTF-8 BOM is not permitted.';
    // Require LF line endings consistently across platforms.
    if (str_contains($source, "\r")) $violations[] = '1: Use LF line endings.';
    // Require a single terminal newline, not a missing or extra blank line.
    if (!str_ends_with($source, "\n") || str_ends_with($source, "\n\n")) $violations[] = '1: Use exactly one final newline.';

    // Inspect physical lines for whitespace problems independently of token checks.
    foreach ($lines as $index => $line)
    {
        // Reject spaces or tabs at the end of any line.
        if (preg_match('/[ \t]+$/', $line)) $violations[] = ($index + 1).': Trailing whitespace.';
        // Reject tabs in leading indentation.
        if (preg_match('/^ *\t/', $line)) $violations[] = ($index + 1).': Indent with spaces, not tabs.';
    }

    // Tokenize PHP so strings and comments cannot be mistaken for executable operators or keywords.
    $tokens = token_get_all($source);
    // Track the current token's physical line, starting at line one.
    $line   = 1;

    // Inspect each PHP token and its neighbors.
    foreach ($tokens as $index => $token)
    {
        // Extract the token text for line counting and keyword recognition.
        $text = is_array($token) ? $token[1] : $token;

        // Only executable return and throw tokens trigger the statement layout rule.
        if (is_array($token) && in_array($token[0], [T_RETURN, T_THROW], true))
        {
            // Read the physical line containing the keyword to detect inline statements.
            $lineStart = $lines[$line - 1] ?? '';
            // Normalize the keyword for case-insensitive checking and diagnostics.
            $keyword   = strtolower($text);

            // Require a standalone statement and exactly one empty preceding line.
            if (!preg_match('/^ *'.preg_quote($keyword, '/').'\b/i', $lineStart) ||
                $line < 2 || $lines[$line - 2] !== '' ||
                ($line > 2 && $lines[$line - 3] === ''))
            {
                // Record the precise line and required return/throw layout.
                $violations[] = $line.': Put '.$keyword.' on its own statement line with exactly one empty line above.';
            }
        }

        // Inspect only the concatenation punctuation token, not periods embedded in literals.
        if ($token === '.')
        {
            // Read the immediate preceding token to detect left-side whitespace.
            $previous = $tokens[$index - 1] ?? null;
            // Read the immediate following token to detect right-side whitespace.
            $next     = $tokens[$index + 1] ?? null;

            // Reject a whitespace token on either side of the concatenation operator.
            if ((is_array($previous) && $previous[0] === T_WHITESPACE) ||
                (is_array($next) && $next[0] === T_WHITESPACE))
            {
                // Record the offending concatenation line.
                $violations[] = $line.': No whitespace around string concatenation (.).';
            }
        }

        // Advance the physical line counter by the newlines in the current token.
        $line += substr_count($text, "\n");
    }
    // Return all recorded diagnostics for the supplied source.

    return $violations;
}

// Run the checker against known valid and invalid samples instead of scanning the repository.
if (in_array('--self-test', $argv, true))
{
    // Provide correctly spaced return and concatenation statements as a positive control.
    $valid = "<?php\n\nfunction example()\n{\n\n    return 'a'.'b';\n}\n";
    // Exercise inline return, spaced concatenation and a throw lacking a blank line.
    $invalid = "<?php\nfunction example()\n{\n    if (true) return 'a' . 'b';\n    throw new Exception();\n}\n";
    // Verify that comment and string contents are not mistaken for executable tokens.
    $literal = "<?php\n// return and throw with a . b\n\$text = 'a . b; return; throw;';\n";
    // Verify that more than one empty line before a return is rejected.
    $multiple = "<?php\n\nfunction example()\n{\n\n\n    return null;\n}\n";
    // Verify tab indentation and trailing whitespace are independently reported.
    $leading = "<?php\n\nfunction example()\n{\n    \t\$value = 1; \n\n    return \$value;\n}\n";
    // Pair each source sample with its expected violation count.
    $cases = [
        [0, $valid],
        [3, $invalid],
        [0, $literal],
        [1, $multiple],
        [2, $leading],
    ];

    // Run every self-test with the same production checker.
    foreach ($cases as [$expected, $source])
    {
        // Count actual violations to detect both false positives and missed violations.
        $actual = count(styleViolations($source));

        // Fail the checker self-test if its behavior differs from the expected count.
        if ($actual !== $expected)
        {
            fwrite(STDERR, "Style self-test expected $expected, got $actual.\n");
            // Fail the checker itself so CI cannot accept an unreliable style gate.
            exit(1);
        }
    }

    echo "5 style self-tests passed.\n";
    // Report self-test success only after every fixture matches its expectation.
    exit(0);
}

// Anchor the scan to the repository root, not the invocation directory.
$root = dirname(__DIR__);
// Include the root HTTP front controller before traversing first-party directories.
$paths = [$root.'/index.php'];

// Scan all first-party source roots including tests and development tools.
foreach (['Core', 'Configurations', 'Events', 'Middleware', 'Models', 'UseCases', 'Views', 'Tests', 'Tools', 'public'] as $directory)
{
    // Resolve the current source directory against the repository root.
    $path = $root.'/'.$directory;

    // Skip optional source directories that have not yet been created.
    if (!is_dir($path)) continue;

    // Walk the selected source tree recursively without scanning dot entries.
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)) as $file)
    {
        // Include only regular files ending in the PHP extension.
        if ($file->isFile() && $file->getExtension() === 'php') $paths[] = $file->getPathname();
    }
}

// Keep the diagnostic order stable across filesystems and runs.
sort($paths);
// Track the total number of violations across all files.
$count = 0;

// Check each source file in stable sorted order.
foreach ($paths as $path)
{
    // Print every violation with a repository-relative file path.
    foreach (styleViolations(file_get_contents($path)) as $violation)
    {
        fwrite(STDERR, substr($path, strlen($root) + 1).':'.$violation."\n");
        // Increment the count so any finding makes CI fail.
        $count++;
    }
}

echo count($paths)." PHP files checked; $count style violations.\n";
// Return a failing process status when any style violation was found.
exit($count === 0 ? 0 : 1);
