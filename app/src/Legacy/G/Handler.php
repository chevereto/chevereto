<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Legacy\G;

use Chevere\Authorization\Interfaces\RolesMaskInterface;
use Chevere\Authorization\Roles;
use Chevere\Authorization\RolesMask;
use Chevereto\Config\Config;
use Chevereto\Http\ErrorSurface;
use Closure;
use Exception;
use LogicException;
use Throwable;
use function Chevereto\Legacy\get_captcha_component;
use function Chevereto\Legacy\getRequestCsrfToken;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\headersNoCache;
use function Chevereto\Vars\get;
use function Chevereto\Vars\post;
use function Chevereto\Vars\request;
use function Chevereto\Vars\server;
use function Chevereto\Vars\session;
use function Chevereto\Vars\sessionVar;

/** @deprecate V4 */
class Handler
{
    private array $hook_template = [];

    private static string|array $route;

    private static array $route_request = [];

    private static string $route_name = '';

    private static string $base_request = '';

    private static array $vars = [];

    private static array $conds = [];

    private static array $routes = [];

    private static string $template_used = '';

    private static bool $prevented_route = false;

    private static $mapped_args = [];

    private array $request_array;

    private string $relative_root;

    private string $base_url;

    private string $path_theme;

    private string $request_uri;

    private string $script_name;

    private string $valid_request;

    private string $canonical_request;

    private string $handled_request;

    private string $template;

    private array $request;

    private string $content;

    public function __construct(
        bool $loadTemplate,
        public readonly RolesMaskInterface $rolesMask = new RolesMask(new Roles()),
        ?Closure $before = null,
        ?Closure $after = null,
    ) {
        $this->relative_root = Config::host()->hostnamePath();
        $this->base_url = URL_APP_PUBLIC;
        $this->path_theme = PATH_PUBLIC_LEGACY_THEME;
        $this->request_uri = server()['REQUEST_URI'] ?? '/';
        $this->script_name = server()['SCRIPT_NAME'] ?? '';
        $query_string = server()['QUERY_STRING'] ?? '';
        if ($query_string !== '') {
            $query_string = '?' . $query_string;
        }
        if (! empty(server()['QUERY_STRING'])) {
            $this->request_uri = str_replace($query_string, '/', $this->request_uri);
            $this->request_uri = sanitize_path_slashes($this->request_uri);
        }
        $sanitized_uri = sanitize_path_slashes($this->request_uri);
        if ($this->request_uri !== $sanitized_uri) {
            redirect($sanitized_uri . $query_string, 301);
        }
        $this->request_uri = $sanitized_uri;
        $this->valid_request = '/' . ltrim(rtrim(sanitize_path_slashes($this->request_uri), '/'), '/');
        $pathRequest = rtrim(PATH_PUBLIC, $this->relative_root) . $this->valid_request;
        if ($this->request_uri !== $this->relative_root) {
            try {
                $requestFileExists = file_exists($pathRequest);
            } catch (Throwable $e) {
                $requestFileExists = true;
            }
            if ($requestFileExists) {
                throw new LogicException('Invalid PHP front controller setup. Review your web server configuration.');
            }
        }
        if (! empty(server()['QUERY_STRING'])) {
            $this->request_uri = server()['REQUEST_URI'] ?? '/';
            $this->valid_request .= $query_string;
        }
        $this->canonical_request = $this->valid_request;
        $this->handled_request = strtok($this->relative_root === '/'
            ? $this->valid_request
            : preg_replace('#' . $this->relative_root . '#', '/', $this->request_uri, 1), '?');
        $this->request_array = explode('/', rtrim(str_replace('//', '/', ltrim($this->handled_request, '/')), '/'));
        if ($this->request_array[0] == '') {
            $this->request_array[0] = '/';
        }
        $this->request_array = array_values(
            array_filter($this->request_array, 'strlen') // @phpstan-ignore-line
        );
        self::$base_request = $this->request_array[0];
        if (self::$base_request === 'index') {
            redirect('', 301);
        }
        if (! in_array(self::$base_request, ['', '/'], true) && ! empty(server()['QUERY_STRING'])) {
            $fixed_qs_request = rtrim($this->relative_root, '/') . $this->handled_request;
            parse_str(server()['QUERY_STRING'], $parse);
            if ($parse !== []) {
                $fixed_qs_request = rtrim($fixed_qs_request, '/');
                $index = -1;
                foreach ($parse as $k => $v) {
                    $index++;
                    $fixed_qs_request .= $index === 0 ? '?' : '&';
                    $fixed_qs_request .= rawurlencode($k);
                    if (is_string($v) && $v !== '') {
                        $fixed_qs_request .= '=' . rawurlencode($v);
                    }
                }
            }
            $this->canonical_request = $fixed_qs_request;
        }
        if (self::$base_request === 'index.php') {
            $this->canonical_request = rtrim($this->canonical_request, '/');
            $redirectTo = sanitize_path_slashes(str_replace('index.php', '', $this->canonical_request));
            redirect($redirectTo, 301);
        }
        if ($this->relative_root !== $this->request_uri
            && $this->canonical_request !== $this->request_uri
        ) {
            $this->baseRedirection($this->canonical_request);
        }
        if (in_array(self::$base_request, ['', 'index.php', '/'], true)) {
            self::$base_request = 'index';
        }
        $this->template = self::$base_request;
        $this->request = $this->request_array;
        self::$route_request = $this->request_array;
        self::$route = $this->template !== '404'
            ? ($this->request_array[0] === '/'
                ? 'index'
                : $this->request_array)
            : '404';
        unset($this->request[0]);
        $this->request = array_values($this->request);
        if (is_callable($before)) {
            $before($this);
        }
        if (($this->request[0] ?? '') === 'contact' && ! self::cond('captcha_needed')) {
            self::setCond(
                'captcha_needed',
                getSetting('captcha') && getSetting('force_captcha_contact_page')
            );
        }
        if ($this->isIndex()) {
            $this->processRequest();
        }
        if (self::cond('captcha_needed')) {
            self::setVar(...get_captcha_component());
        }
        if (is_callable($after)) {
            $after($this);
        }
        if ($loadTemplate) {
            $this->loadTemplate();
        }
    }

