<?php
/**
 * Commit gate and stock scanner for Joomla language files (*.ini).
 *
 * Scope: only ini files below a path segment named "language" are
 * treated as language files. Other ini files (for example the php.ini
 * of the Docker build image, where section headers are legal) are out
 * of scope: hook mode ignores them, scan mode reports them as skipped.
 *
 * Two modes:
 * 1. Hook mode (default, no arguments), called from the pre-commit hook:
 *    - Syntax check of every STAGED language file (git show :file,
 *      exactly what the commit would contain): UTF-8 BOM, UTF-8
 *      validity, KEY=value form, section headers, unbalanced value
 *      quotes (escaped \" quotes inside values are legal and are not
 *      counted), duplicate keys (both values are printed, so the
 *      effective one can be decided), parse_ini_string with
 *      INI_SCANNER_RAW (the parser mode Joomla uses), non-empty parser
 *      result.
 *    - Parity check of ALL tracked en-GB/de-DE language file pairs
 *      (staged state of both sides): both files of a pair must define
 *      exactly the same set of keys. Vendor is excluded.
 * 2. Scan mode (--scan): one-off stock audit. Same checks over ALL
 *    tracked .ini files (working tree state), plus non-blocking
 *    formatting hints per pair (blank lines and comment lines), so
 *    stylistic drift between the languages becomes visible without
 *    blocking anything.
 *
 * Counterpart rule: the counterpart of a language file is derived by
 * replacing every occurrence of en-GB with de-DE in the relative path
 * and vice versa. This covers the directory segment and the file name
 * prefix at once. A tracked language file without tracked counterpart
 * is a finding.
 *
 * Rollout order matters: run php build/hooks/check-ini.php --scan first,
 * fix all findings (for example missing keys), and wire the hook line
 * only afterwards. The hook mode blocks every commit while findings
 * exist in the stock.
 *
 * Intended hook line, as the first and cheapest gate of the existing
 * pre-commit hook:
 *     php build/hooks/check-ini.php || exit 1
 *
 * Exit codes: 0 = ok, 1 = findings, 2 = tool error.
 * Runs on the development host, PHP 8.1 or later.
 */

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

const TOOL_ERROR = 2;

/**
 * Run a shell command, return [exitCode, stdout].
 *
 * @return array{0: int, 1: string}
 */
function run(string $cmd): array
{
    $output = [];
    $rc     = 0;
    exec($cmd . ' 2>&1', $output, $rc);

    return [$rc, implode("\n", $output)];
}

/**
 * Shorten a raw line for error output, keeping the message single-line.
 * Uses the mbstring functions when available, byte functions otherwise.
 */
function shorten(string $text, int $max = 80): string
{
    $text = str_replace(["\r", "\n"], ' ', $text);

    if (function_exists('mb_strlen')) {
        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 3) . '...' : $text;
    }

    return strlen($text) > $max ? substr($text, 0, $max - 3) . '...' : $text;
}

/**
 * Syntax check of one ini file content, return a list of error strings
 * (empty list = ok). Errors carry line numbers wherever possible.
 *
 * @return string[]
 */
