<?php
require dirname(__DIR__) . '/app/lib/Router.php';

$routes = [
    'GET  /'                          => ['Home', 'index'],
    'POST /gateway'                   => ['ChatGateway', 'handle'],
    'POST /gateway/{any}'             => ['ChatGateway', 'handle'],
    'GET  /activar/{code}'            => ['AuthActivate', 'code'],
    'GET  /recuperar/{id}'            => ['AuthRecover', 'id'],
    'POST /recuperar/{id}'            => ['AuthRecover', 'id'],
    'GET  /descargar/archivo/{u}/{f}' => ['FileDownload', 'download'],
    'GET  /descargar/audio/{f}'       => ['VoiceDownload', 'download'],
    'GET  /avatar/{src}/{thumb}'      => ['AvatarServe', 'serve'],
    'GET  /panel/{any}'               => ['Admin', 'index'],
];
$r = new Router($routes);
$ok=0; $fail=0;
function t($r,$m,$u,$expC,$expP,$label){ global $ok,$fail;
  $res=$r->match($m,$u);
  $good = $expC===null ? $res===null : ($res!==null && $res[0]===$expC && $res[2]===$expP);
  if($good){$ok++;echo "  OK   $label\n";}else{$fail++;echo "  FAIL $label -> ".json_encode($res)."\n";}
}
echo "== rutas amigables ==\n";
t($r,'GET','/','Home',[],'raíz');
t($r,'GET','/chat/',null,[],'la subcarpeta la quita index.php, no el router');
t($r,'POST','/gateway','ChatGateway',[],'gateway');
t($r,'POST','/gateway/extra','ChatGateway',['extra'],'gateway con sufijo');
t($r,'GET','/activar/ABC123','AuthActivate',['ABC123'],'activación');
t($r,'GET','/recuperar/42','AuthRecover',['42'],'recuperar');
t($r,'POST','/recuperar/abc123','AuthRecover',['abc123'],'confirmar recuperación');
t($r,'GET','/descargar/archivo/8/informe.pdf','FileDownload',['8','informe.pdf'],'descarga archivo');
t($r,'GET','/descargar/audio/admin-abc.wav','VoiceDownload',['admin-abc.wav'],'descarga audio');
t($r,'GET','/avatar/0/foto.png','AvatarServe',['0','foto.png'],'avatar');
t($r,'GET','/panel/usuarios','Admin',['usuarios'],'panel');
echo "== casos que NO deben casar ==\n";
t($r,'GET','/gateway',null,[],'gateway por GET no');
t($r,'GET','/no-existe',null,[],'ruta inexistente');
t($r,'GET','/activar/a/b',null,[],'parámetro con barra no');
echo "\nRESULTADO: $ok OK / $fail FAIL\n";
exit($fail?1:0);
