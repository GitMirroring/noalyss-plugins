<?php

/*
 *   This file is part of NOALYSS.
 *
 *   NOALYSS is free software; you can redistribute it and/or modify
 *   it under the terms of the GNU General Public License as published by
 *   the Free Software Foundation; either version 2 of the License, or
 *   (at your option) any later version.
 *
 *   NOALYSS is distributed in the hope that it will be useful,
 *   but WITHOUT ANY WARRANTY; without even the implied warranty of
 *   MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *   GNU General Public License for more details.
 *
 *   You should have received a copy of the GNU General Public License
 *   along with NOALYSS; if not, write to the Free Software
 *   Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA
 */
/* $Revision$ */

// Copyright (c) 2002 Author Dany De Bontridder dany@alchimerys.be

/**
 * \file
 * \brief main file for tools
 * 
 */

global $version_plugin;
global $cn,$listing_version,$errcode;
global $g_dossier,$g_access,$g_plugin_code,$cn,$g_listing_home;
$http=new \HttpInput();
$g_plugin_code=$http->request("ac");

$version_plugin=\Extension::get_version(__DIR__."/plugin.xml",$g_plugin_code);
Extension::check_version(9000);

require_once NOALYSS_INCLUDE.'/lib/noalyss_sql.class.php';
require_once 'listing_constant.php';
require_once NOALYSS_INCLUDE.'/lib/impress.class.php';
if ($cn->exist_schema('rapport_advanced') == false )
{
	echo_warning(_("Installez d'abord l'extension Rapport Avancé"));
        return;
}
// script only for LISTING
if ( ! $cn->exist_table("version_listing","rapport_advanced") ) {
	$cn->execute_script($g_listing_home."/sql/install.sql");
}


if ( $cn->get_value('select max(version_id) from rapport_advanced.version_listing') < $listing_version )
{
	require_once('include/rapav_install.class.php');
	$iplugn = new Rapav_Install($cn);
	$iplugn->upgrade();
}
/*
 * load javascript
 */
ob_start();
require_once('listing_javascript.js');
$j = ob_get_contents();
ob_end_clean();
echo create_script($j);

$url ="?". http_build_query(
	[
		'gDossier'=>$g_dossier,
		'ac'=>$g_access,
		'plugin_code'=>$g_plugin_code]

	);
$array = array(
	array($url . '&sa=li', _('Liste'), _('Création, modification, Paramètre de listes, mailing list'), 0),
 	array($url . '&sa=de', _('Génération'), _('Génération listing'), 2),
	array($url . '&sa=hi', _('Historique'), _('Historique listing '), 3)
);

$sa = $http->request("sa","string",'de');
$def = 0;
switch ($sa)
{
	case 'de':
		$def = 2;
		break;
	case 'hi':
		$def = 3;
		break;
	case 'li':
		$def=0;
		break;
}

$cn = Dossier::connect();
// show menu
echo '<div style="float:right" class="noprint"><a id="help"  class="mtitle" style="font-size:140%" href="http://wiki.noalyss.eu/doku.php?id=listing" target="_blank">Aide</a>' .
 '<span style="font-size:0.8em;color:red;display:inline">vers:'.$version_plugin.'</span>' .
 '</div>';

echo ShowItem($array, 'H', 'nav-item noprint ', 'nav-link', $def, ' nav nav-pills nav-level3 noprint');
echo '<div class="content" style="width:80%;margin-left:10%">';
// include the right file
if ($def == 0)
{
	require_once('include/liste.inc.php');
	exit();
}

/* Déclaration */
if ($def == 2)
{
	require_once('include/declaration.inc.php');
	exit();
}
/* Historique */
if ($def == 3)
{
	require_once 'include/historique.inc.php';
	exit();
}
?>
