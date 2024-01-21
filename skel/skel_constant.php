<?php
//This file is part of NOALYSS and is under GPL
//see licence.txt
/**
 *@file
 *@brief Contains all the needed variable for the plugin
 *is name is plugin_name_constant.php
 * You can use some globale variable, especially for the database
 *  connection
 */

// replace SKEL by the extension prefix
require_once 'include/class_SKEL_parameter.php';

global $cn,$gDossier,$g_plugin,$g_access,$g_dir_SKEL,$g_http;

$cn=\Dossier::connect();;
$g_http=new \HttpInput();
$g_dir_SKEL=__DIR__;

$gDossier=\Dossier::id();
$g_plugin=$g_http->request('plugin_code');
$g_access=$g_http->request('ac');

function SKEL_class_autoloader($class) {
    global $g_dir_SKEL;
    $class=strtolower($class);
    $array=[
        'noalyss\SKEL\admin'=>'class/Admin.php',

    ];

    if (isset($array[$class])) {
        require_once $g_dir_SKEL."/".$array[$class];
    }else {
        \Noalyss\Dbg::echo_var(1, __FILE__.__LINE__."not found $class");
    }

}
spl_autoload_register('SKEL_class_autoloader', true);