    public function handledRequest(): string
    {
        return $this->handled_request;
    }

    public function template(): string
    {
        return $this->template;
    }

    public function setTemplate(string $template): void
    {
        $this->template = $template;
    }

    public function setContent(string $content): void
    {
        $this->content = $content;
    }

    public function setPathTheme(string $path): void
    {
        $this->path_theme = $path;
    }

    public static function baseRequest(): string
    {
        return self::$base_request;
    }

    public static function isPreventedRoute(): bool
    {
        return self::$prevented_route;
    }

    public static function mappedArgs(): array
    {
        return self::$mapped_args;
    }

    public function requestArray(): array
    {
        return $this->request_array;
    }

    public function request(): array
    {
        return $this->request;
    }

    public function issueError(int $status): void
    {
        set_status_header($status);
        headersNoCache();
        $name = strval($status);
        if ($this->cond('mapped_route')) {
            self::$base_request = self::$route_request[0];
            self::$route_name = $name;
        }
        $this->template = $name;
    }

    public function preventRoute(?string $tpl = null): void
    {
        if ($tpl !== null) {
            $this->template = $tpl;
        }
        self::$prevented_route = true;
    }

    public function getRouteFn(string $routeName): ?callable
    {
        if (array_key_exists($routeName, self::$routes)) {
            return self::$routes[$routeName];
        }
        $routeFile = '';
        if (self::isValidPathSegment($routeName)) {
            $filename = $routeName . '.php';
            $routeOverrideFile = PATH_APP_LEGACY_ROUTES_OVERRIDES . $filename;
            $routeFile = file_exists($routeOverrideFile)
                ? $routeOverrideFile
                : PATH_APP_LEGACY_ROUTES . $filename;
        }
        if ($routeFile === '' || ! file_exists($routeFile)) {
            $routeName = (string) getSetting('root_route');
            if (! self::isValidPathSegment($routeName)) {
                return null;
            }
            $routeFile = PATH_APP_LEGACY_ROUTES . $routeName . '.php';
            $this->template = $routeName;
        }
        if (file_exists($routeFile)) {
            $route = require $routeFile;
            if (! is_callable($route)) {
                throw new LogicException(
                    sprintf(
                        'Route `%s` is not callable',
                        $routeName,
                    )
                );
            }
            self::$routes[$routeName] = $route;
            self::$route_name = $routeName;

            return $route;
        }

        throw new LogicException(
            sprintf(
                'Missing route file `%s`',
                $routeFile,
            )
        );
    }

