<?php
// +------------------------------------------------------------------------+
// | @package CyberOne
// | Doble de mysqli para poder EJECUTAR el gateway sin un MySQL real.
// |
// | Detalles que costaron encontrar:
// |
// |   - mysqli / mysqli_result no se pueden instanciar sin un servidor vivo,
// |     y sus propiedades (insert_id, num_rows...) lanzan "Property access
// |     is not allowed yet" en cuanto no hay conexión nativa. Por eso los
// |     dobles NO heredan de las clases nativas: son objetos planos con la
// |     misma interfaz. Database::useConnection() acepta cualquiera de los
// |     dos (el tipo se declara mixed a propósito).
// |
// | No es un motor SQL: devuelve conjuntos vacíos y registra cada consulta.
// | Su objetivo es ejecutar el código del gateway para detectar errores de
// | PHP en ejecución (null, tipos, funciones eliminadas), no validar SQL.
// +------------------------------------------------------------------------+

if (!defined('XC_TEST_FAKE_DB')) {
    define('XC_TEST_FAKE_DB', 1);
}

final class FakeMysqliResult
{
    public int $num_rows = 0;

    public int $field_count = 0;

    /** @var array<int, array<string, mixed>> */
    private array $rows = [];

    private int $cursor = 0;

    public function __construct(array $rows = [])
    {
        $this->rows = $rows;
        $this->num_rows = count($rows);
        $this->field_count = $rows === [] ? 0 : count($rows[0]);
    }

    public function fetch_assoc(): ?array
    {
        return $this->fetch_array(MYSQLI_ASSOC);
    }

    public function fetch_array(int $mode = MYSQLI_BOTH): ?array
    {
        if (!isset($this->rows[$this->cursor])) {
            return null;
        }

        $row = $this->rows[$this->cursor++];

        return match ($mode) {
            MYSQLI_ASSOC => $row,
            MYSQLI_NUM => array_values($row),
            default => $row,
        };
    }

    public function fetch_row(): ?array
    {
        $row = $this->fetch_assoc();

        return $row === null ? null : array_values($row);
    }

    public function fetch_all(int $mode = MYSQLI_ASSOC): array
    {
        $rest = array_slice($this->rows, $this->cursor);
        $this->cursor = count($this->rows);

        return $rest;
    }

    public function fetch_object(string $class = 'stdClass', array $constructor_args = []): ?object
    {
        $row = $this->fetch_assoc();

        return $row === null ? null : (object) $row;
    }

    public function data_seek(int $offset): bool
    {
        $this->cursor = $offset;

        return true;
    }

    public function free(): void
    {
    }

    public function free_result(): void
    {
    }
}

final class FakeMysqliStmt
{
    public int $affected_rows = 1;

    public int $insert_id = 0;

    public int $errno = 0;

    public string $error = '';

    public int $field_count = 0;

    public function __construct(public string $sql = '')
    {
        FakeMysqli::$log[] = 'PREPARE: ' . $sql;
    }

    /** Filas que devolverá get_result(), configurables por caso. */
    public static array $filas = [];

    /** Argumentos recibidos en el último bind_param(), por si hay que mirarlos. */
    public static array $vinculados = [];

    public function bind_param($types, &...$vars)
    {
        self::$vinculados = $vars;

        return true;
    }

    public function execute($params = null)
    {
        return true;
    }

    public function get_result()
    {
        return new FakeMysqliResult(self::$filas);
    }

    public function close()
    {
        // Nada: mysqli real deja la conexión cerrada, pero aquí el objeto
        // tiene que seguir sirviendo para el resto del caso (el gateway
        // cierra al hacer logout y sigue haciendo consultas después).
        return true;
    }

    /** Permite reiniciar el "cerrada" entre casos. */
    public function __destruct()
    {
        // intencionadamente vacío
    }
}

final class FakeMysqli
{
    public int|string $insert_id = 1;

    public int|string $affected_rows = 0;

    public int $errno = 0;

    public string $error = '';

    public string $host_info = 'fake';

    /** @var list<string> Todas las consultas ejecutadas, en orden. */
    public static array $log = [];

    /** Filas que devolverá el próximo SELECT (vacío por defecto). */
    public static array $nextRows = [];

    public function __construct()
    {
        // Sin conexión real.
    }

    public function set_charset($charset)
    {
        return true;
    }

    public function query($sql, $result_mode = MYSQLI_STORE_RESULT)
    {
        self::$log[] = $sql;

        // Un SELECT devuelve siempre un resultado (aunque esté vacío); un
        // INSERT/UPDATE/DELETE devuelve true. Es la forma en que el código
        // distingue ambos casos.
        if (preg_match('#^\s*SELECT#i', $sql)) {
            return new FakeMysqliResult(self::$nextRows);
        }

        return true;
    }

    public function prepare($sql)
    {
        return new FakeMysqliStmt($sql);
    }

    public function real_escape_string($string)
    {
        return addslashes((string) $string);
    }

    public function real_query($sql)
    {
        self::$log[] = $sql;

        return true;
    }

    public function close()
    {
        // Nada: mysqli real deja la conexión cerrada, pero aquí el objeto
        // tiene que seguir sirviendo para el resto del caso (el gateway
        // cierra al hacer logout y sigue haciendo consultas después).
        return true;
    }

    /** Permite reiniciar el "cerrada" entre casos. */
    public function __destruct()
    {
        // intencionadamente vacío
    }
}
