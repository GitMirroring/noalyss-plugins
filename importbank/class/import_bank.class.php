<?php
namespace Noalyss\Import_Bank;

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

/* * \file
 * \brief Manage import
 */


use HttpInput;

class Import_Bank
{

    /**
     * @brief for the form we have here all the hidden variables
     * @return string html string with the hidden dossier, plugin_code,action(sa)
     */
    static function hidden()
    {
        $r = \HtmlInput::extension() . \Dossier::hidden();
        return $r;
    }



    /**
     * @brief show the different import
     */
    static function show_import()
    {
        global $cn,$g_dir_importbank;
        $http = new \HttpInput();

        $ret = $cn->exec_sql('select a.id,to_char(i_date,\'DD.MM.YYYY HH24:MI\') as str_date,format_name,i_date,
                                (select min(tp_date) from importbank.temp_bank as tb2 where tb2.import_id=a.id) as min_date,
                                (select max(tp_date) from importbank.temp_bank as tb3 where tb3.import_id=a.id) as max_date
				from importbank.import as a
				left join importbank.format_bank as b on (format_bank_id=b.id)
				order by i_date desc');
        $link = '?' . http_build_query([
                'gDossier' => \Dossier::id(),
                'plugin_code' => $http->request('plugin_code'),
                'ac' => $http->request('ac'),
                'sb' => 'list',
                'sa' => $http->request('sa')
            ]);

        $status = $cn->prepare('status',
            'select count(*) from importbank.temp_bank where import_id=$1  and status=$2');

        require_once $g_dir_importbank.'/include/template/show_import.php';
    }

    /**
     * @brief Delete all the selected import
     */
    static function delete($p_array)
    {
        global $cn;
        if (!array_key_exists("s_del", $p_array)) return;
        $a = $p_array['s_del'];
        for ($i = 0; $i < count($a); $i++) {
            $cn->exec_sql('delete from importbank.import where id=$1',
                array($a[$i]));
        }
    }

    /**
     * @brief merge several import into a new one
     * @return void
     */
    static function merge_import()
    {
        global $cn;
        $http=new HttpInput();
        $import_file=$http->request('s_del','array',[]);
        if (empty($import_file)) return;
        try {
            $cn->start();
            // insert a new import
            $import_id=new Import_SQL($cn);
            $import_id->i_format=2;
            $import_id->insert();
            foreach ($import_file as $item) {
                $cn->exec_sql('
insert into importbank.temp_bank(
      tp_date
    , jrn_def_id
    , libelle
    , amount
    , ref_operation
    , status
    , import_id
    , tp_third
    , tp_extra
    , f_id
    , tp_rec
    , tp_error_msg
    , is_checked) 
select 
         tp_date
        , jrn_def_id
        , libelle
        , amount
        , ref_operation
        , status
        , '.$import_id->getp("id").'
        , tp_third
        , tp_extra
        , f_id
        , tp_rec
        , tp_error_msg
        , is_checked
from importbank.temp_bank
where import_id=$1', [$item]);

            }
            $cn->commit();
        } catch (\Exception $e) {
            $cn->rollback();
            throw $e;
        }
    }

    /**
     * @brief Show detail of a imported file
     * @parameter $p_id is import.id
     */
    static function list_record($p_id)
    {
        global $cn,$g_dir_importbank;
        $filter = new \ISelect('fil_status');
        $filter->value = array(
            array('value' => 0, 'label' => _('Tous')),
            array('value' => 1, 'label' => _('Nouveau')),
            array('value' => 2, 'label' => _('Transfèré')),
            array('value' => 3, 'label' => _('Attente')),
            array('value' => 4, 'label' => _('Erreur')),
            array('value' => 5, 'label' => _('A Effacer'))
        );
        $filter->javascript = ' onchange="submit(this)"';

        $filter->selected = \HtmlInput::default_value('fil_status', 0, $_GET);
        $sql_filter = '';
        $sql_filter = Import_Bank::convert_status_sql($filter->selected);

        $array = $cn->get_array('select a.id as id,to_char(i_date,\'DD.MM.YYYY HH24:MI\') as i_date,
                format_name
       ,jrn_def_id
        ,a.i_format
				from importbank.import as a
				left join importbank.format_bank as b on (format_bank_id=b.id)
			    where a.id=$1', array($p_id));

        $ret = $cn->exec_sql(" SELECT id ,ref_operation,tp_date, amount,
				case when status='N' then 'Nouveau'
				when status='T' then 'Transfèré'
				when status='W' then 'Attente'
				when status='E' then 'ERREUR'
				when status='D' then 'A Effacer'
				end as f_status,
                                f_id,
                                tp_rec,
				status,
				libelle,
		       		tp_third, tp_extra,is_checked,
                                (select count(*) from importbank.duplicate_record where temp_bank_id = temp_bank.id) as
                                nb_duplicate,
                (select a.jrn_def_name from jrn_def a where a.jrn_def_id=temp_bank.jrn_def_id) jrn_def_name
			  FROM importbank.temp_bank
			  where import_id=$1 $sql_filter
			  order by tp_date,ref_operation,amount", array($p_id));
        $remove = false;

        // name of the ledger
        if (isset ($array[0]['jrn_def_id']) || $array[0]['i_format']==1) {
            $jrn_name = $cn->get_value('select jrn_def_name from jrn_def where  jrn_def_id=$1',
                array($array[0]['jrn_def_id']));
            $jrn_account = $cn->get_value("select ad_value from fiche_detail
						where ad_id=1 and f_id=(select jrn_Def_bank from jrn_def where jrn_def_id=$1) "
                , array($array[0]['jrn_def_id']));
        } elseif ( $array[0]['i_format']==2){
            $remove = false;
            $jrn_name = _("Fusion de plusieurs imports");
            $jrn_account = "";
        }else {
            $remove = true;
            $jrn_name = _("Format effacé");
            $jrn_account = "";
        }
        require_once $g_dir_importbank.'/include/template/show_list.php';
    }

    /**
     * @brief return the HTML style for the status
     * White : new
     * green : transfered
     * red  : error
     */
    static function color_status($id)
    {
        $style = "";
        $id = strtoupper($id);
        switch ($id) {
            case 'E':
                $style = "background-color:red;color:white";
                break;
            case 'W':
                $style = "background-color:orange;color:white";
                break;
            case 'T':
                $style = "background-color:darkgreen;color:white";
                break;
            case 'D':
                $style = "background-color:grey;color:red";
                break;
            case 'N':
                $style = "background-color:white;color:blue";
                break;
            default:
                return "$id";
        }
        $style = 'style="' . $style . '"';
        return $style;
    }

    /**
     * @brief delete the record marked as deleted
     * @param $p_array  array is normally the request
     */
    static function delete_record($p_array)
    {
        global $cn;
        $cn->exec_sql('delete from importbank.temp_bank where import_id=$1
		   and status=\'D\'', array($p_array['id']));
    }

    /**
     * @brief import row marked to transfer and from the specific import to
     * the database
     * @param $p_array
     */
    static function transfer_record($p_array)
    {
        global $cn;

        try {
            $cn->start();
            $import_sql=new Import_SQL($cn,$p_array['id']);

            /*
             * record each row
             */
            $sql = "select id from importbank.temp_bank where import_id=$1 and status='W'";

            $ResAll = $cn->exec_sql($sql, array($p_array['id']));
            $Max = \Database::num_row($ResAll);

            for ($i = 0; $i < $Max; $i++) {
                $val = \Database::fetch_array($ResAll, $i);

                $row = new Temp_Bank_Sql($cn, $val['id']);

                if ($row->f_id == null || $row->f_id == '') {
                    // error
                    self::transfert_error($row->id, 'Aucune fiche donnée');
                    continue;
                }

                // Retrieve the account thx the quick code
                $f = new \Fiche($cn, $row->f_id);
                $poste_comptable = $f->strAttribut(\ATTR_DEF_ACCOUNT);
                $quick_code = $f->strAttribut(\ATTR_DEF_QUICKCODE);

                // Vérification que le poste comptable trouvé existe
                if ($poste_comptable == \NOTFOUND || \noalyss_strlentrim($poste_comptable) == 0) {
                    // error
                    self::transfert_error($row->id,
                        _('Poste comptable de la  fiche est incorrecte'));
                    continue;
                }
                if (self::check_date($row->tp_date) == false) {
                    // error
                    self::transfert_error($row->id, _('Date hors des limites'));
                    continue;
                }

                // if double accounting
                if (strpos($poste_comptable, ',') != 0) {
                    list($poste_debit, $poste_credit) = explode(',', $poste_comptable);
                    $poste_comptable = ($row->amount > 0) ? $poste_debit : $poste_credit;
                }
                if ( $row->jrn_def_id =="") {
                    self::transfert_error($row->id, _("Aucun compte en banque"));
                    continue;
                }
                $err = self::is_closed($row->tp_date, $row->jrn_def_id);

                if ($err != '') {
                    self::transfert_error($row->id,
                        $err . _(' - Date hors des journaux'));
                    continue;
                }
                // Finances
                $fin_ledger = new \Acc_Ledger_Fin($cn, $row->jrn_def_id);
                $card_bank = $fin_ledger->get_bank();
                $quickcode_bank = $cn->get_value('select ad_value from fiche_detail where f_id=$1 and ad_id=$2',
                  array($card_bank, \ATTR_DEF_QUICKCODE));
                $account_bank = $cn->get_value('select ad_value from fiche_detail where f_id=$1 and ad_id=$2',
                  array($card_bank, \ATTR_DEF_ACCOUNT));
                $seq = $cn->get_next_seq('s_grpt');
                global $g_user;
                $p_user = $g_user->login;

                $acc_op = new \Acc_Operation($cn);
                $acc_op->amount = $row->amount;
                $acc_op->desc = "";
                $acc_op->type = "d";
                $acc_op->date = $row->tp_date;
                $acc_op->user = $p_user;
                $acc_op->poste = $account_bank;
                $acc_op->grpt = $seq;
                $acc_op->jrn = $row->jrn_def_id;
                $acc_op->periode = 0;
                $acc_op->f_id = $card_bank;
                $acc_op->qcode = $quickcode_bank;
                $acc_op->mt = microtime(true);
                $r = $acc_op->insert_jrnx();


                $acc_op->type = "c";
                $acc_op->poste = $poste_comptable;
                $acc_op->amount = $row->amount;
                $acc_op->f_id = $row->f_id;
                $acc_op->qcode = $quick_code;
                $j_jrnx_id = $acc_op->insert_jrnx();

                $acc_op->desc = trim($row->tp_third??"") . " " .trim( $row->libelle??"") . " " .trim( $row->tp_extra??"");
                $acc_op->desc=preg_replace('/\s\s+/',' ',$acc_op->desc);
                $jr_id = $acc_op->insert_jrn();

                $internal = $fin_ledger->compute_internal_code($seq);

                $Res = $cn->exec_sql("update jrn set jr_internal=$1 where jr_id = $2",
                    array($internal, $jr_id));

                $fin_ledger->insert_quant_fin($card_bank, $jr_id, $row->f_id,
                    $row->amount, $j_jrnx_id);

                // insert rapt
                if (\noalyss_trim($row->tp_rec) != '') {
                    $acc_reconc = new \Acc_Reconciliation($cn);
                    $acc_reconc->set_jr_id($jr_id);
                    $acc_reconc->insert($row->tp_rec);
                }

                $sql2 = "update importbank.temp_bank set status = 'T',tp_error_msg=null  where id=$1";
                $Res2 = $cn->exec_sql($sql2, array($row->id));
            }
        } catch (\Exception  $e) {
            $cn->rollback();
            echo '<span class="error">' .
                'Erreur dans ' . __FILE__ . ':' . __LINE__ .
                ' Message = ' . $e->getMessage() .
                '</span>';
        }

        $cn->commit();
    }

    /**
     * @brief Update the row with an error message, and change is status to E
     */
    static function transfert_error($id, $message)
    {
        global $cn;
        $cn->exec_sql('update importbank.temp_bank set status=$1,tp_error_msg=$2 where id=$3',
            array('E', $message, $id));
    }

    /**
     * @brief check if the date is outside the defined periode
     */
    static function check_date($p_date)
    {
        global $cn;
        $sql = "select count(*) from parm_periode where p_start <= to_date($1,'DD.MM.YYYY') and p_end >= to_date($1,'DD.MM.YYYY') ";
        $res = $cn->get_value($sql, array($p_date));
        if ($res == 0)
            return false;
        return true;
    }

    /**
     * @brief Check if the date is in a periode and if the ledger
     * is closed or not. it return a empty string if open
     */
    static function is_closed($p_date, $ledger_id)
    {
        global $cn;
        try {
            $periode = new \Periode($cn);
            $per = $periode->find_periode($p_date);
            $periode->set_ledger($ledger_id);
            $periode->set_periode($per);
            if ($periode->is_closed() == 1)
                return _("Période fermée");
            return "";
        } catch (\Exception  $e) {
            $err = $e->getMessage();
            return $err;
        }
    }

    /**
     * @brief Check that the legder has an card for the bank and this card must also
     * have a valid accounting
     * @param integer $p_ledger the ledger id (jrn_def.jrn_def_id)
     * @return 0 if success , otherwise 1
     */
    static function check_bank_account($p_ledger)
    {
        global $cn;
        $ledger = new \Acc_Ledger_Fin($cn, $p_ledger);
        // does ledger exist ?
        if ($ledger->id == -1 || $ledger->get_type() != 'FIN') {
            \alert(_('Journal financier mal configuré'));
            return;
        }

        // get card of ledger
        $bank = $ledger->get_bank();
        $bank_card = new \Fiche($cn);
        $bank_card->id = $bank;
        $bank_card->load();

        // get accounting 
        $bank_accounting = $bank_card->strAttribut(\ATTR_DEF_ACCOUNT);
        $exist = $cn->get_value('
                select count(*) from tmp_pcmn
                where 
                pcm_val = $1
        ', array($bank_accounting)
        );
        return $exist;
    }

    /**
     * @brief Do the same operation for all the selected records , the
     * parameters are found in $_REQUEST
     * @throws \Exception 
     */
    static function selected_action()
    {

        $id = \HtmlInput::default_value_request("id", 0);
        $action = \HtmlInput::default_value_request("select_action", 0);
        $cn = \Dossier::connect();
        if ($id == 0 || \isNumber($id) == 0 || $action == 0) {
            throw new \Exception (_("Donnée invalide"));
        }
        //-------------------
        // Possible actions
        //-------------------
        $same_tiers = 1;
        $remove_tiers = 2;
        $suppress_reconcile = 3;
        $accept_reconcile = 4;
        $delete_tiers = 5;
        $recup = 6;
        $clean_error = 7;
        switch ($action) {
            case $same_tiers:
                //-----------------------------------------------------------
                // Same tiers 
                //-----------------------------------------------------------
                $fiche_code = \HtmlInput::default_value_request("fiche1000", "");
                $fiche_code = trim($fiche_code);
                if ($fiche_code == "") {
                    throw new \Exception (_("Donnée invalide") . "\$fiche_code");
                }

                $fiche = new \Fiche($cn);
                $fiche->get_by_qcode($fiche_code, false);
                if ($fiche->id == 0) {
                    throw new \Exception (_("Fiche non trouvée"));
                }

                $cn->exec_sql("update importbank.temp_bank set f_id = $1 ,  "
                    . " status = 'W' , is_checked = 0"
                    . " where "
                    . " import_id = $2 and "
                    . " status in ('N','W','E','D') and"
                    . " is_checked = 1 "
                    , array($fiche->id, $id));

                break;

            case $remove_tiers :
                //-----------------------------------------------------------
                // Remove tiers from selected records
                //-----------------------------------------------------------
                echo "remove_tiers";
                $cn->exec_sql("update importbank.temp_bank set "
                    . " status = 'N' , is_checked = 0 , f_id = null"
                    . " where "
                    . " import_id = $1 and "
                    . " status <> 'T' and"
                    . " is_checked = 1 "
                    , array($id));
                break;
            case $delete_tiers :
                //-----------------------------------------------------------
                // Mark for deletion selected records
                //-----------------------------------------------------------
                $cn->exec_sql("update importbank.temp_bank set "
                    . " status = 'D' , is_checked = 0"
                    . " where "
                    . " import_id = $1 and "
                    . " status <> 'T' and"
                    . " is_checked = 1 "
                    , array($id));
                break;
            case $recup:
                //-----------------------------------------------------------
                // Remove the flag for deletion selected records, 
                // reset the status to new
                //-----------------------------------------------------------
                $cn->exec_sql("update importbank.temp_bank set "
                    . " status = 'N' , is_checked = 0"
                    . " where "
                    . " import_id = $1 and "
                    . " status = 'D' and"
                    . " is_checked = 1 "
                    , array($id));
                break;
            case $suppress_reconcile:
                //-----------------------------------------------------------
                // Deleted auto reconcile for selected
                //-----------------------------------------------------------
                $sql = "
                    delete 
                     from importbank.suggest_bank 
                    where 
                      temp_bank_id in (select id 
                                        from importbank.temp_bank  
                                        where 
                                        is_checked=1 and import_id=$1)";
                $cn->exec_sql($sql, array($id));
                $sql = " 
                    update importbank.temp_bank set is_checked=0 
                    where 
                    is_checked=1 and import_id=$1";
                $cn->exec_sql($sql, array($id));

                break;
            case $accept_reconcile:
                //-----------------------------------------------------------
                // Accept automatic reconcile for selected
                //-----------------------------------------------------------
                $sql = " 
                    update importbank.temp_bank set tp_rec = jr_id::text,
                    is_checked=0 ,
                    f_id=suggest_bank.f_id,
                    status='W'
                    from importbank.suggest_bank  
                    where temp_bank_id=temp_bank.id 
                    and temp_bank.import_id=$1
                    and temp_bank.is_checked=1
                    and temp_bank.id not in (select temp_bank_id from importbank.suggest_bank group by temp_bank_id having count(temp_bank_id) > 1)
                    ";
                $cn->exec_sql($sql, array($id));
                $sql = " 
                    update importbank.temp_bank set is_checked=0 
                    where 
                    is_checked=1 and import_id=$1";
                $cn->exec_sql($sql, array($id));
                break;
            case $clean_error:
                $sql = <<<EOF
update importbank.temp_bank set status='W',is_checked=0 where import_id=$1 and is_checked=1 and status='E'
EOF;
                $cn->exec_sql($sql, array($id));
                break;
            default:
                throw new \Exception (_("action impossible"));
                break;
        }
    }

    /**
     * @brief Try to find the concerned operation, fill the table suggest_bank.
     *
     * @param \type $p_id import.id
     */
    static function reconcile_auto($p_id)
    {
        $cn = \Dossier::connect();
        try {
            $cn->start();
            // clean importbank.suggest_bank
            $cn->exec_sql("delete 
                    from importbank.suggest_bank 
                    where 
                    temp_bank_id in (select temp_bank.id from importbank.temp_bank where import_id=$1)"
                , [$p_id]);

            // Find related info from jrn thanks the communication field
            $sql = "
                insert into importbank.suggest_bank (temp_bank_id,jr_id,f_id)
                select distinct tb.id, jrn.jr_id,jrnx.f_id 
                from 
                jrnx ,
                jrn ,
                importbank.temp_bank as tb ,
                jrn_info 
                where
                jrnx.j_grpt=jrn.jr_grpt_id
                and  j_date > tb.tp_date - interval '90 days'
                and j_date < tb.tp_date + interval '90 days'
                and jrn_info.jr_id = jrn.jr_id
                and tb.status = 'N'
                and tb.import_id=$1
                and jrnx.f_id is not null
                and ( (amount < 0 and j_debit = false ) or (amount > 0 and j_debit=true))
                and tb.id not in (select temp_bank_id from importbank.suggest_bank)
                and jrn_info.id_type in ('OTHER','BON_COMMANDE')
                and coalesce(jrn_info.ji_value,'') != ''
                and  
                 ( position ( lower(jrn_info.ji_value) in lower(tb.libelle)) > 0
                 or position ( lower(jrn_info.ji_value) in lower(tb.tp_extra)) > 0
                 )
            ";
            $cn->exec_sql($sql, array($p_id));

            // Find related info from jrn thanks amount and date
            $sql = "
                insert into importbank.suggest_bank (temp_bank_id,jr_id,f_id)
                select distinct tb.id, jr_id,jrnx.f_id 
                from 
                jrnx ,
                jrn ,
                importbank.temp_bank as tb
                where
                jrnx.j_grpt=jrn.jr_grpt_id
                and  j_date > tb.tp_date - interval '90 days'
                and j_date < tb.tp_date + interval '90 days'
                and tb.status = 'N'
                and tb.import_id=$1
                and abs(amount) = j_montant
                and ( (amount < 0 and j_debit = false ) or (amount > 0 and j_debit=true))
                and jrnx.f_id is not null
                and tb.id not in (select temp_bank_id from importbank.suggest_bank)
                and not exists (select jrn_rapt.jr_id from jrn_rapt 
                        where jrn_rapt.jr_id = jrn.jr_id 
                        or jrn_rapt.jra_concerned =jrn.jr_id)
                and not exists (select lc.j_id from letter_cred as lc where
                        lc.j_id=jrnx.j_id or lc.jl_id = jrnx.j_id)
                and not exists (select ld.j_id from letter_deb as ld where
                        ld.j_id=jrnx.j_id or ld.jl_id = jrnx.j_id);
            ";
            $cn->exec_sql($sql, array($p_id));
            $cn->commit();
        } catch (\Exception  $e) {
            \record_log("file:" . __FILE__ . " fn:" . __FUNCTION__ . " msg:" . $e->getMessage());
            \record_log($e->getTraceAsString());
            $cn->rollback();
        }
    }

    /**
     * Convert the status (0 to 5 to importbank.temp_bank.status which is
     * a letter (N New T Transfered W waiting E error D deleted)
     * @param \type $p_param
     * @return \sql string
     */
    static function convert_status_sql($p_param)
    {
        $sql_filter = "";
        switch ($p_param) {
            case 1:
                // new
                $sql_filter = " and status='N' ";
                break;
            case 2:
                // transfered
                $sql_filter = " and status='T'";
                break;
            case 3:
                // waiting to be transfered
                $sql_filter = " and status='W'";
                break;
            case 4:
                // Error
                $sql_filter = " and status='E'";
                break;
            case 5:
                // deleted
                $sql_filter = " and status='D'";
                break;
        }
        return $sql_filter;
    }

    /**
     * @brief find the duplicate into other loading
     *
     * @param int $p_id : id import
     */
    static function find_duplicate($p_id)
    {
        // find alread recorded
        $sql = "select
                tb1.import_id,
                tb2.id,
                tb1.id,
                10
              from importbank.temp_bank as tb1 
              , importbank.temp_bank as tb2 
              where
                tb2.amount=tb1.amount
                and to_char(tb1.tp_date,'YYYYMMDD')=to_char(tb1.tp_date,'YYYYMMDD')
                and tb1.jrn_def_id=tb2.jrn_def_id
                and tb1.libelle=tb2.libelle
                and tb1.tp_extra=tb2.tp_extra
                and tb1.id <> tb2.id
                and tb1.import_id = $1
                ";
        try {
            $cn = \Dossier::connect();
            $cn->start();
            $cn->exec_sql("delete from importbank.duplicate_record where import_id=$1 and temp_bank_id2 is not null", [$p_id]);
            $a_record = $cn->exec_sql(
                "insert into importbank.duplicate_record (import_id,temp_bank_id2,temp_bank_id,is_similar) " .
                $sql, [$p_id]);
            $cn->commit();
        } catch (\Exception  $ex) {
            \record_log("file:" . __FILE__ . " fn:" . __FUNCTION__ . " msg:" . $ex->getMessage());
            \record_log($ex->getTraceAsString());
            $cn->rollback();
        }


    }

    /**
     * Find among the recorded operation, the purpose is to avoid to
     * record twice the same
     *
     * @param int $p_id : id importbank.import
     */
    static function find_recorded($p_id)
    {
        // find alread recorded
        $sql = "select
                tb1.import_id,
                jr_id,
                tb1.id,
                case when trim(tb1.libelle) = trim(j1.jr_comment) then 10
                else 1
                end  as is_similar
              from importbank.temp_bank as tb1 
                   join jrn as j1 on (j1.jr_def_id=tb1.jrn_def_id)  
              where
                j1.jr_montant=abs(tb1.amount) 
                and to_char(tb1.tp_date,'YYYYMMDD')=to_char(j1.jr_date,'YYYYMMDD')
                and tb1.status not in ( 'T','D')
                and tb1.import_id=$1";
        try {
            $cn = \Dossier::connect();
            $cn->start();
            $cn->exec_sql("delete from importbank.duplicate_record where import_id=$1 and temp_bank_id2 is null", [$p_id]);
            $a_record = $cn->exec_sql(
                "insert into importbank.duplicate_record (import_id,jr_id,temp_bank_id,is_similar) " .
                $sql, [$p_id]);
            $cn->commit();
        } catch (\Exception  $ex) {
            \record_log("file:" . __FILE__ . " fn:" . __FUNCTION__ . " msg:" . $ex->getMessage());
            \record_log($ex->getTraceAsString());
            $cn->rollback();
        }

    }

    /**
     * Display box with info about duplicate
     * @param \type $temp_bank_id
     */
    static function display_recorded($temp_bank_id)
    {
        global $g_dir_importbank;
        try {
            // Find duplicate from importbank.duplicate_record
            $cn = \Dossier::connect();
            $a_duplicate = $cn->get_array(
                "select 
                        j1.jr_id,j1.jr_date , j1.jr_comment,j1.jr_pj ,
                        j1.jr_internal,
                        dr1.is_similar
                    from 
                    importbank.duplicate_record as dr1 
                    join jrn as j1 on (j1.jr_id=dr1.jr_id)
                    where 
                    dr1.temp_bank_id=$1
                    ", [$temp_bank_id]);

            require $g_dir_importbank.'/include/template/import_bank_display_recorded.php';

        } catch (\Exception  $ex) {
            \record_log("file:" . __FILE__ . " fn:" . __FUNCTION__ . " msg:" . $ex->getMessage());
            \record_log($ex->getTraceAsString());
            throw $ex;
        }


    }

    /**
     * Display box with info about duplicate
     * @param \type $temp_bank_id
     */
    static function display_duplicate($temp_bank_id)
    {
        global $g_dir_importbank;
        try {
            // Find duplicate from importbank.duplicate_record
            $cn = \Dossier::connect();
            $a_duplicate = $cn->get_array(
                "select 
                        tb1.import_id,
                        tb1.libelle,
                        tb1.amount,
                        status,
                        to_char(im1.i_date,'DD.MM.YY') as str_date,
                        (select min(tp_date) from importbank.temp_bank as tb2 where tb2.import_id=im1.id) as min_date,
                        (select max(tp_date) from importbank.temp_bank as tb3 where tb3.import_id=im1.id) as max_date
                    from 
                    importbank.duplicate_record as dr1 
                    join importbank.temp_bank as tb1 on (dr1.temp_bank_id2=tb1.id)
                    join importbank.import as im1 on (tb1.import_id=im1.id)
                    where 
                    dr1.temp_bank_id=$1
                    ", [$temp_bank_id]);

            require $g_dir_importbank.'/include/template/import_bank_display_duplicate.php';

        } catch (\Exception  $ex) {
            \record_log("file:" . __FILE__ . " fn:" . __FUNCTION__ . " msg:" . $ex->getMessage());
            \record_log($ex->getTraceAsString());
            throw $ex;
        }


    }

    /**
     * @brief Encode the string in unicode from $p_code
     * @param $p_string string to encode
     * @param $p_code 0 latin1 , 1 unicode
     * @returns \encoded string
     */
    static function convert_char($p_string, $p_code): string
    {
        $p_code = preg_replace('/[^[:print:]]/', '', $p_code);
        switch ($p_code) {
            case 0:
                $return = \mb_convert_encoding($p_string, 'UTF-8', 'ISO8859-1,CP1252');
                $return = iconv("UTF-8", "UTF-8//TRANSLIT", $return);
                return $return;
                break;
            case 1:
                $return = iconv("UTF-8", "UTF-8//IGNORE", $p_string);
                return $return;
                break;


        }
        throw new \Exception ("IB882. Character conversion failed");

    }

    /**
     * @brief build an ISelect with the ledger the connected user can handle
     * @return \ISelect with available ledgers named jrn_def
     */
    static function select_ledger()
    {
        global $g_user,$cn;
        $jrn_def = new \ISelect('jrn_def');
        $jrn_def->value = $cn->make_array('select jrn_def_id,jrn_def_name from jrn_def where ' . $g_user->get_ledger_sql('FIN', 3) . ' and jrn_enable=1 order by jrn_def_name');
        return $jrn_def;
    }

}
