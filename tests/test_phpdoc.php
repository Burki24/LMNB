<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

$files = [];
foreach ($iterator as $file) {
    if (!$file instanceof SplFileInfo || !$file->isFile() || strtolower($file->getExtension()) !== 'php') {
        continue;
    }

    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    if (
        str_starts_with($relative, '.git/')
        || str_starts_with($relative, '.style/')
        || str_starts_with($relative, 'libs/helper/')
    ) {
        continue;
    }
    $files[$relative] = $file->getPathname();
}
ksort($files, SORT_STRING);

$errors = [];
$methodCount = 0;

foreach ($files as $relative => $path) {
    $source = file_get_contents($path);
    if ($source === false) {
        $errors[] = $relative . ': Datei konnte nicht gelesen werden.';
        continue;
    }

    $tokens = token_get_all($source);
    $lastDoc = null;
    $tokenCount = count($tokens);

    for ($index = 0; $index < $tokenCount; ++$index) {
        $token = $tokens[$index];
        if (is_array($token) && $token[0] === T_DOC_COMMENT) {
            $lastDoc = $token[1];
            continue;
        }

        if (!is_array($token) || $token[0] !== T_FUNCTION) {
            if (is_array($token) && !in_array($token[0], [T_WHITESPACE, T_PUBLIC, T_PROTECTED, T_PRIVATE, T_STATIC, T_FINAL, T_ABSTRACT, T_ATTRIBUTE], true)) {
                if ($token[0] !== T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG && $token[0] !== T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG) {
                    // Preserve the closest docblock across method modifiers, but not across other declarations/statements.
                    if (!in_array($token[0], [T_COMMENT], true)) {
                        $lastDoc = null;
                    }
                }
            } elseif (is_string($token) && trim($token) !== '' && !in_array($token, ['&'], true)) {
                $lastDoc = null;
            }
            continue;
        }

        $name = null;
        $params = [];
        $cursor = $index + 1;
        while ($cursor < $tokenCount) {
            $next = $tokens[$cursor];
            if (is_array($next) && $next[0] === T_STRING) {
                $name = $next[1];
                break;
            }
            if ($next === '(') {
                break; // anonymous function/closure
            }
            ++$cursor;
        }

        if ($name === null) {
            $lastDoc = null;
            continue;
        }

        ++$methodCount;
        $line = is_array($token) ? $token[2] : 0;
        if ($lastDoc === null) {
            $errors[] = sprintf('%s:%d %s(): PHPDoc fehlt.', $relative, $line, $name);
            continue;
        }

        $cleanLines = preg_split('/\R/', $lastDoc) ?: [];
        $prose = [];
        foreach ($cleanLines as $docLine) {
            $docLine = trim($docLine);
            $docLine = preg_replace('/^\/\*\*|\*\/$/', '', $docLine) ?? $docLine;
            $docLine = preg_replace('/^\*\s?/', '', $docLine) ?? $docLine;
            $docLine = trim($docLine);
            if ($docLine === '' || str_starts_with($docLine, '@')) {
                continue;
            }
            $prose[] = $docLine;
        }

        if (($prose[0] ?? '') !== $name) {
            $errors[] = sprintf('%s:%d %s(): erste PHPDoc-Zeile muss exakt den Methodennamen enthalten.', $relative, $line, $name);
        }
        if (count($prose) < 3) {
            $errors[] = sprintf('%s:%d %s(): PHPDoc benötigt Kurzbeschreibung und Erläuterung.', $relative, $line, $name);
        }
        if (preg_match('/@param[^\r\n]*\bWert für\b/u', $lastDoc) === 1) {
            $errors[] = sprintf('%s:%d %s(): PHPDoc enthält eine generische @param-Platzhalterbeschreibung.', $relative, $line, $name);
        }
        if (str_contains($lastDoc, 'Kapselt diesen Verarbeitungsschritt und liefert beziehungsweise aktualisiert die dafür vorgesehenen Daten.')) {
            $errors[] = sprintf('%s:%d %s(): PHPDoc enthält eine generische Platzhaltererläuterung.', $relative, $line, $name);
        }
        if (preg_match('/\*\s+(?:Pflegt|Formatiert)\s+(?:variables|number|date)\./u', $lastDoc) === 1) {
            $errors[] = sprintf('%s:%d %s(): PHPDoc enthält eine automatisch erzeugte Platzhalter-Kurzbeschreibung.', $relative, $line, $name);
        }
        if (!preg_match('/@return\s+[^\s]+(?:\s|$)/', $lastDoc)) {
            $errors[] = sprintf('%s:%d %s(): @return fehlt.', $relative, $line, $name);
        }

        // Collect parameter names from the signature.
        while ($cursor < $tokenCount && $tokens[$cursor] !== '(') {
            ++$cursor;
        }
        if ($cursor < $tokenCount && $tokens[$cursor] === '(') {
            $depth = 1;
            ++$cursor;
            while ($cursor < $tokenCount && $depth > 0) {
                $part = $tokens[$cursor];
                if ($part === '(') {
                    ++$depth;
                } elseif ($part === ')') {
                    --$depth;
                } elseif ($depth === 1 && is_array($part) && $part[0] === T_VARIABLE) {
                    $params[] = substr($part[1], 1);
                }
                ++$cursor;
            }
        }

        foreach (array_unique($params) as $parameter) {
            if (!preg_match('/@param\s+[^\r\n]*\$' . preg_quote($parameter, '/') . '(?:\s|$)/', $lastDoc)) {
                $errors[] = sprintf('%s:%d %s(): @param $%s fehlt.', $relative, $line, $name, $parameter);
            }
        }

        // Explicitly thrown exceptions must be visible in the method documentation.
        $bodyCursor = $cursor;
        while ($bodyCursor < $tokenCount && $tokens[$bodyCursor] !== '{' && $tokens[$bodyCursor] !== ';') {
            ++$bodyCursor;
        }
        if ($bodyCursor < $tokenCount && $tokens[$bodyCursor] === '{') {
            $bodyDepth = 1;
            $hasExplicitThrow = false;
            ++$bodyCursor;
            while ($bodyCursor < $tokenCount && $bodyDepth > 0) {
                $part = $tokens[$bodyCursor];
                if ($part === '{') {
                    ++$bodyDepth;
                } elseif ($part === '}') {
                    --$bodyDepth;
                } elseif (is_array($part) && $part[0] === T_THROW) {
                    $hasExplicitThrow = true;
                }
                ++$bodyCursor;
            }
            if ($hasExplicitThrow && !str_contains($lastDoc, '@throws')) {
                $errors[] = sprintf('%s:%d %s(): @throws fehlt trotz expliziter Exception.', $relative, $line, $name);
            }
        }

        $lastDoc = null;
    }
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

printf("PHPDoc coverage regression test passed for %d named functions.\n", $methodCount);
