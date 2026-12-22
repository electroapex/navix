<?php

if (!function_exists('navix_icon_root')) {
    /**
     * Return a URL prefix that points at the application root.
     *
     * Uses DOCUMENT_ROOT so the result is correct whether the project is
     * served from the domain root (Linux/XAMPP setups) or from a subfolder
     * such as /RouteWise/ (common on Windows XAMPP).
     *
     * @return string Prefix ending in '/' (or a relative '../' chain).
     */
    function navix_icon_root()
    {
        static $prefix = null;

        if ($prefix !== null) {
            return $prefix;
        }

        $appRoot = dirname(__DIR__, 2);
        $appReal = realpath($appRoot);
        $docReal = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');

        if ($appReal && $docReal) {
            $appPath = rtrim(str_replace('\\', '/', $appReal), '/');
            $docPath = rtrim(str_replace('\\', '/', $docReal), '/');

            if (strpos($appPath . '/', $docPath . '/') === 0) {
                $subfolder = trim(substr($appPath, strlen($docPath)), '/');

                $prefix = $subfolder === ''
                    ? '/'
                    : '/' . $subfolder . '/';

                return $prefix;
            }
        }

        // Fallback when DOCUMENT_ROOT is unavailable (for example CLI):
        // count how many directories deep the current script is.
        $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        $parts = explode('/', trim(str_replace('\\', '/', $script), '/'));
        array_pop($parts);
        $prefix = str_repeat('../', count($parts));

        return $prefix;
    }
}

if (!function_exists('navix_icon')) {
    /**
     * Render a local SVG sprite icon.
     *
     * @param string $name Sprite symbol id.
     * @param string $size One of sm|md|lg.
     * @param string $label Accessible label; empty means decorative.
     * @return string HTML for the icon.
     */
    function navix_icon($name, $size = 'md', $label = '')
    {
        $safeName = preg_replace('/[^a-z0-9-]/', '', (string) $name);
        $safeSize = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
        $href = navix_icon_root() . 'assets/images/icons.svg#' . $safeName;
        $classes = 'icon icon--' . $safeSize;

        if ($label !== '') {
            return '<svg class="' . $classes . '" role="img" aria-label="' .
                htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') .
                '"><use href="' . $href . '"></use></svg>';
        }

        return '<svg class="' . $classes . '" aria-hidden="true" focusable="false">' .
            '<use href="' . $href . '"></use></svg>';
    }
}
