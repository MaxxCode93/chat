<?php
namespace Server\Modules;

// +------------------------------------------------------------------+
// | Módulo: Nucleo
// | Extraído de app/controllers/ChatGateway.php sin cambios de lógica.
// | Los métodos siguen leyendo $db, $ret, $POST y $now del ámbito
// | global porque así estaba y el comportamiento no debe cambiar.
// +------------------------------------------------------------------+

trait Nucleo
{
function get($data,$where=0)
{ global $db; 
$myself=$_SESSION['user_data']['id']; 
$wh=($where==0)?$myself:$where; 
$qry=$db->query("SELECT $data FROM users WHERE id=".$wh); 
if ($qry->num_rows==0) return 0; 
$row=$qry->fetch_array(MYSQLI_ASSOC); 
if ($data=='*') return $row; 
else return $row[$data]; }

function navig()
{ $nav=''; $br=$_SERVER['HTTP_USER_AGENT']; 
$cl=array('Mozilla'=>'mo','MSIE'=>'ie','Firefox'=>'mz','Opera'=>'op','Safari'=>'sa','Chrome'=>'go','Navigator'=>'ns','K-Meleon'=>'ka','Lunascape'=>'ls','Iceweasel'=>'ic','Epiphany'=>'ep','Konqueror'=>'ko','Avant'=>'av'); 
foreach($cl as $k=>$v) if (strpos($br,$k)>-1) $nav=$v; 
if ($nav=='') $nav='uk'; 
return $nav; }

function insert($t,$a)
{ global $db,$now; 
if($t=='cmds') $a['mtime']=$now; 
$qry="INSERT INTO $t ".querystr('i',$a); $db->query($qry); 
return $db->insert_id; }

function getdata($r,$a) { 
$ret=""; 
foreach($a as $t ){ $dev=isset($r[$t])?$r[$t]:'-'; $ret.=(($ret=='')?'':'|').$dev; } 
return $ret; 
}

function getvar($w) 
{ global $db; $r=''; 
$qry=$db->query("SELECT * FROM system WHERE item='$w'"); 
if ($row=$qry->fetch_array(MYSQLI_ASSOC)) { $r=$row['content']; } 
return $r; }

function putvar($item,$content) 
{ global $db; 
$r=''; $qry="SELECT * FROM system WHERE item='$item'"; $rsl=$db->query($qry); 
if(!$row=$rsl->fetch_array(MYSQLI_ASSOC)){ $qry="INSERT INTO system (item,content) VALUES ('$item','$content')"; 
$db->query($qry); }
else{ $qry="UPDATE system SET content='$content' WHERE item='$item'"; 
$db->query($qry); } return $r; }

function querystr($t,$a)
{ $r=''; switch($t){ case 'i': $s1=''; $s2=''; 
foreach($a as $k=>$v){ $s1.=($s1=='')?'':', '; $s1.=$k; $po=$v; $sl=(is_string($v))?"'":''; 
if ($sl!="'"){ $po=($po=='')?0:intval($po); } $s2.=(($s2=='')?'':',').($sl.$po.$sl); } $r="($s1) VALUES ($s2)"; 
break; case 'u': break; } 
return $r; }

 function myfiles($userid)
 { global $ret; $path=xc_path('public/files') . '/'.$userid; 
 if (is_dir($path)){ $d = dir($path); 
 while (false !== ($entry = $d->read())) 
 { if (substr($entry,strlen($entry)-3)=='tmp') $ret['files'][]=substr($entry,0,strlen($entry)-4); } 
$d->close(); } }

}

// ---------------------------------------------------------------------------
// Funciones de compatibilidad.
//
// Los métodos del chat se llaman entre sí como funciones libres
// (insert(...), getvar(...), querystr(...), getdata(...), get(...)) porque
// antes todas vivían en el mismo archivo, sin clase. Al repartirlos por
// módulos, cada uno está en un namespace distinto y esas llamadas dejaban de
// resolverse: "Call to undefined function Server\Modules\insert()".
//
// Estas envolturas mantienen la llamada original funcionando sin tocar ni una
// línea de los 57 métodos, y delegan en la clase real (así una sola
// implementación, la del trait).
// ---------------------------------------------------------------------------

if (!function_exists(__NAMESPACE__ . '\\insert')) {
    function insert($t, $a) { return (new \Server\chat)->insert($t, $a); }
    function getdata($r, $a) { return (new \Server\chat)->getdata($r, $a); }
    function getvar($w) { return (new \Server\chat)->getvar($w); }
    function putvar($item, $content) { return (new \Server\chat)->putvar($item, $content); }
    function querystr($t, $a) { return (new \Server\chat)->querystr($t, $a); }
    function myfiles($userid) { return (new \Server\chat)->myfiles($userid); }
    function get($data, $where = 0) { return (new \Server\chat)->get($data, $where); }
    function navig() { return (new \Server\chat)->navig(); }
}
