<!--
-- CyberOne v4.1.1 Beta
-- Powered by Maxwell
-- Correo: carlosmaxwell93@gmail.com
-->
<?php
$ver_install = 'xc_include/INSTALL_YES';

if (!file_exists($ver_install)) {
echo "<meta http-equiv='refresh' content='0; url=home'>";
}else {
include('xc_static/skin/welcome.tpl');
}
?>