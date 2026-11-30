<!--
-- XenCuba v3.2.10 Beta
-- Powered by Maxwell
-- Correo: carlosmaxwell93@gmail.com
-->
<?php
function checkinstall()
{
$ver_install = 'xc_include/INSTALL_YES';
$ver_mmto = 'xc_include/ONLINE_YES';

if (!file_exists($ver_mmto)) {
include('xc_static/skin/offline.tpl');
exit;
}
if (!file_exists($ver_install)) {
echo '<script>window.location="install.php"</script>';
exit;
}else{
$chat = file_get_contents('xc_static/skin/home.tpl');
$search = array('/\>[^\S ]+/s','/[^\S ]+\</s', '/(\s)+/s');
$replace = array('>','<','\\1');
$chat = preg_replace($search,$replace,$chat);
echo $chat;
}
}

 function crear_newpass($length = 6) { 
    return substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, $length); 
}

?>