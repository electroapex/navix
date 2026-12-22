<?php

if (!function_exists('asset_url')) {
    /**
     * Resolve an application asset URL from the current script's location.
     *
     * DOCUMENT_ROOT is used so the base is correct both when the project is
     * the domain root and when it is served from a subfolder.
     *
     * @param string $path Asset path relative to assets/.
     * @return string URL for the asset.
     */
    function asset_url($path)
    {
        static $base = null;

        if ($base === null) {
            $appReal = realpath(dirname(__DIR__, 2));
            $docReal = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');

            if ($appReal && $docReal) {
                $appPath = rtrim(str_replace('\\', '/', $appReal), '/');
                $docPath = rtrim(str_replace('\\', '/', $docReal), '/');

                if (strpos($appPath . '/', $docPath . '/') === 0) {
                    $subfolder = trim(substr($appPath, strlen($docPath)), '/');
                    $base = ($subfolder === '' ? '/' : '/' . $subfolder . '/')
                        . 'assets/';

                    return $base . ltrim((string) $path, '/');
                }
            }

            $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
            $parts = explode('/', trim(str_replace('\\', '/', $script), '/'));
            array_pop($parts);
            $base = str_repeat('../', count($parts)) . 'assets/';
        }

        return $base . ltrim((string) $path, '/');
    }
}
