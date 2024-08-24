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
 * \brief
 */

$GLOBALS['quaterly_limit'] = array(
    1 => array('01.01', '31.03'),
    2 => array('01.04', '30.06'),
    3 => array('01.07', '30.09'),
    4 => array('01.10', '31.12')
);
require_once 'class/XML/transform_sql.class.php';

global $g_tva_parameter;
$g_tva_parameter = [];
$g_tva_parameter['folder'] = __DIR__;
$g_tva_parameter['template'] = __DIR__."/template";

/**
 * @brief load automatically class
 *
 * @param string $class classname to load
 */
function belgian_tax_class_autoloader($class)
{
    global $g_tva_parameter;

    $class = strtolower($class);

    $aClass = array(
        'belgian_tax\ext_list_assujetti'=>'class/ext_list_assujetti.class.php',
        'belgian_tax\ext_list_intra'=>'class/ext_list_intra.class.php',
        'belgian_tax\ext_tva'=>'class/ext_tva.class.php',
        'belgian_tax\ext_tvagen'=>'class/ext_tvagen.class.php',
        'belgian_tax\install_plugin'=>'class/install_plugin.class.php',
        'belgian_tax\listing'=>'class/listing.class.php',
        'belgian_tax\tva_amount'=>'class/tva_amount.class.php',
        'belgian_tax\tva_parameter'=>'class/tva_parameter.class.php',
        'belgian_tax\tva_pdf_writer'=>'class/tva_pdf_writer.class.php',
        'belgian_tax\ext_tva_gen'=>'class/ext_tvagen.class.php',
        'belgian_tax\xml\declarant'=>'class/XML/xml_belgian_tax_declarant.class.php',
        'belgian_tax\xml\representative'=>'class/XML/xml_belgian_tax_representative.class.php',
        'belgian_tax\xml\listing_client'=>'class/XML/xml_belgian_tax_list_client.class.php',
        'belgian_tax\xml\client_intracom'=>'class/XML/xml_belgian_tax_client_intracom.class.php',
        'belgian_tax\xml\list_client_intracom'=>'class/XML/xml_belgian_tax_list_client_intracom.class.php',
        'belgian_tax\xml\client'=>'class/XML/xml_belgian_tax_client.class.php',
        'belgian_tax\xml\list_client'=>'class/XML/xml_belgian_tax_list_client.class.php',
        'belgian_tax\xml\declaration_xml'=>'class/XML/xml_belgian_tax_declaration_xml.class.php',
        'belgian_tax\xml\declaration_period'=>'class/XML/xml_belgian_tax_declaration_period.class.php',

    );
    if (isset ($aClass[$class])) {
        require_once $g_tva_parameter['folder'] . "/" . $aClass[$class];
    }
}

spl_autoload_register('\belgian_tax_class_autoloader', true);