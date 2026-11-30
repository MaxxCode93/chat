<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Database — capa de acceso única.
// |
// | Antes había dos conexiones abiertas a la vez: $db (mysqli, la del chat)
// | y $conn (PDO, la de admin y autenticación). Eran dos pooles, dos juegos
// | de errores y dos formas de escapar. Aquí se unifican en una sola
// | conexión mysqli que expone además un objeto $conn compatible con el
// | código PDO existente, para no tener que reescribir los controladores
// | en esta fase (eso es la Fase 3).
// |
// | Lo que sí se arregla ya:
// |   - modo estricto + charset utf8mb4 en la propia conexión
// |   - sin emulación de prepares (prepare() real en el servidor)
// |   - zona horaria y sql_mode explícitos
// |   - un único punto donde se decide qué hacer si MySQL no responde
// +------------------------------------------------------------------------+

if (class_exists('Database', false)) {
    return;
}

/**
 * Conexión única del proyecto.
 *
 * Uso:
 *   $db   = Database::connection();          // mysqli, para el chat
 *   $conn = Database::pdo();                 // shim compatible con PDO
 */
final class Database
{
    /**
     * Sin tipo mysqli a propósito: en los tests se sustituye por un doble
     * (ver tests/support/fake_mysqli.php). Los métodos públicos siguen
     * devolviendo / esperando mysqli.
     */
    private static mixed $link = null;
    private static ?DatabasePdoShim $pdo = null;

    /**
     * Escapa un valor para incrustarlo en una consulta.
     *
     * Usa real_escape_string de la conexión real, que respeta el charset de la
     * conexión (utf8mb4). addslashes() NO lo hace: con una conexión en otro
     * charset, una secuencia multibyte puede colarse por el escape y romper la
     * consulta. Aquí el charset siempre es utf8mb4, pero el escape correcto
     * sigue dependiendo de la conexión y no de la configuración de PHP.
     *
     * Se mantiene este patrón (escapar e interpolar) en lugar de reescribir
     * las 68 consultas del chat: es un cambio mecánico y verificable, y los
     * casos con parámetros de usuario ya van por sentencias preparadas.
     */
    public static function escape(string $value): string
    {
        $link = self::connection();

        return $link->real_escape_string($value);
    }

    /**
     * Devuelve la conexión mysqli, creándola la primera vez.
     */
    public static function connection(
        ?string $host = null,
        ?string $user = null,
        ?string $pass = null,
        ?string $name = null
    ): mixed {
        if (self::$link instanceof mysqli) {
            return self::$link;
        }

        // Conexión inyectada por las pruebas (no es mysqli)
        if (self::$link !== null) {
            return self::$link;
        }

        // Sin credenciales explícitas se resuelven como siempre:
        // config.local.php o variables de entorno.
        if ($host === null) {
            $host = defined('XC_DB_HOST') ? XC_DB_HOST : (getenv('XC_DB_HOST') ?: 'localhost');
        }
        if ($user === null) {
            $user = defined('XC_DB_USER') ? XC_DB_USER : (getenv('XC_DB_USER') ?: 'root');
        }
        if ($pass === null) {
            $pass = defined('XC_DB_PASS') ? XC_DB_PASS : (string) (getenv('XC_DB_PASS') ?: '');
        }
        if ($name === null) {
            $name = defined('XC_DB_NAME') ? XC_DB_NAME : (getenv('XC_DB_NAME') ?: 'chat');
        }

        // mysqli lanza excepciones en PHP 8 por defecto. El código heredado
        // del chat comprueba `if ($qry)` en todas partes, así que se vuelve
        // al modo clásico: error silencioso + log propio.
        if (function_exists('mysqli_report')) {
            mysqli_report(MYSQLI_REPORT_OFF);
        }

        $link = @mysqli_connect($host, $user, $pass, $name);

        if (!$link instanceof mysqli) {
            self::fail(mysqli_connect_error(), $host, $name);
        }

        $link->set_charset('utf8mb4');

        // El chat compara fechas como cadenas 'Y-m-d H:i:s' y el ranking
        // diario usa CURDATE(), así que la zona del servidor y la de PHP
        // tienen que coincidir. UTC en ambos lados.
        @$link->query("SET time_zone = '+00:00'");

        // Sin ONLY_FULL_GROUP_BY: el código heredado agrupa sin listar todas
        // las columnas. Con el modo estricto real, un dato que no cabe falla
        // en vez de truncarse en silencio.
        @$link->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");

        self::$link = $link;

        return $link;
    }