    public function mapRoute(string $route_name, ?array $args = null): ?callable
    {
        $this->template = $route_name;
        self::$base_request = $route_name;
        self::setCond('mapped_route', true);
        if ($args !== null) {
            self::$mapped_args = $args;
        }

        return $this->getRouteFn($route_name);
    }

    public function isRequestLevel(int $level): bool
    {
        return isset($this->request_array[$level - 1]);
    }

    public function baseRedirection(string $request, int $status = 301): void
    {
        $request = trim(sanitize_path_slashes($request), '/');
        $url = preg_replace('{' . $this->relative_root . '}', '/', $this->base_url, 1) . $request;
        redirect($url, $status);
    }

    /**
     * @deprecated
     */
    public function hookTemplate(array $args = []): void
    {
        if (in_array($args['where'], ['before', 'after'], true) && $args['code']) {
            $this->hook_template[$args['where']] = $args['code'];
        }
    }

    public static function getAuthToken(): string
    {
        $token = isset(session()['G_csrf_token'])
            ? session()['G_csrf_token']
            : random_string(40);
        sessionVar()->put('G_csrf_token', $token);

        return $token;
    }

    /**
     * Checks if the given csrf token matches the session value
     *
     * @param ?string $userToken Leave empty to retrieve automatically from request
     */
    public static function checkCSRFToken(?string $userToken = null): bool
    {
        $userToken ??= getRequestCsrfToken();
        if (strlen($userToken) < 40) {
            return false;
        }

        return hash_equals((string) session()['G_csrf_token'], $userToken);
    }

    public static function setVar(string $var, mixed $value): void
    {
        self::$vars[$var] = $value;
    }

    public static function setVars(array $array = []): void
    {
        foreach ((array) $array as $var => $value) {
            self::$vars[$var] = $value;
        }
    }

    public static function setCond(string $cond, bool $bool): void
    {
        self::$conds[$cond] = $bool;
    }

    public static function setConds(array $array = []): void
    {
        foreach ((array) $array as $conds => $bool) {
            self::$conds[$conds] = (bool) $bool;
        }
    }

    public static function hasVar(string $var): bool
    {
        return array_key_exists($var, self::vars());
    }

    public static function var($var): mixed
    {
        return self::vars()[$var] ?? null;
    }

    public static function vars(): array
    {
        return self::$vars;
    }

    public static function hasCond(string $cond): bool
    {
        return array_key_exists($cond, self::conds());
    }

    public static function cond(string $cond): bool
    {
        return self::conds()[$cond] ?? false;
    }

    public static function conds(): array
    {
        return self::$conds;
    }

    public static function updateVar(string $var, mixed $value)
    {
        if (is_array(self::$vars[$var]) && is_array($value)) {
            $value += self::$vars[$var]; // replacement + replaced
            ksort($value);
        }
        self::$vars[$var] = $value;
    }

    public static function unsetVar(string $var): void
    {
        unset(self::$vars[$var]);
    }

    public static function getTemplateUsed(): string
    {
        return self::$template_used;
    }

    public static function getRoutePath(bool $full = true): string
    {
        if (is_array(self::$route)) {
            return $full ? implode('/', self::$route) : self::$route[0];
        }

        return self::$route;
    }

    public static function getRouteName(): string
    {
        return self::$route_name;
    }