function syntaxCheck(string $content): array
{
    $errors = [];

    if (str_starts_with($content, "\xEF\xBB\xBF")) {
        $errors[] = 'line 1: UTF-8 BOM found, Joomla language files must not start with a BOM';
    }

    if (preg_match('//u', $content) !== 1) {
        $errors[] = 'file is not valid UTF-8';
    }

    $seenKeys = [];
    $lines    = explode("\n", $content);

    foreach ($lines as $index => $line) {
        $lineNo  = $index + 1;
        $trimmed = trim($line);

        if ($trimmed === '' || str_starts_with($trimmed, ';')) {
            continue;
        }

        if (preg_match('/^\[.*\]$/', $trimmed) === 1) {
            $errors[] = "line {$lineNo}: section headers are not allowed in Joomla language files";

            continue;
        }

        if (preg_match('/^([A-Za-z0-9_]+)[ \t]*=/', $trimmed, $matches) !== 1) {
            $errors[] = "line {$lineNo}: neither comment nor empty nor KEY=value: {$trimmed}";

            continue;
        }

        $key = $matches[1];

        if (isset($seenKeys[$key])) {
            $errors[] = 'line ' . $lineNo . ': duplicate key ' . $key
                . ', line ' . $seenKeys[$key]['line'] . ': ' . shorten($seenKeys[$key]['value'])
                . ' | line ' . $lineNo . ': ' . shorten($trimmed);
        } else {
            $seenKeys[$key] = ['line' => $lineNo, 'value' => $trimmed];
        }

        // Escaped quotes inside a value are legal, Joomla loads language
        // files with INI_SCANNER_RAW and keeps them. Only quotes that are
        // not escaped can pair the value delimiters.
        $quoteProbe = str_replace('\\"', '', $trimmed);

        if (substr_count($quoteProbe, '"') % 2 !== 0) {
            $errors[] = 'line ' . $lineNo . ': odd number of quotes, value quotes probably unbalanced: '
                . shorten($trimmed);
        }
    }

    $parsed = @parse_ini_string($content, false, INI_SCANNER_RAW);

    if ($parsed === false) {
        $errors[] = 'parse_ini_string with INI_SCANNER_RAW failed, see the suspect lines above';
    } elseif ($parsed === []) {
        $errors[] = 'parser found no keys at all, the file is empty or malformed';
    }

    return $errors;
}

/**
 * Extract the key map of one ini content: key => first line number.
 * Duplicate keys are reported by syntaxCheck, not here.
 *
 * @return array<string, int>
 */
function extractKeys(string $content): array
{
    $keys = [];

    foreach (explode("\n", $content) as $index => $line) {
        $trimmed = trim($line);

        if ($trimmed === '' || str_starts_with($trimmed, ';')) {
            continue;
        }

        if (preg_match('/^([A-Za-z0-9_]+)[ \t]*=/', $trimmed, $matches) === 1) {
            $keys[$matches[1]] = $index + 1;
        }
    }

    return $keys;
}

/**
 * All tracked ini files, vendor excluded.
 *
 * @return string[]
 */
function trackedIniFiles(string $repoRoot): array
{
    [$rc, $out] = run('git -C ' . escapeshellarg($repoRoot) . ' ls-files -- "*.ini"');

    if ($rc !== 0) {
        fwrite(STDERR, "check-ini: git ls-files failed with exit code {$rc}\n");
        exit(TOOL_ERROR);
    }

    $files = array_values(array_filter(array_map('trim', explode("\n", $out))));

    return array_values(array_filter(
        $files,
        static fn (string $file): bool => $file !== '' && !str_contains($file, 'vendor/')
    ));
}

/**
 * True if a path is a Joomla language file: it must live below a path
 * segment named "language". Configuration files like the php.ini of
 * the Docker build image are out of scope, in hook and scan mode.
 * Vendor is excluded as well.
 */
function isLanguageIni(string $relativePath): bool
{
    if (str_contains($relativePath, 'vendor/')) {
        return false;
    }

    return in_array('language', explode('/', $relativePath), true);
}

/**
 * Staged content of a file, null if not resolvable in the index.
 */
function readStaged(string $repoRoot, string $relativePath): ?string
{
    [$rc, $out] = run('git -C ' . escapeshellarg($repoRoot) . ' show :' . escapeshellarg($relativePath));

    if ($rc !== 0) {
        return null;
    }

    return $out;
}

/**
 * Working tree content of a file, null if not readable.
 */
function readWorktree(string $repoRoot, string $relativePath): ?string
{
    $content = @file_get_contents($repoRoot . '/' . $relativePath);

    return $content === false ? null : $content;
}

