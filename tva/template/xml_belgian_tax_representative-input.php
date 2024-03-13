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

// Copyright Author Dany De Bontridder danydb@aevalys.eu
\Noalyss\Dbg::echo_file(__FILE__);
?>
<table>
    <tr>
        <td>
            <?php echo _('Nom') . "</td><td>" . $h_name->input(); ?>
        </td>
    <tr>
    <tr>
        <td>
            <?php echo _('Rue') . "</td><td>" . $h_street->input(); ?>
             <span class="notice"><?php if ($error==31) {echo $errmsg;}?></span>
        </td>
    <tr>
    <tr>
        <td>
            <?php echo _('Code postal') . "</td><td>" . $h_postcode->input(); ?>
             <span class="notice"><?php if ($error==32) {echo $errmsg;}?></span>
        </td>
    <tr>
    <tr>
        <td>
            <?php echo _('Ville') . "</td><td>" . $h_city->input(); ?>
             <span class="notice"><?php if ($error==33) {echo $errmsg;}?></span>
        </td>
    <tr>
    <tr>
        <td>
            <?php echo _('Code Pays') . "</td><td>" . $h_countrycode->input(); ?>
            <span class="notice"><?php if ($error==21) {echo $errmsg;}?></span>
        </td>
    <tr>
    <tr>
        <td>
            <?php echo _('email') . "</td><td>" . $h_email->input(); ?>
            <span class="notice"><?php if ($error==20) {echo $errmsg;}?></span>
        </td>
    <tr>
    <tr>
        <td>
            <?php echo _('Téléphone') . "</td><td>" . $h_phone->input(); ?>
            <span class="notice"><?php if ($error==22) {echo $errmsg;}?></span>
        </td>
    <tr>
    <tr>
        <td>
            <?php echo _('listing id') . "</td><td>" . $h_id->input(); ?>
        </td>
    <tr>
    <tr>
        <td>
            <?php echo _('Type') . "</td><td>" . $h_type->input(); ?>
        </td>
    <tr>

</table>
<div class="text-muted"><?=_("N° de téléphone, TVA, code postal uniquement des chiffres ")?></div>