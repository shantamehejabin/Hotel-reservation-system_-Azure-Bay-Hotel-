<?php
namespace App\Core;

/**
 * Router – maps URL paths to Controller@method handlers.
 *
 * WHY a router: The original code used a flat array keyed by exact path
 * strings, so dynamic paths like /reservations/42 were impossible – you
 * had to use query strings (?id=42) instead.  This router converts
 * {param} placeholders into regex capture groups, extracts the matched
 * values, and passes them as a $params array to the controller method.
 *
 * Route registration (in app/routes.php):
 *   Router::get('/', 'HomeController@index');
 *   Router::get('/reservations/{id}', 'BookingController@show');
 *   Router::post('/book', 'BookingController@store');
 *
 * Controller signature:
 *   public function show(array $params): void
 *   {
 *       $id = (int)$params['id'];
 *   }
 */
class Router
{
    /** @var array<array{method: string, pattern: string, handler: string}> */
    private static array $routes = [];

    public static function get(string $path, string $handler): void
    {
        self::add('GET', $path, $handler);
    }

    public static function post(string $path, string $handler): void
    {
        self::add('POST', $path, $handler);
    }

    private static function add(string $method, string $path, string $handler): void
    {
        // Convert {param} placeholders → named regex capture groups
        $pattern = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $path);
        self::$routes[] = [
            'method'  => $method,
            'pattern' => '#^' . $pattern . '$#',
            'handler' => $handler,
        ];
    }

    /**
     * Find the matching route and invoke the controller method.
     * Returns false if no route matches (caller should send 404).
     */
    public static function dispatch(string $uri, string $method): bool
    {
        // Normalise path: strip query string, collapse trailing slash
        $path = rtrim(parse_url($uri, PHP_URL_PATH) ?? '/', '/') ?: '/';

        foreach (self::$routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['pattern'], $path, $matches)) {
                // Keep only named captures (remove integer-keyed duplicates)
                $params = array_filter($matches, fn($k) => !is_int($k), ARRAY_FILTER_USE_KEY);
                self::invoke($route['handler'], $params);
                return true;
            }
        }
        return false;
    }

    private static function invoke(string $handler, array $params): void
    {
        [$class, $method] = explode('@', $handler, 2);
        $fqcn = "App\\Controllers\\$class";

        if (!class_exists($fqcn)) {
            throw new \RuntimeException("Controller class not found: $fqcn");
        }
        $controller = new $fqcn();
        if (!method_exists($controller, $method)) {
            throw new \RuntimeException("Controller method not found: $fqcn::$method");
        }
        $controller->$method($params);
    }
}
