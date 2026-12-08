<?php
namespace App\Core;

/**
 * View – renders PHP template files within a layout.
 *
 * WHY a View class: Wrapping renders in a method lets us enforce the
 * layout pattern (capture inner content → inject into layout), handle
 * "view not found" errors in one place, and pass variables to templates
 * without polluting the method's own local scope.
 *
 * Template names use dot notation:
 *   'home.index'       → app/Views/home/index.php
 *   'auth.login'       → app/Views/auth/login.php
 *   'errors.404'       → app/Views/errors/404.php
 */
class View
{
    private static string $basePath = '';

    public static function setBasePath(string $path): void
    {
        self::$basePath = rtrim($path, '/\\');
    }

    /**
     * Render a view template, optionally wrapped in the main layout.
     *
     * @param string $template  Dot-separated template name (e.g. 'home.index')
     * @param array  $data      Variables passed into the template scope
     * @param bool   $layout    Whether to wrap in app/Views/layouts/main.php
     */
    public static function render(
        string $template,
        array  $data   = [],
        bool   $layout = true
    ): void {
        $file = self::resolve($template);

        $renderFile = static function (string $__file, array $__data): string {
            // extract() brings $__data keys into local scope.
            // EXTR_SKIP means we never overwrite $__file or $__data themselves.
            extract($__data, EXTR_SKIP);
            ob_start();
            include $__file;
            return (string)ob_get_clean();
        };

        $content = $renderFile($file, $data);

        if ($layout) {
            $layoutFile = self::$basePath . '/layouts/main.php';
            if (!file_exists($layoutFile)) {
                throw new \RuntimeException("Layout not found: $layoutFile");
            }
            echo $renderFile($layoutFile, array_merge($data, ['content' => $content]));
        } else {
            echo $content;
        }
    }

    /** Resolve a dot-notation template name to an absolute file path. */
    private static function resolve(string $template): string
    {
        $relative = str_replace('.', DIRECTORY_SEPARATOR, $template) . '.php';
        $file     = self::$basePath . DIRECTORY_SEPARATOR . $relative;

        if (!file_exists($file)) {
            throw new \RuntimeException("View not found: $file");
        }
        return $file;
    }
}