    /**
     * Compatibilidad con el código que usa PDO ($conn->prepare(...)).
     */
    public static function pdo(): DatabasePdoShim
    {
        if (self::$pdo instanceof DatabasePdoShim) {
            return self::$pdo;
        }

        self::$pdo = new DatabasePdoShim(self::connection());

        return self::$pdo;
    }

    /**
     * Inyecta una conexión ya creada. Sólo para pruebas: permite ejecutar
     * el gateway sin MySQL real. No usar en producción.
     *
     * @internal
     */
    public static function useConnection(mixed $link): void
    {
        self::$link = $link;
        self::$pdo = null;
    }

    /**
     * ¿Se puede conectar? Útil para el instalador y para check.php.
     */
    public static function available(): bool
    {
        try {
            return self::connection() instanceof mysqli;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Punto único de fallo. Nunca se filtra el mensaje de MySQL al navegador.
     */
    private static function fail(string $error, string $host, string $name): never
    {
        error_log(sprintf(
            '[CyberOne] Fallo de conexión MySQL: %s (host=%s db=%s)',
            $error,
            $host,
            $name
        ));

        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            http_response_code(503);
            header('Content-Type: text/html; charset=utf-8');
        }

        $mensaje = PHP_SAPI === 'cli'
            ? "No se pudo conectar con MySQL: $error (host=$host, db=$name)\n"
            : '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">'
                . '<title>Servicio no disponible</title></head>'
                . '<body style="font-family:system-ui,sans-serif;text-align:center;padding:4rem">'
                . '<h1>Servicio temporalmente no disponible</h1>'
                . '<p>No se pudo conectar con la base de datos. '
                . 'Inténtalo de nuevo en unos minutos.</p>'
                . '</body></html>';

        exit($mensaje);
    }
}

/**
 * Adaptador mínimo de la API de PDO sobre mysqli.
 *
 * No pretende ser PDO completo: cubre exactamente lo que usa el código
 * existente (prepare / execute / fetch / fetchAll / rowCount). En la Fase 3
 * estas llamadas se sustituyen por consultas preparadas de mysqli.
 */
final class DatabasePdoShim
{
    public function __construct(private mixed $link)
    {
    }

    /**
     * Constantes de PDO que usa el código existente. Si la extensión pdo_mysql
     * no está cargada, PDO::FETCH_ASSOC no existiría y los controladores
     * romperían al pasar el modo de fetch.
     */
    public const FETCH_ASSOC = 2;
    public const FETCH_NUM   = 3;
    public const FETCH_BOTH  = 4;
    public const PARAM_INT   = 1;
    public const PARAM_STR   = 2;

    public function prepare(string $sql): DatabasePdoStatementShim
    {
        $stmt = $this->link->prepare($sql);

        if (!$stmt instanceof mysqli_stmt) {
            error_log('[CyberOne] prepare falló: ' . $this->link->error . ' | SQL: ' . $sql);
        }

        return new DatabasePdoStatementShim($stmt, $this->link);
    }

    public function query(string $sql): ?mysqli_result
    {
        return $this->link->query($sql);
    }

    public function lastInsertId(): int
    {
        return (int) $this->link->insert_id;
    }

