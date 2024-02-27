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
 * \brief main file 
 */

/*
 * load javascript
 */
global $version_plugin;
$http=new HttpInput();
$g_plugin_code=$http->request("plugin_code");
$version_plugin=\Extension::get_version(__DIR__."/plugin.xml",$g_plugin_code);

ob_start();
require_once('invoicing_javascript.js');
$j=ob_get_contents();
ob_end_clean();
echo create_script($j);
Extension::check_version(7000);
require_once NOALYSS_INCLUDE.'/class/acc_ledger_sale.class.php';
require_once NOALYSS_INCLUDE.'/lib/zip_extended.class.php';
require_once NOALYSS_INCLUDE.'/class/sendmail.class.php';
require_once NOALYSS_INCLUDE.'/lib/filetosend.class.php';
/*
 * Check that schema is created
 */
if ( $cn->exist_schema ('invoicing') == false) {
    require_once 'include/install_plugin.class.php';
    $plugin_install=new Install_Plugin($cn);
    $plugin_install->create_schema();
}
require_once 'include/invoicing.inc.php';

?>
