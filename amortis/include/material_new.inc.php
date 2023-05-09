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
 * \brief save new material and show a form with the amount for each year, insert into amortissement and amortissement detail
 */
require_once('am_card.class.php');

/*
 * save into tables
 */
$ac=new Am_Card();
$ac->from_array($_REQUEST);
$err=$ac->verify_post() ;
if ( $err == "")  {
    
    $ac->add();
    /*
     * show the div to modify it
     */
    $ac->input();
} else {
    require 'material_add.inc.php';
    $err=noalyss_str_replace("\n", "<br>", $err);
    echo '<span class="error">'.$err.'</div>';
}