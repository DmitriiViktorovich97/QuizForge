<?php

declare(strict_types=1);

/*
 * Applies the project's PHP 8.6 compatibility fixes to Laravel 12.
 *
 * This script is intentionally idempotent and runs from Composer's
 * pre-autoload-dump event, after dependencies have been installed.
 */

$frameworkPath = dirname(__DIR__).'/vendor/laravel/framework/src/Illuminate';

function patchFile(string $path, callable $patch): void
{
    if (! is_file($path)) {
        throw new RuntimeException("Required Laravel file not found: {$path}");
    }

    $original = file_get_contents($path);

    if ($original === false) {
        throw new RuntimeException("Unable to read Laravel file: {$path}");
    }

    $patched = $patch($original);

    if ($patched !== $original && file_put_contents($path, $patched) === false) {
        throw new RuntimeException("Unable to write Laravel file: {$path}");
    }
}

$sessionMethods = <<<'PHP'
    /**
     * Generate a new session ID.
     */
    public function create_sid(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Validate the given session ID.
     */
    public function validateId(string $id): bool
    {
        return preg_match('/^[a-zA-Z0-9,-]+$/D', $id) === 1
            && $this->files->isFile($this->path.'/'.$id);
    }

PHP;

patchFile($frameworkPath.'/Session/FileSessionHandler.php', function (string $contents) use ($sessionMethods): string {
    if (str_contains($contents, 'function create_sid(') && str_contains($contents, 'function validateId(')) {
        return $contents;
    }

    if (! str_contains($contents, '    public function open(')) {
        throw new RuntimeException('Unexpected FileSessionHandler.php structure; refusing to patch.');
    }

    $methods = $sessionMethods;
    $contents = str_replace('    public function open(', $methods.'    public function open(', $contents, $count);

    if ($count !== 1) {
        throw new RuntimeException('Expected exactly one insertion point in FileSessionHandler.php.');
    }

    return $contents;
});

patchFile($frameworkPath.'/Session/CookieSessionHandler.php', function (string $contents): string {
    if (str_contains($contents, 'function create_sid(') && str_contains($contents, 'function validateId(')) {
        return $contents;
    }

    if (! str_contains($contents, '    public function open(')) {
        throw new RuntimeException('Unexpected CookieSessionHandler.php structure; refusing to patch.');
    }

    $methods = <<<'PHP'
    /**
     * Generate a new session ID.
     */
    public function create_sid(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Validate the given session ID.
     */
    public function validateId(string $id): bool
    {
        return preg_match('/^[a-zA-Z0-9,-]+$/D', $id) === 1;
    }

PHP;

    $contents = str_replace('    public function open(', $methods.'    public function open(', $contents, $count);

    if ($count !== 1) {
        throw new RuntimeException('Expected exactly one insertion point in CookieSessionHandler.php.');
    }

    return $contents;
});


$additionalSessionHandlers = [
    'ArraySessionHandler.php' => <<<'PHP'
    /**
     * Generate a new session ID.
     */
    public function create_sid(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Validate the given session ID.
     */
    public function validateId(string $id): bool
    {
        if (! isset($this->storage[$id])) {
            return false;
        }

        return isset($this->storage[$id]['time'])
            && $this->storage[$id]['time'] >= $this->calculateExpiration($this->minutes * 60);
    }

PHP,
    'NullSessionHandler.php' => <<<'PHP'
    /**
     * Generate a new session ID.
     */
    public function create_sid(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Validate the given session ID.
     */
    public function validateId(string $id): bool
    {
        return preg_match('/^[a-zA-Z0-9,-]+$/D', $id) === 1;
    }

PHP,
    'CacheBasedSessionHandler.php' => <<<'PHP'
    /**
     * Generate a new session ID.
     */
    public function create_sid(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Validate the given session ID.
     */
    public function validateId(string $id): bool
    {
        return $this->cache->has($id);
    }

PHP,
    'DatabaseSessionHandler.php' => <<<'PHP'
    /**
     * Generate a new session ID.
     */
    public function create_sid(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Validate the given session ID.
     */
    public function validateId(string $id): bool
    {
        return $this->getQuery()
            ->where('id', $id)
            ->where('last_activity', '>=', $this->currentTime() - ($this->minutes * 60))
            ->exists();
    }

PHP,
];

foreach ($additionalSessionHandlers as $file => $methods) {
    patchFile($frameworkPath.'/Session/'.$file, function (string $contents) use ($methods, $file): string {
        if (str_contains($contents, 'function create_sid(') && str_contains($contents, 'function validateId(')) {
            return $contents;
        }

        if (! str_contains($contents, '    public function open(')) {
            throw new RuntimeException("Unexpected {$file} structure; refusing to patch.");
        }

        $contents = str_replace('    public function open(', $methods.'    public function open(', $contents, $count);

        if ($count !== 1) {
            throw new RuntimeException("Expected exactly one insertion point in {$file}.");
        }

        return $contents;
    });
}

patchFile($frameworkPath.'/Container/Container.php', function (string $contents): string {
    if (str_contains($contents, 'spl_object_hash(')) {
        return str_replace('spl_object_hash(', 'spl_object_id(', $contents);
    }

    if (str_contains($contents, 'spl_object_id(')) {
        return $contents;
    }

    throw new RuntimeException('Expected spl_object_hash() or spl_object_id() in Container.php; refusing to patch.');
});

echo "PHP 8.6 compatibility patches applied.\n";