    public static function isValidPathSegment(string $routeName): bool
    {
        return preg_match('/^[a-zA-Z0-9_-]+(?:\.[a-zA-Z0-9_-]+)*$/D', $routeName) === 1;
    }

    private function processRequest(): void
    {
        $route = $this->getRouteFn(self::$base_request);
        if ($route) {
            $magic = [
                'post' => post() ?: null,
                'get' => get() ?: null,
                'request' => request() ?: null,
                'safe_post' => post() ? safe_html(post()) : null,
                'safe_get' => get() ? safe_html(get()) : null,
                'safe_request' => request() ? safe_html(request()) : null,
                'csrf_token' => self::getAuthToken(),
            ];

            self::$vars = self::$vars !== []
                    ? array_merge(self::$vars, $magic)
                    : $magic;
            if (! self::$prevented_route) {
                try {
                    $route($this);
                } catch (Throwable $throwable) {
                    $surface = new ErrorSurface($throwable);
                    if (! $surface->canSurface
                        || ! $this->hasViewTemplate(strval($surface->code))
                    ) {
                        throw $throwable;
                    }
                    $this->issueError($surface->code);
                }
            }
        } else {
            $this->issueError(404);
            $this->request = $this->request_array;
        }
        if ($this->template === '404') {
            self::$route = '404';
        }
        self::setCond('404', $this->template === '404');
        if (isset(self::$vars['pre_doctitle'])) {
            $stock_doctitle = self::$vars['doctitle'];
            self::$vars['doctitle'] = self::$vars['pre_doctitle'];
            if ($stock_doctitle) {
                self::$vars['doctitle'] .= ' - ' . $stock_doctitle;
            }
        }
        self::$template_used = $this->template;
    }

    private function hasViewTemplate(string $name): bool
    {
        $basename = $name . '.php';
        foreach ([
            $this->path_theme . 'overrides/views/' . $basename,
            $this->path_theme . 'overrides/' . $basename,
            $this->path_theme . 'views/' . $basename,
            $this->path_theme . $basename,
        ] as $file) {
            if (file_exists($file)) {
                return true;
            }
        }

        return false;
    }

    private function isIndex(): bool
    {
        return (bool) preg_match('{index\.php$}', ltrim($this->script_name, '/'));
    }

    private function loadTemplate(): void
    {
        if (isset($this->content)) {
            require_theme_header();
            echo $this->content;
            require_theme_footer();

            return;
        }
        $functions_basename = 'functions.php';
        $template_functions = [
            $this->path_theme . 'overrides/' . $functions_basename,
            $this->path_theme . $functions_basename,
        ];
        foreach ($template_functions as $file) {
            if (file_exists($file)) {
                require $file;

                break;
            }
        }
        $view_basename = $this->template;
        $view_extension = get_file_extension($this->template);
        if ($view_extension === '' || $view_extension === '0') {
            $view_extension = 'php';
            if (str_ends_with($this->path_theme, '/pages/')) {
                $view_extension = Config::enabled()->phpPages()
                    ? 'php'
                    : 'html';
            }
            $view_basename .= '.' . $view_extension;
        }
        $template_file = [
            $this->path_theme . 'overrides/views/' . $view_basename,
            $this->path_theme . 'overrides/' . $view_basename,
            $this->path_theme . 'views/' . $view_basename,
            $this->path_theme . $view_basename,
        ];
        foreach ($template_file as $file) {
            if (file_exists($file)) {
                if ($view_extension === 'html') {
                    require_theme_header();
                }
                if (isset($this->hook_template['before'])) {
                    echo $this->hook_template['before'];
                }
                if ($view_extension === 'php') {
                    require $file;
                } else {
                    echo file_get_contents($file);
                }
                if (isset($this->hook_template['after'])) {
                    echo $this->hook_template['after'];
                }
                if ($view_extension === 'html') {
                    require_theme_footer();
                }

                return;
            }
        }
        $end = end($template_file);
        $key = key($template_file);

        throw new Exception('Missing ' . absolute_to_relative($template_file[$key]) . ' template file');
    }
}