    public function quote(string $value): string
    {
        return "'" . $this->link->real_escape_string($value) . "'";
    }
}

/**
 * Sentencia preparada con la interfaz de PDOStatement.
 */
final class DatabasePdoStatementShim
{
    /**
     * Resultado ya materializado en PHP.
     *
     * Se guarda al ejecutar, no al hacer fetch, por dos motivos:
     *   - get_result() sólo se puede llamar una vez, y el código heredado
     *     combina fetch() en bucle con rowCount() sobre la misma sentencia;
     *   - rowCount() de PDO devuelve el número de filas de un SELECT (con
     *     mysqlnd), mientras que mysqli devuelve -1 hasta consumir el
     *     resultado. Cachear aquí reproduce el comportamiento de PDO.
     *
     * @var array<int, array<string, mixed>>
     */
    private array $rows = [];

    private int $cursor = 0;

    private int $affected = 0;

    public function __construct(
        private mixed $stmt,
        private mixed $link
    ) {
    }

    /** @var array<int, array{0: string, 1: mixed, 2: int}> */
    private array $bound = [];

    /**
     * Igual que PDOStatement::bindParam: enlaza POR REFERENCIA, así que el
     * valor se lee al ejecutar, no al enlazar. El código heredado depende de
     * esto (enlaza la variable y la asigna después).
     */
    public function bindParam(string|int $param, mixed &$var, int $type = self::PARAM_STR): bool
    {
        $this->bound[$this->normalize($param)] = [&$var, $type];

        return true;
    }

    /**
     * Igual que PDOStatement::bindValue: enlaza el valor actual.
     */
    public function bindValue(string|int $param, mixed $value, int $type = self::PARAM_STR): bool
    {
        $this->bound[$this->normalize($param)] = [$value, $type];

        return true;
    }

    /**
     * Convierte ':nombre', 'nombre' o un índice 1-based en la clave interna.
     */
    private function normalize(string|int $param): int
    {
        if (is_int($param)) {
            return $param;
        }

        return (int) ltrim($param, ':');
    }

    public function execute(?array $params = null): bool
    {
        if (!$this->stmt instanceof mysqli_stmt) {
            return false;
        }

        $this->rows = [];
        $this->cursor = 0;
        $this->affected = 0;

        // Los parámetros enlazados por referencia tienen prioridad sobre
        // el array de execute() sólo si execute() no trae nada.
        if (($params === null || $params === []) && $this->bound !== []) {
            $resolved = [];
            foreach ($this->bound as $index => $entry) {
                $resolved[$index] = $entry[0];
            }
            $params = $resolved;
        }

        if ($params !== null && $params !== []) {
            $types = '';
            $values = [];

            foreach ($params as $value) {
                if (is_int($value)) {
                    $types .= 'i';
                } elseif (is_float($value)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
                $values[] = $value;
            }

            $this->stmt->bind_param($types, ...$values);
        }

        if (!$this->stmt->execute()) {
            error_log('[CyberOne] execute falló: ' . $this->stmt->error);

            return false;
        }

        // field_count > 0 significa que la sentencia devuelve filas.
        if ($this->stmt->field_count > 0) {
            $result = $this->stmt->get_result();

            if ($result instanceof mysqli_result) {
                $this->rows = $result->fetch_all(MYSQLI_ASSOC);
                $result->free();
            }
        } else {
            $this->affected = $this->stmt->affected_rows;
        }

        return true;
    }

    public function fetch(int $mode = MYSQLI_ASSOC): array|false
    {
        if (!isset($this->rows[$this->cursor])) {
            return false;
        }

        return $this->rows[$this->cursor++];
    }

    public function fetchAll(int $mode = MYSQLI_ASSOC): array
    {
        $rest = array_slice($this->rows, $this->cursor);
        $this->cursor = count($this->rows);

        return $rest;
    }

    public function rowCount(): int
    {
        // Para SELECT, el número de filas; para INSERT/UPDATE/DELETE,
        // las filas afectadas. Es lo que espera el código existente.
        return $this->rows !== [] ? count($this->rows) : $this->affected;
    }
}