/**
 * Pair id of a language file path: the en-GB normalized form.
 * Language files carry their language tag in the directory segment
 * and in the file name prefix, so both are normalized away.
 */
function pairId(string $relativePath): string
{
    return str_replace('de-DE', 'en-GB', $relativePath);
}

/**
 * True if the path belongs to a supported language pair.
 */
function isLanguagePairFile(string $relativePath): bool
{
    return str_contains($relativePath, 'en-GB') || str_contains($relativePath, 'de-DE');
}

/**
 * Parity check over all tracked en-GB/de-DE pairs.
 * The reader closure returns the content to compare for one file.
 * Returns a list of error strings, empty list = all pairs consistent.
 *
 * @param callable(string): ?string $reader
 *
 * @return string[]
 */
function parityCheck(string $repoRoot, array $tracked, callable $reader): array
{
    $pairs = [];

    foreach ($tracked as $file) {
        if (!isLanguagePairFile($file)) {
            continue;
        }

        $pairs[pairId($file)][$file] = null;
    }

    $errors = [];

    foreach ($pairs as $pairId => $members) {
        if (count($members) !== 2) {
            $errors[] = "parity: {$pairId} has no complete en-GB/de-DE counterpart pair";

            continue;
        }

        $keysByFile = [];

        foreach (array_keys($members) as $file) {
            $content = $reader($file);

            if ($content === null) {
                $errors[] = "parity: {$file} not readable, cannot compare";

                continue 2;
            }

            $keysByFile[$file] = extractKeys($content);
        }

        [$firstPath, $secondPath] = array_keys($keysByFile);
        $first  = $keysByFile[$firstPath];
        $second = $keysByFile[$secondPath];

        foreach ($first as $key => $lineNo) {
            if (!array_key_exists($key, $second)) {
                $errors[] = "parity: key {$key} missing in {$secondPath}, defined at {$firstPath}:{$lineNo}";
            }
        }

        foreach ($second as $key => $lineNo) {
            if (!array_key_exists($key, $first)) {
                $errors[] = "parity: key {$key} missing in {$firstPath}, defined at {$secondPath}:{$lineNo}";
            }
        }
    }

    return $errors;
}

/**
 * Formatting hints per pair (scan mode only, never blocking):
 * blank lines and comment lines per file side.
 *
 * @param callable(string): ?string $reader
 *
 * @return string[]
 */
function formattingHints(callable $reader, array $tracked): array
{
    $hints = [];

    foreach ($tracked as $file) {
        if (!isLanguagePairFile($file)) {
            continue;
        }

        $content = $reader($file);

        if ($content === null) {
            continue;
        }

        $blankLines   = 0;
        $commentLines = 0;

        foreach (explode("\n", $content) as $line) {
            $trimmed = trim($line);

            if ($trimmed === '') {
                $blankLines++;
            } elseif (str_starts_with($trimmed, ';')) {
                $commentLines++;
            }
        }

        $hints[$file] = [$blankLines, $commentLines];
    }

    $byPair = [];

    foreach ($hints as $file => [$blank, $comments]) {
        $byPair[pairId($file)][] = [$file, $blank, $comments];
    }

    $messages = [];

    foreach ($byPair as $pairId => $sides) {
        if (count($sides) !== 2) {
            continue;
        }

        [$firstFile, $firstBlank, $firstComments] = $sides[0];
        [$secondFile, $secondBlank, $secondComments] = $sides[1];

        if ($firstBlank !== $secondBlank || $firstComments !== $secondComments) {
            $messages[] = 'hint: formatting differs in pair ' . $pairId
                . ": {$firstFile} has {$firstBlank} blank lines and {$firstComments} comment lines,"
                . " {$secondFile} has {$secondBlank} blank lines and {$secondComments} comment lines";
        }
    }

    return $messages;
}

/**
 * Hook mode: staged syntax check plus full parity check.
 */
