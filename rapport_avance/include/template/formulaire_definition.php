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
 * @brief show the definition
 *
 */
$type_row=$cn->make_array("select p_type,p_description from rapport_advanced.type_row order by p_description");
$type_periode=$cn->make_array("select t_id,t_description from rapport_advanced.periode_type order by t_description");
$http=new \HttpInput();
?>
<table id="table_formulaire_definition_id" class="result" style="table-layout: auto">
	<thead>
	<tr>
	<th>
		<?php echo _('Effacer');?>
	</th>
	<th style="width:92px">
		<?php echo _('Code')?> <?php echo Icon_Action::infobulle(200)?>
	</th>
	<th>
		<?php echo _('Libellé')?>
	</th>
	<th style="width:92px">
		<?php echo _('Type de ligne')?>
	</th>
	<th>
		<?php echo _('Période')?>
	</th>
	<th style="width:92px">
		<?php echo _("Ordre d'apparition")?>
	</th>
	</tr>
	</thead>
	<tbody id="table_body_id">
	<?php for ($i=0;$i<$max;$i++):?>
	<tr id="row_<?php echo $i?>">
		<td>
			<?php
			$a=new ICheckBox('del_row[]',$this->definition[$i]->p_id);
			echo $a->input();
			?>
		</td>
		<td>
			<?php echo HtmlInput::hidden('p_id[]',$this->definition[$i]->p_id) ?>
			<?php
				$p_code=new IText('p_code[]',$this->definition[$i]->p_code);
				$p_code->size="10";
				echo $p_code->input();
			?>
		</td>
		<td>
			<?php
				$p_libelle=new IText('p_libelle[]',$this->definition[$i]->p_libelle);
				$p_libelle->size="50";
				//$p_libelle->css_size="100%";
				echo $p_libelle->input();
			?>
		</td>
		<td>
			<?php
				$p_type=new ISelect('p_type[]');
				$p_type->value=$type_row;
				$p_type->selected=$this->definition[$i]->p_type;
				echo $p_type->input();
			?>
		</td>
		<td>
			<?php
				$p_type_periode=new ISelect('t_id[]');
				$p_type_periode->value=$type_periode;
				$p_type_periode->selected=$this->definition[$i]->t_id;
				echo $p_type_periode->input();
			?>
		</td>
		<td>
			<?php
				if ($this->definition[$i]->p_order=='')
					$value=$i*10;
				else
					$value=$this->definition[$i]->p_order;
				$p_order=new INum('p_order[]',$value);
				$p_order->prec=0;
				$p_order->size=4;
				echo $p_order->input();
			?>
		</td>
	</tr>
	<?php endfor;?>
	</tbody>
</table>
<p>
<?php echo HtmlInput::button_anchor(_("Ajout d'une ligne"),"javascript:void(0)","add_def",
		sprintf('onclick="add_row_definition(\'%s\',\'%s\',\'%s\')"',$http->request('plugin_code'),$http->request('ac'),$http->request('gDossier')))?>
</p>
<p>
	<?php
	$file=new IFile('rapav_template');
	?>
	Modèle :
	<?php
	if ( $this->f_filename == "")
		echo $file->input();
	else {
		$remove_doc=  HtmlInput::anchor("Efface", "",
				sprintf("onclick=\"rapav_remove_doc_template('%s','%s','%s','%s')\"",
						$http->request('plugin_code'),
						$http->request('ac'),
						$http->request('gDossier'),
						$this->f_id
				));
		echo '<span id="rapav_template"> '.$this->anchor_document().'</span>';
		echo '<span id="rapav_template_ctl"> '.$remove_doc.'</span>';
		echo '<span id="rapav_new_file" style="display:none"> '.$file->input().'</span>';
	}
		?>
</p>
