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
/*
/*!\file
 * \brief main file for : change
 *   - skel with code of the plugin
 *   - Route n : with real name
 * Global variable are defined into constant.php , by default
 *   - $g_dir : path of the plugin
 *   - $g_access : $_REQUEST['ac']
 *   - $g_plugin : $_REQUEST['plugin_code']
 *   - $gDossier : dossier id

 */

/*
 * load javascript
 */
require_once 'skel_constant.php';

global $version_plugin;
$http=new HttpInput();


$version_plugin=\Extension::get_version(__DIR__."/plugin.xml",$http->request("ac"));
ob_start();
require_once 'skel_javascript.js';
$j=ob_get_contents();
ob_end_clean();
echo create_script($j);

$url="?".http_build_query(["gDossier"=>$gDossier,
        "ac"=>$g_access,
        "plugin_code"=>$g_plugin]);


$menu=array (
         array($url.'&sa=dec',_('Route 1'),_('Première route'),"dec"),
         array($url.'&sa=li',_('Route 2'),_('Seconde route'),"li")
       );

$sa=$http->request("sa","string","none");

$cn=Dossier::connect();
if ( $cn->exist_schema('skeleton') == false)
  {
    require_once 'class/install_plugin.class.php';

    $iplugn=new Install_Plugin($cn);
    $iplugn->install();
    /**
     *@todo améliorer le message, peu cosmétique
     */
    echo_warning(_("L'extension est installée, pourriez-vous en vérifier le paramètrage ?"));
    $def=2;
  }

// show menu
echo '<div style="float:right"><a class="mtitle" style="font-size:140%" href="http://wiki.noalyss.eu/doku.php?id=skel" target="_blank">Aide</a>'.
'<span style="font-size:0.8em;color:red;display:inline">vers:'.$version_plugin.'</span>'.
'</div>';
echo '<div class="menu2">';
echo ShowItem($menu,'H','nav-item ','nav-link',$sa,'nav nav-fill nav-pills nav-level2');
echo '</div>';

// include the right file
if ($sa==1)
  {
    require_once('include/route1.inc.php');
    exit();
  }

/* listing intracomm */
if ($sa==2)
  {
    require_once('include/route2.inc.php');
    exit();
  }
?>
