<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Router mínimo, sin dependencias.
// |
// | Soporta rutas con parámetros entre llaves:
// |     '/descargar/archivo/{u}/{f}'
// |     '/activar/{code}'
// |     '/panel/{any}'
// |
// | Los parámetros llegan al controlador como argumentos posicionales,
// | en el mismo orden en el que aparecen en la ruta.
// +------------------------------------------------------------------------+

class Router
{
    /** @var array<string, array{pattern:string, handler:array}> */
    private array $routes = [];

    /**
     * @param array<string, array{0:string,1:string}> $routes
     *        Clave: "MÉTODO /ruta"  ·  Valor: [Controlador, acción]
     */
    public function __construct(array $routes)
    {
        foreach ($routes as $key => $handler) {
            $key = trim($key);
            [$method, $path] = preg_split('/\s+/', $key, 2) + [1 => '/'];

            $this->routes[] = [
                'method'  => strtoupper($method),
                'pattern' => $this->compile($path),
                'handler' => $handler,
            ];
        }
    }

    /**
     * Convierte '/activar/{code}' en una expresión regular con nombre de grupo.
     */
    private function compile(string $path): string
    {
        $path = rtrim('/' . trim($path, '/'), '/');
        if ($path === '') {
            $path = '/';
        }

        // {nombre} -> grupo con nombre, sin barras
        $pattern = preg_replace(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            '(?P<$1>[^/]+)',
            $path
        );

        return '#^' . $pattern . '$#u';
    }

    /**
     * @return array{0:string,1:string,2:array}|null
     *         [Controlador, acción, parámetros] o null si no hay coincidencia
     */
    public function match(string $method, string $uri): ?array
    {
        $method = strtoupper($method);
        $uri = rtrim('/' . trim($uri, '/'), '/');
        if ($uri === '') {
            $uri = '/';
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method && $route['method'] !== 'ANY') {
                continue;
            }

            if (preg_match($route['pattern'], $uri, $matches)) {
                // Solo los parámetros con nombre, en orden de aparición
                $params = [];
                foreach ($matches as $key => $value) {
                    if (!is_int($key)) {
                        $params[] = $value;
                    }
                }

                return [$route['handler'][0], $route['handler'][1], $params];
            }
        }

        return null;
    }
}
