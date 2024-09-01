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

/*!
 * \file
 * \brief main file for importing card,
 *
## Affiche modele d'import

include/import_bank.php

## CSV

include/import_csv.php

### Action

#### 1. rien

template/import_new_csv.php (format du fichier CSV)

Choix format id voir  (SQL) IMPORTBANK.FORMAT_BANK.ID

#### 2  upload_file

     Format id doit être défini (SQL) IMPORTBANK.FORMAT_BANK.ID

1. import du fichier CSV ,
2. vérification du format
    si
3. template/confirm_transfer.php , va directement à confirm

#### 3. Action confirm

    Format id doit être défini (SQL) IMPORTBANK.FORMAT_BANK.ID

1. vérifie paramètre banque
2. vérifie header Import_Bank::is_valid_header
3. template/confirm_transfer.php
4. sauve le format (SQL) IMPORTBANK.FORMAT_BANK
5. template/show_transfer.php  (SQL) IMPORTBANK.TEMP_BANK


 */
require_once 'bank_constant.php';

use Noalyss\Import_Bank\Import_Bank;


global $g_dir_importbank;
global $cn;
global $version_plugin;



$http = new \HttpInput();
$plugin_code = $http->request('plugin_code');

require_once $g_dir_importbank . '/class/import_bank.class.php';
require_once NOALYSS_INCLUDE . '/lib/html_table.class.php';


$version_plugin=\Extension::get_version(__DIR__."/plugin.xml",$plugin_code);


\Extension::check_version(7000);
global $cn;
echo '<div style="float:right" class="nav-level3  nav-pills"><a  id="help" class="nav-link"  href="http://wiki.noalyss.eu/doku.php?id=importation_de_banque" target="_blank">' .
    _("Aide") .
    '<span > v:'.$version_plugin.'</span>' .
    '</a>' .
    '</div>';
$cn = \Dossier::connect();

ob_start();
require_once('bank_js.js');
$j = ob_get_contents();
ob_end_clean();
echo create_script($j);

/*
 * Menu
 */

$ac = $http->request('ac');
$url = "?" . http_build_query(["ac" => $ac, "plugin_code" => $plugin_code, "gDossier" => \Dossier::id()]);

$array = array(
    array($url . '&sa=import', _('Importation'), _('Importation de nouveaux fichiers'), 1),
    array($url . '&sa=purge', _('Liste Import '), _('Historique des imports effectués'), 5)
);
$sa = $http->request("sa", "string", "import");

switch ($sa) {
    case 'import':
        $default = 1;
        break;
    case 'reconc':
        $default = 2;
        break;
    case 'transfer':
        $default = 3;
        break;
    case 'purge':
        $default = 5;
        break;
    default:
        $default = 0;
}
echo ShowItem($array, 'H', 'nav-item', 'nav-link', $default, 'nav nav-pills nav-level3');
if ($cn->exist_schema('importbank') == false) {
    require_once 'class/install_plugin.class.php';

    $iplugn = new Noalyss\Import_Bank\Install_Plugin($cn);
    $iplugn->install();

}

$version = $cn->get_value("select count(*) from importbank.version");

// upgrade db :
$require_version = 6;
for ($i = $version; $i < $require_version; $i++) {
    $update = $g_dir_importbank . "/sql/upgrade" . ($i + 1) . ".sql";
    $cn->execute_script($update);
}


/*
 *Menu : import bank, reconciliation operation, purge temporary table
 * Import file
 */
if ($sa == 'import') {
    require_once($g_dir_importbank . '/include/import_bank.php');
    exit();
}

if ($sa == 'purge') {
    echo '<div class="content" >';
    $action_form = HtmlInput::default_value_request("form_action", "");
    $action_form2 = HtmlInput::default_value_request("form_action2", "");
    if ( isset($_POST['sb'])&& $_POST['sb']=='coda_save') {
        // last step when upload a coda file
        $jrn_def_id=$http->post('jrn_def',"number");
        $import_id=$http->post('id',"number");
        $cn->exec_sql("update importbank.temp_bank set jrn_def_id=$1 where import_id=$2 ",
            array($jrn_def_id,$import_id));
        Import_Bank::reconcile_auto($import_id);
        Import_Bank::find_recorded($import_id);
        Import_Bank::find_duplicate($import_id);
        Import_Bank::list_record($import_id);
        return;
    }
    if (isset($_REQUEST['action_selection'])) {
        $action_selection = $http->request('action_selection','number');
        if ($action_selection ==1 )
            Import_Bank::delete($_REQUEST);
        if ($action_selection ==2 ){
            echo h2("Attention",'class="notice"');
            echo '<p class="notice">';print _(" la fusion de plusieurs fichiers peut amener des doublons.");echo '</p>';
            echo '<p class="notice">';print _(" Il est conseillé d'effacer les fichiers d'origine qui sont fusionnés.");echo '</p>';
            Import_Bank::merge_import();
        }
    }
    if ($action_form == 'delete_record' || $action_form2 == 'delete_record') {
        Import_Bank::delete_record($_REQUEST);
    }
    if ($action_form == "transfer_record" || $action_form2 == "transfer_record") {
        Import_Bank::transfer_record($_REQUEST);
    }
    //////////////////////////////////////////////////
    // Group action      
    //////////////////////////////////////////////////
    if ($action_form == "selected_record" || $action_form2 == "selected_record") {
        Import_Bank::selected_action($_REQUEST);
    }
    /////////////////////////////////////////////////
    // Reconcile auto and find duplicate
    ////////////////////////////////////////////////
    if ($action_form == "reconcile_auto" || $action_form2 == "reconcile_auto") {
        $id = $http->request('id','number',0);
        if ($id == 0 || isNumber($id) == 0) {
            throw new \Exception (_("Donnée invalide"));
        }
        Import_Bank::reconcile_auto($id);
        Import_Bank::find_recorded($id);
        Import_Bank::find_duplicate($id);
    }
    /*
      * Show all the import
      */
    if (!isset($_REQUEST['sb'])) {
        Import_Bank::show_import();
        exit();
    }
    if ($_REQUEST['sb'] == 'list') {
        // Perform other info
        Import_Bank::list_record($http->request('id','number'));
        exit();
    }

}
