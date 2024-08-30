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
namespace Noalyss\Import_Bank;

class Bank_Item
{
    public $id;
  function __construct($id=-1)
  {
    $this->id=$id;
  }
  /**
   *@brief show a dialog box to reconciliate or remove a record, is using the $_GET[id] for importbank.import_temp
   */
  function show_item($ctl)
  {
    global $cn,$msg,$a_status,$g_dir_importbank,$g_user;
    $http=new \HttpInput();
    $id=$http->get('id','number');
    
    $bi=new Temp_Bank_Sql($cn,$id);

    // -- select the ledger
    $ledger=new \ISelect('p_jrn');
    $ledger->value=$cn->make_array("select jrn_def_id,jrn_def_name from jrn_def where jrn_enable=1 and " .
      $g_user->get_ledger_sql("FIN", 2) ." order by jrn_def_name");
    $ledger->selected=$bi->jrn_def_id ;

	$w=new \ICard();
	$w->name='fiche'.$id;
	$w->extra='filter';
	$w->typecard='deb';
	$w->set_dblclick("fill_ipopcard(this);");
    $w->set_attribute('ipopup','ipopcard');
	$w->set_attribute('label','e_third');
	$w->set_attribute('typecard','deb');
	$w->set_callback('filter_card');
	$w->set_function('fill_data');
	$w->set_attribute('inp','fiche');
    $w->autocomplete=1;
    $w->choice="choice_suggest".$ctl;
    $w->choice_create=0;
    $js_script="this.elementId='{$w->name}'; select_card_type(this);";
    $str_add_button=\Icon_Action::icon_add(uniqid(), $js_script);
         
        
        
        
	$wConcerned=new \IConcerned();
	$wConcerned->name="e_concerned".$id;
	$wConcerned->amount_id=abs($bi->amount);
	$wConcerned->extra2='paid';
	$wConcerned->label=_('op. concernée');
	$wConcerned->table=0;
	$wConcerned->value=$bi->tp_rec;
        $wConcerned->tiers=$w->name;
	$name='';$status='';
	if ( $bi->f_id != null)
	  {
	    $w->value=$cn->get_value('select ad_value from fiche_detail where f_id=$1 and ad_id=23',array($bi->f_id));
	    $name=$cn->get_value('select ad_value from fiche_detail where f_id=$1 and ad_id=1',array($bi->f_id));
	  }
	$third=new \IText('tp_third');
	$third->value=$bi->tp_third;

	$extra=new \IText('tp_extra');
	$extra->value=$bi->tp_extra;
	$libelle=new \IText('libelle');
	$libelle->value=$bi->libelle;
	$libelle->size=40;
	
	$amount=new \INum('amount');
	$amount->value=$bi->amount;

	$date=new \IDate('tp_date');
	$date->value=$bi->tp_date;

	switch($bi->status)
	  {
	  case 'N':
	    $status=$a_status['N'];
	    break;
	  case 'E':
	    $status=$a_status['E'].':'.$bi->tp_error_msg;
	    break;
	  case 'W':
	    $status=$a_status['W'];
	    break;
	  case 'T':
	    $status=$a_status['T'];
	    $w->readOnly=true;
	    $wConcerned->readOnly=true;
	    $amount->readOnly=true;
	    $third->readOnly=true;
	    $extra->readOnly=true;
	    $libelle->readOnly=true;
	    $date->readOnly=true;
        $ledger->readOnly=true;
	    break;
	  case 'D':
	    $status=$a_status['D'];
	    break;
          default:
              $status=_("Inconnu");

	  }

    $remove=new \ICheckBox('remove');
    $recup=new \ICheckBox('recup');


    require $g_dir_importbank.'/include/template/detail_item.php';

  }
  function show_delete($ctl)
  {
    global $cn,$msg;
    global $g_dir_importbank;
    $http=new \HttpInput();
    $id=$http->get('id',"number");
    $bi=new Temp_Bank_Sql($cn,$id);
    $jrn='';
    if ( $bi->jrn_def_id != '')
      {
	$jrn=$cn->get_value('select jrn_def_name from jrn_def where jrn_def_id=$1',
			    array($bi->jrn_def_id));
      }

    require_once $g_dir_importbank.'/include/template/delete_item.php';

  }
  function update()
  {
    global $cn;
    $bi_sql=new Temp_Bank_Sql($cn,$this->id);
    $bi_sql->f_id=$this->f_id;
    $bi_sql->status=$this->status;
    $bi_sql->tp_rec=$this->tp_rec;

    $bi_sql->update();
  }
}
