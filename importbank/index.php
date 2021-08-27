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

/*!\file
 * \brief main file for importing card
 */
global $g_dir_importbank;
$g_dir_importbank =dirname(__FILE__);
/*
 * load javascript
 */
require_once $g_dir_importbank.'/include/import_bank.class.php';
require_once NOALYSS_INCLUDE.'/lib/html_table.class.php';
require_once $g_dir_importbank.'/bank_constant.php';

global $version_plugin;
$version_plugin=SVNINFO;
Extension::check_version(7000);
global $cn;
echo '<div style="float:right" class="nav-level3  nav-pills"><a class="nav-link"  href="http://wiki.noalyss.eu/doku.php?id=importation_de_banque" target="_blank">'.
        _("Aide").
        '</a>'.
'<span style="font-size:0.8em;color:red;display:inline">v:SVNINFO</span>'.
'</div>';
$cn=Dossier::connect();

ob_start();
require_once('bank_js.js');
$j=ob_get_contents();
ob_end_clean();
echo create_script($j);

/*
 * Menu
 */
global $cn;
$http=new HttpInput();

$plugin_code=$http->request('plugin_code');
$ac=$http->request('ac');
$url="?".http_build_query(["ac"=>$ac ,"plugin_code" => $plugin_code,"gDossier"=>Dossier::id()]);

$array=array (
	array($url.'&sa=import',_('Importation'),_('Importation de nouveaux fichiers'),1),
	array($url.'&sa=purge',_('Liste Import '),_('Historique des imports effectués'),5)
	);
$sa=$http->request("sa","string","import");

switch($sa)
  {
  case 'import':
    $default=1;
    break;
  case 'reconc':
    $default=2;
    break;
  case 'transfer':
    $default=3;
    break;
  case 'purge':
    $default=5;
    break;
  default:
    $default=0;
  }
echo ShowItem($array,'H','nav-item','nav-link',$default,'nav nav-pills nav-level3');
if ($cn->exist_schema('importbank') == false)
  {
    require_once('include/install_plugin.class.php');

    $iplugn=new Install_Plugin($cn);
    $iplugn->install();

  }

 if ( $cn->get_value("select count(*) from importbank.version") == 0 ) {
     $cn->execute_script($g_dir_importbank."/sql/upgrade1.sql");
 }
 
 // Upgrade to db version 2, for duplicate
 if ( $cn->get_value("select  count(*) from importbank.version") == 1) {
     $cn->execute_script($g_dir_importbank."/sql/upgrade2.sql");
     
 }
 
 // Upgrade to db version 3, for changing name
 if ( $cn->get_value("select  count(*) from importbank.version") == 2) {
     $cn->execute_script($g_dir_importbank."/sql/upgrade3.sql");
     
 }
// Upgrade to db version 3, for changing name
if ( $cn->get_value("select  max(id) from importbank.version") == 3) {
    $cn->execute_script($g_dir_importbank."/sql/upgrade4.sql");

}
/*
 *Menu : import bank, reconciliation operation, purge temporary table
 * Import file
 */
if ($sa=='import')
  {
    require_once($g_dir_importbank.'/include/import_bank.php');
    exit();
  }

if($sa== 'purge')
  {
    echo '<div class="content" >';
    $action_form=HtmlInput::default_value_request("form_action", "");
    $action_form2=HtmlInput::default_value_request("form_action2", "");
    if (isset($_REQUEST['delete']))
      {
	Import_Bank::delete($_REQUEST);
      }
    if ($action_form ==  'delete_record' || $action_form2 ==  'delete_record')
      {
	Import_Bank::delete_record($_REQUEST);
      }
    if ($action_form == "transfer_record" || $action_form2 == "transfer_record")
      {
	Import_Bank::transfer_record($_REQUEST);
      }
    //////////////////////////////////////////////////
    // Group action      
    //////////////////////////////////////////////////
    if ($action_form == "selected_record" || $action_form2 == "selected_record")
      {
	Import_Bank::selected_action($_REQUEST);
      }
    /////////////////////////////////////////////////
    // Reconcile auto and find duplicate
    ////////////////////////////////////////////////
    if ($action_form == "reconcile_auto" || $action_form2 == "reconcile_auto")
      {
        $id=HtmlInput::default_value_request("id", 0);
        if ( $id == 0 || isNumber($id)==0) {
            throw new Exception(_("Donnée invalide"));
        }
	Import_Bank::reconcile_auto($id);
	Import_Bank::find_recorded($id);
	Import_Bank::find_duplicate($id);
      }
   /*
     * Show all the import
     */
    if ( ! isset($_REQUEST['sb']))
      {
	Import_Bank::show_import();
	exit();
      }
    if ($_REQUEST['sb'] == 'list')
      {
        // Perform other info
	Import_Bank::list_record($_REQUEST['id']);
	exit();
      }

  }
