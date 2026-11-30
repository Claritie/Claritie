<?php

function styleViolations(string $source): array
{
    $violations = [];
    $lines      = explode("\n", $source);

    if (str_starts_with($source, "\xEF\xBB\xBF")) $violations[] = '1: UTF-8 BOM is not permitted.';
    if (str_contains($source, "\r")) $violations[] = '1: Use LF line endings.';
    if (!str_ends_with($source, "\n") || str_ends_with($source, "\n\n")) $violations[] = '1: Use exactly one final newline.';

    foreach ($lines as $index => $line)
    {
        if (preg_match('/[ \t]+$/', $line)) $violations[] = ($index + 1).': Trailing whitespace.';
        if (preg_match('/^ *\t/', $line)) $violations[] = ($index + 1).': Indent with spaces, not tabs.';
    }

    $tokens = token_get_all($source);
    $line   = 1;

    foreach ($tokens as $index => $token)
    {
        $text = is_array($token) ? $token[1] : $token;

        if (is_array($token) && in_array($token[0], [T_RETURN, T_THROW], true))
        {
            $lineStart = $lines[$line - 1] ?? '';
            $keyword   = strtolower($text);

            if (!preg_match('/^ *'.preg_quote($keyword, '/').'\b/i', $lineStart) ||
                $line < 2 || $lines[$line - 2] !== '' ||
                ($line > 2 && $lines[$line - 3] === ''))
            {
                $violations[] = $line.': Put '.$keyword.' on its own statement line with exactly one empty line above.';
            }
        }

        if ($token === '.')
        {
            $previous = $tokens[$index - 1] ?? null;
            $next     = $tokens[$index + 1] ?? null;

            if ((is_array($previous) && $previous[0] === T_WHITESPACE) ||
                (is_array($next) && $next[0] === T_WHITESPACE))
            {
                $violations[] = $line.': No whitespace around string concatenation (.).';
            }
        }

        $line += substr_count($text, "\n");
    }

    return $violations;
}

if (in_array('--self-test', $argv, true))
{
    $valid = "<?php\n\nfunction example()\n{\n\n    return 'a'.'b';\n}\n";
    $invalid = "<?php\nfunction example()\n{\n    if (true) return 'a' . 'b';\n    throw new Exception();\n}\n";
    $literal = "<?php\n// return and throw with a . b\n\$text = 'a . b; return; throw;';\n";
    $multiple = "<?php\n\nfunction example()\n{\n\n\n    return null;\n}\n";
    $leading = "<?php\n\nfunction example()\n{\n    \t\$value = 1; \n\n    return \$value;\n}\n";
    $cases = [
        [0, $valid],
        [3, $invalid],
        [0, $literal],
        [1, $multiple],
        [2, $leading],
    ];

    foreach ($cases as [$expected, $source])
    {
        $actual = count(styleViolations($source));

        if ($actual !== $expected)
        {
            fwrite(STDERR, "Style self-test expected $expected, got $actual.\n");
            exit(1);
        }
    }

    echo "5 style self-tests passed.\n";
    exit(0);
}

$root = dirname(__DIR__);
$paths = [$root.'/index.php'];

foreach (['Core', 'Configurations', 'Events', 'Middleware', 'Models', 'UseCases', 'Views', 'Tests', 'Tools', 'public'] as $directory)
{
    $path = $root.'/'.$directory;

    if (!is_dir($path)) continue;

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)) as $file)
    {
        if ($file->isFile() && $file->getExtension() === 'php') $paths[] = $file->getPathname();
    }
}

sort($paths);
$count = 0;

foreach ($paths as $path)
{
    foreach (styleViolations(file_get_contents($path)) as $violation)
    {
        fwrite(STDERR, substr($path, strlen($root) + 1).':'.$violation."\n");
        $count++;
    }
}

echo count($paths)." PHP files checked; $count style violations.\n";
exit($count === 0 ? 0 : 1);