function hookMode(string $repoRoot): int
{
    [$rc, $out] = run(
        'git -C ' . escapeshellarg($repoRoot)
        . ' diff --cached --name-only --diff-filter=ACMR -- "*.ini"'
    );

    if ($rc !== 0) {
        fwrite(STDERR, "check-ini: git diff failed with exit code {$rc}\n");

        return TOOL_ERROR;
    }

    $staged = array_values(array_filter(array_map('trim', explode("\n", $out))));
    $staged = array_values(array_filter(
        $staged,
        static fn (string $file): bool => $file !== '' && isLanguageIni($file)
    ));

    $failed = false;

    foreach ($staged as $file) {
        $content = readStaged($repoRoot, $file);

        if ($content === null) {
            echo "check-ini: FAIL {$file} - staged version not readable\n";
            $failed = true;

            continue;
        }

        $errors = syntaxCheck($content);

        if ($errors === []) {
            echo "check-ini: OK   {$file}\n";

            continue;
        }

        $failed = true;

        foreach ($errors as $error) {
            echo "check-ini: FAIL {$file} - {$error}\n";
        }
    }

    $tracked = array_values(array_filter(trackedIniFiles($repoRoot), 'isLanguageIni'));

    if ($tracked !== []) {
        $reader = static fn (string $file): ?string => readStaged($repoRoot, $file);

        foreach (parityCheck($repoRoot, $tracked, $reader) as $error) {
            echo "check-ini: FAIL {$error}\n";
            $failed = true;
        }

        if (!$failed) {
            echo 'check-ini: en-GB/de-DE parity of all tracked language file pairs OK' . "\n";
        }
    }

    if ($failed) {
        echo "check-ini: commit blocked, fix the findings above and stage again\n";

        return 1;
    }

    if ($staged === []) {
        echo "check-ini: no staged language files, parity checked\n";
    }

    return 0;
}

/**
 * Scan mode: full stock audit over all tracked language ini files.
 */
function scanMode(string $repoRoot): int
{
    $all     = trackedIniFiles($repoRoot);
    $skipped = array_values(array_filter($all, static fn (string $file): bool => !isLanguageIni($file)));
    $tracked = array_values(array_filter($all, 'isLanguageIni'));
    $reader  = static fn (string $file): ?string => readWorktree($repoRoot, $file);

    foreach ($skipped as $file) {
        echo "check-ini: SKIP {$file} - not a Joomla language file (no language path segment)\n";
    }

    if ($tracked === []) {
        echo "check-ini: no tracked language files\n";

        return 0;
    }

    $findings = 0;

    foreach ($tracked as $file) {
        $content = $reader($file);

        if ($content === null) {
            echo "check-ini: FAIL {$file} - not readable\n";
            $findings++;

            continue;
        }

        $errors = syntaxCheck($content);

        if ($errors === []) {
            echo "check-ini: OK   {$file}\n";

            continue;
        }

        $findings++;

        foreach ($errors as $error) {
            echo "check-ini: FAIL {$file} - {$error}\n";
        }
    }

    foreach (parityCheck($repoRoot, $tracked, $reader) as $error) {
        echo "check-ini: FAIL {$error}\n";
        $findings++;
    }

    if ($findings === 0) {
        echo "check-ini: stock scan complete, all files and pairs OK\n";
    }

    foreach (formattingHints($reader, $tracked) as $hint) {
        echo "check-ini: {$hint}\n";
    }

    return $findings > 0 ? 1 : 0;
}

/**
 * Entry point, returns the process exit code.
 */
function main(): int
{
    [$rc, $out] = run('git rev-parse --show-toplevel');

    if ($rc !== 0 || trim($out) === '') {
        fwrite(STDERR, "check-ini: not inside a git repository\n");

        return TOOL_ERROR;
    }

    $repoRoot = trim($out);
    $scan     = isset($GLOBALS['argv'][1]) && $GLOBALS['argv'][1] === '--scan';

    return $scan ? scanMode($repoRoot) : hookMode($repoRoot);
}

exit(main());
