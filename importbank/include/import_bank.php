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
// Copyright (c) 2002 Author Dany De Bontridder dany@alchimerys.be


global $adecimal, $athousand, $aseparator, $aformat_date, $aheader, $a_status, $cn,$g_dir_importbank;
\Noalyss\Dbg::echo_file(__FILE__);
$http = new \HttpInput();
$url = array(
    "gDossier" => \Dossier::id(),
    "plugin_code" => $http->request('plugin_code'),
    "ac" => $http->request("ac"));
$include=$g_dir_importbank."/include";
/*
 * Step 1/4
 */
if (!isset ($_REQUEST ['sb'])) {

    // ---- import CSV file
    $tab_csv=new Html_Tab("csv_format", _("Import Fichier CSV"));

    ob_start();
    echo '<div class="content" >';
    $a_format = $cn->get_array(" select id,format_name from importbank.format_bank where format_type=0 order by 2");
    require_once "$include/template/import_new_csv.php";
    echo '</div>';
    $content=ob_get_contents();
    ob_end_clean();
    $tab_csv->set_content($content);

    // ---- import CODA file
    $tab_coda=new Html_Tab("coda_format", _("Import Fichier CODA"));

    ob_start();
    echo '<div class="content" >';
    $a_format = $cn->get_array(" select id,format_name from importbank.format_bank   where format_type=1 order by 2");
    //require_once 'template/.php';
    echo '</div>';
    require_once "$include/template/import_new_coda.php";
    $content=ob_get_contents();
    ob_end_clean();
    $tab_coda->set_content($content);

    $menu = new Output_Html_Tab();
    $menu->add($tab_csv);
    $menu->add($tab_coda);

    echo $menu->output();

    return;
}

$format = $http->request("sc");

switch ($format) {
    case 'csv':
        require_once "$include/template/import_csv.php";
        break;
    case 'coda':
        require_once "$include/template/import_coda.php";
        break;
}

