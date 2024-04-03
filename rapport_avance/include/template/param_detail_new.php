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
 * @file
 * @brief add parameter for declaration
 *
 */
\Noalyss\Dbg::echo_file(__FILE__);
?>
<span class="error" style="font-size:120%" id="param_detail_info_div"></span>
<ul class="tabs" >
	<li class="tabs_selected" id="new_formula_id_bt" >
		<a class="mtitle"  href="javascript:void(0)"  onclick="show_rapport_formula('new_formula_id')">
			Formule
		</a>
	</li>
	<li class="tabs" id="new_compute_id_bt" >
		<a class="mtitle" href="javascript:void(0)"
		   onclick="show_rapport_formula('new_compute_id')">
			Compute
		</a>
	</li>
	<li class="tabs" id="new_account_tva_id_bt">
		<a class="mtitle" href="javascript:void(0)"   onclick="show_rapport_formula('new_account_tva_id')">
			Poste comptable et code TVA
		</a>
        </li>
	<li class="tabs" id="new_account_id_bt">
		<a class="mtitle" href="javascript:void(0)"   onclick="show_rapport_formula('new_account_id')">
			Poste comptable
		</a>
        </li>
        <li class="tabs" id="new_reconcile_id_bt">
		<a class="mtitle" href="javascript:void(0)"   onclick="show_rapport_formula('new_reconcile_id')">
			Opérations rapprochées
		</a>
        </li>
</ul>      


<div style="width:100%;height:290px;margin:1px">

	<div style="padding: 10px">
<div id="new_formula_id" style="display: block;margin-top:2rem;padding-top:1rem">
    <div></div>
	<p>
	Entrez une formule avec des postes comptables, la syntaxe est la même que celle des "rapports"
	</p>
		<p>
	Exemple : [70%]*0.25+[71%]
	</p>

<form id="new_padef" method="POST" onsubmit="save_param_detail('new_padef');return false">
	<?php echo \HtmlInput::request_to_hidden(array('gDossier','ac','plugin_code','p_id'))?>
	<p>
	<?php echo \HtmlInput::hidden('tab','formula')?>
		<?php echo \rapav\RAPAV_Formula::new_row()?>
	</p>
       
<?php echo \HtmlInput::submit('save','Sauve','style="   position: absolute;
    bottom: 10px"')?>
</form>
</div>
<div id="new_account_tva_id" style="display: none;margin-top:2rem;padding-top:1rem">
	<p>
	Entrez un poste comptable et un code de TVA
	</p>
<form id="new_padea" method="POST" onsubmit="save_param_detail('new_padea');return false">
	<?php echo \HtmlInput::request_to_hidden(array('gDossier','ac','plugin_code','p_id'))?>

	<?php echo \HtmlInput::hidden('tab','account_tva')?>
		<?php echo \rapav\RAPAV_Account_Tva::new_row()?>
 
<?php echo \HtmlInput::submit('save','Sauve','style="   position: absolute;
    bottom: 10px"')?>

</form>
</div>
<div id="new_compute_id" style="display: none;margin-top:2rem;padding-top:1rem">
	<p>
	Entrez une formule avec des codes utilisés dans ce formulaire
	</p>
<form id="new_padec" method="POST" onsubmit="save_param_detail('new_padec');return false">
	<?php echo \HtmlInput::request_to_hidden(array('gDossier','ac','plugin_code','p_id'))?>

	<?php echo \HtmlInput::hidden('tab','compute_id')?>
		<?php echo \rapav\RAPAV_Compute::new_row($p_id)?>
    <p >
<?php echo \HtmlInput::submit('save','Sauve','style="   position: absolute;
    bottom: 10px"')?>    </p>

</form>
</div>
	<div id="new_account_id" style="display: none;margin-top:2rem;padding-top:1rem">
<form id="new_paded" method="POST" onsubmit="save_param_detail('new_paded');return false">

	<?php echo \HtmlInput::request_to_hidden(array('gDossier','ac','plugin_code','p_id'))?>
        
	<?php echo \HtmlInput::hidden('tab','new_account_id')?>
	<?php echo \rapav\RAPAV_Account::new_row($p_id)?>
        Une ligne par poste comptable qui dépend du poste donné en (1)
<?php echo \HtmlInput::submit('save','Sauve','style="   left:16px;position: absolute;
    bottom: 10px"')?>
</form>
</div>
		<div id="new_reconcile_id" style="display: none;margin-top:2rem;padding-top:1rem">
<form id="new_padee" method="POST" onsubmit="save_param_detail('new_padee');return false">

	<?php echo \HtmlInput::request_to_hidden(array('gDossier','ac','plugin_code','p_id'))?>

	<?php echo \HtmlInput::hidden('tab','new_reconcile_id')?>
		<?php echo \rapav\RAPAV_Reconcile::new_row($p_id)?>
        <?php echo \HtmlInput::submit('save','Sauve','style="   position: absolute;
            bottom: 10px"')?>
</form>
</div>
</div>
        <span style="position:absolute;bottom:10px;left:200px">
            
          <?php echo \HtmlInput::button_close("param_detail_div");?>
        </span>
</div>
