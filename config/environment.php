<?php

if (!function_exists('wms_env')) {
    function wms_env(string $key, ?string $default = null): ?string
    {
        static $loaded = false;

        if (!$loaded) {
            $loaded = true;
            $file = dirname(__DIR__) . '/.env';
            if (is_file($file) && is_readable($file)) {
                foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#') {
                        continue;
                    }
                    if (str_starts_with($line, 'export ')) {
                        $line = ltrim(substr($line, 7));
                    }
                    $separator = strpos($line, '=');
                    if ($separator === false) {
                        continue;
                    }
                    $name = trim(substr($line, 0, $separator));
                    $value = trim(substr($line, $separator + 1));
                    if ($name === '' || getenv($name) !== false) {
                        continue;
                    }
                    if (
                        strlen($value) >= 2
                        && (($value[0] === '"' && substr($value, -1) === '"')
                            || ($value[0] === "'" && substr($value, -1) === "'"))
                    ) {
                        $quoted = $value[0] === '"';
                        $value = substr($value, 1, -1);
                        if ($quoted) {
                            $value = stripcslashes($value);
                        }
                    } else {
                        $value = trim((string) preg_replace('/\s+#.*$/', '', $value));
                    }
                    putenv($name . '=' . $value);
                    $_ENV[$name] = $value;
                }
            }
        }

        $value = getenv($key);
        return $value === false || $value === '' ? $default : $value;
    }
}
