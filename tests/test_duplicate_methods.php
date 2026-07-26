<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
$groups = [];

foreach ($iterator as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }

    $path = $file->getPathname();
    if (str_contains($path, DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR)) {
        continue;
    }

    // Vendored shared helpers are validated in Symcon_ModuleHelper itself.
    if (str_contains($path, DIRECTORY_SEPARATOR . 'libs' . DIRECTORY_SEPARATOR . 'helper' . DIRECTORY_SEPARATOR)) {
        continue;
    }

    $code = file_get_contents($path);
    if (!is_string($code)) {
        throw new RuntimeException('Could not read PHP source: ' . $path);
    }

    $tokens = token_get_all($code);
    $tokenCount = count($tokens);

    for ($index = 0; $index < $tokenCount; $index++) {
        $token = $tokens[$index];
        if (!is_array($token) || $token[0] !== T_FUNCTION) {
            continue;
        }

        $cursor = $index + 1;
        while ($cursor < $tokenCount) {
            $candidate = $tokens[$cursor];
            if (is_array($candidate) && in_array(
                $candidate[0],
                [T_WHITESPACE, T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG, T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG],
                true
            )) {
                $cursor++;
                continue;
            }
            if ($candidate === '&') {
                $cursor++;
                continue;
            }
            break;
        }

        if ($cursor >= $tokenCount || !is_array($tokens[$cursor]) || $tokens[$cursor][0] !== T_STRING) {
            continue; // Anonymous function or closure.
        }

        $methodName = $tokens[$cursor][1];
        while ($cursor < $tokenCount && $tokens[$cursor] !== '{') {
            $cursor++;
        }
        if ($cursor >= $tokenCount) {
            continue;
        }

        $depth = 1;
        $bodyTokens = [];
        $cursor++;

        while ($cursor < $tokenCount && $depth > 0) {
            $bodyToken = $tokens[$cursor];
            if ($bodyToken === '{') {
                $depth++;
            } elseif ($bodyToken === '}') {
                $depth--;
                if ($depth === 0) {
                    break;
                }
            }

            if ($depth > 0) {
                if (is_array($bodyToken)) {
                    if (!in_array($bodyToken[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                        $bodyTokens[] = $bodyToken[0] . ':' . $bodyToken[1];
                    }
                } else {
                    $bodyTokens[] = $bodyToken;
                }
            }
            $cursor++;
        }

        // Ignore very small methods where an identical body can be accidental and
        // centralization would add more indirection than value.
        if (count($bodyTokens) < 6) {
            continue;
        }

        $signature = hash('sha256', implode('|', $bodyTokens));
        $groups[$signature][] = [
            'path'   => substr($path, strlen($root) + 1),
            'method' => $methodName,
            'tokens' => count($bodyTokens)
        ];
    }
}

$duplicates = array_filter($groups, static fn (array $methods): bool => count($methods) > 1);
if ($duplicates !== []) {
    foreach ($duplicates as $methods) {
        fwrite(STDERR, "Exact duplicate production method bodies found:\n");
        foreach ($methods as $method) {
            fwrite(
                STDERR,
                sprintf("  %s::%s (%d tokens)\n", $method['path'], $method['method'], $method['tokens'])
            );
        }
    }
    exit(1);
}

printf("No exact duplicate production method bodies found across %d normalized bodies.\n", count($groups));
