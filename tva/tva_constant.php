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


    );
    if (isset ($aClass[$class])) {
        require_once $g_tva_parameter['folder'] . "/" . $aClass[$class];
    }
}

spl_autoload_register('\belgian_tax_class_autoloader', true);