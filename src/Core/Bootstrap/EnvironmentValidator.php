<?php
namespace HexaGen\Core\Bootstrap;

/**
 * Validates required environment variables when the framework boots.
 * Fails fast with a clear message before the error shows up at runtime.
 *
 * Usage in index.php before boot():
 *   EnvironmentValidator::require(['APP_KEY', 'DB_DSN', 'JWT_SECRET']);
 *
 * Or automatically through the Kernel, which reads config/env.php.
 */
class EnvironmentValidator
{
    /**
     * @param  string[] $required  Environment variables that must be set and not empty.
     * @throws \RuntimeException   With the list of missing variables.
     */
    public static function require(array $required): void
    {
        $missing = [];

        foreach ($required as $var) {
            $value = getenv($var);
            if ($value === false || $value === '') {
                $missing[] = $var;
            }
        }

        if (!empty($missing)) {
            throw new \RuntimeException(
                "Required environment variables are not set: " . implode(', ', $missing) . "\n" .
                "Copy .env.example to .env and fill in the values."
            );
        }
    }

    /**
     * Validates from a config/env.php file that returns ['required' => [...], 'optional' => [...]].
     */
    public static function fromConfig(): void
    {
        $configPath = \HexaGen\Core\Application::basePath() . '/config/env.php';
        if (!file_exists($configPath)) {
            return;
        }

        $config   = require $configPath;
        $required = $config['required'] ?? [];

        if (!empty($required)) {
            self::require($required);
        }
    }
}
