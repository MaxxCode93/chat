<?php
// Comprueba la respuesta de start() sin MySQL; no sustituye la prueba HTTP real.
namespace Server\Modules {
    function getvar($key) {
        return ['site_name' => 'Comunidad | <b>real</b>', 'info' => 'Ideas | conexiones'][$key] ?? '';
    }
    function getdata($row, $fields) {
        $parts = [];
        foreach ($fields as $field) $parts[] = $row[$field] ?? '-';
        return implode('|', $parts);
    }
}

namespace {
    require dirname(__DIR__) . '/app/modules/Autenticacion.php';
    if (!defined('MYSQLI_ASSOC')) define('MYSQLI_ASSOC', 1);

    class LandingResult {
        public $num_rows;
        private $rows;
        private $cursor = 0;
        public function __construct($rows) { $this->rows = $rows; $this->num_rows = count($rows); }
        public function fetch_array($mode) { return $this->rows[$this->cursor++] ?? null; }
    }
    class LandingDb {
        public $members;
        public $online;
        public $staff;
        public function __construct($members, $online, $staff) {
            $this->members = $members; $this->online = $online; $this->staff = $staff;
        }
        public function query($sql) {
            if (strpos($sql, 'ORDER BY user_mess') !== false) return new LandingResult($this->members);
            if (strpos($sql, 'user_group>=11') !== false) return new LandingResult($this->staff);
            if (strpos($sql, "user_online='1'") !== false) return new LandingResult($this->online);
            if (strpos($sql, "user_sexo='m'") !== false) return new LandingResult([]);
            if (strpos($sql, 'FROM users') !== false) return new LandingResult($this->members);
            return new LandingResult([]); // visitas y configuración vacías
        }
    }
    class LandingChat { use \Server\Modules\Autenticacion; }

    $ok = 0; $fail = 0;
    function check($condition, $message) {
        global $ok, $fail;
        echo ($condition ? 'OK   ' : 'FAIL ') . $message . "\n";
        if ($condition) $ok++; else $fail++;
    }

    $member = ['user_nick' => 'Ana|<img src=x>', 'user_thumb' => 'default.png', 'user_mess' => '42'];
    $staffMember = ['user_nick' => 'Mod|<b>equipo</b>', 'user_thumb' => 'default.png'];
    $db = new LandingDb([$member], [$member], [$staffMember]);
    $ret = []; $now = time();
    (new LandingChat())->start();
    $stats = $ret['act']['stats'];
    check($stats['site_name'] === 'Comunidad | <b>real</b>' && $stats['site_info'] === 'Ideas | conexiones', 'la marca viaja como texto JSON sin separar por |');
    check($stats['landing_rating'] === [['nick' => 'Ana|<img src=x>', 'count' => 42]], 'ranking estructurado con nombre completo y contador real');
    check($stats['landing_staff'] === [['nick' => 'Mod|<b>equipo</b>']], 'staff estructurado con nombre completo');
    check($stats['online'] === 1 && $stats['total'] === 1, 'contadores corresponden a las consultas');
    check($stats['rating'] === ['Ana|<img src=x>|default.png|42'] && $stats['staff'] === ['Mod|<b>equipo</b>|default.png'], 'datos históricos conservados para clientes existentes');
    check(in_array('insert_sname|site_name|info', $ret['exe'], true) && in_array('start_complete', $ret['exe'], true), 'órdenes históricas conservadas');

    $db = new LandingDb([], [], []);
    $ret = [];
    (new LandingChat())->start();
    $stats = $ret['act']['stats'];
    check($stats['landing_rating'] === [] && $stats['landing_staff'] === [], 'listas vacías sin datos inventados');
    check($stats['online'] === 0 && $stats['total'] === 0, 'cero es distinto de datos no disponibles');
    echo "RESULTADO: $ok OK / $fail FAIL\n";
    exit($fail ? 1 : 0);
}
