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
/**
 * save data into db and display them before creating the XML
 */
global $cn;
require_once 'transform_sql.class.php';
require_once 'transform_representative.class.php';
require_once 'transform_declarant.class.php';
require_once 'transform_client.class.php';

$inputtype = HtmlInput::default_value_post('p_inputtype', null);
$year = HtmlInput::default_value_post('p_year', NULL);
$atva = HtmlInput::default_value_post('h_tva', null);
$compute_date = HtmlInput::default_value_post('p_compute_date', null);
$start_date = HtmlInput::default_value_post('p_start_date', null);
$end_date = HtmlInput::default_value_post('p_end_date', null);
$rejected = array();

// If inputtype is null not choice between file or compute
if ($inputtype == null)
{
    throw new Exception(_('Vous devez choisir par fichier ou par calcul'), 4);
}
if ($year == null)
{
    throw new Exception(_("Vous devez donner la période"), 6);
}

// if inputtype is by computing (=2) then year must existe as exercice 
// and tva_id must not be empty
if ($inputtype == 2)
{
    if ($start_date == null || isDate($start_date) == null)
    {
        throw new Exception(_('La date donnée est invalide'), 9);
    }
    if ($end_date == null || isDate($end_date) == null)
    {
        throw new Exception(_('La date donnée est invalide'), 9.1);
    }
    if ($atva == null)
    {
        throw new Exception(_('Vous devez choisir au moins un taux TVA'), 5);
    }

    if ($compute_date == null || isNumber($compute_date) == 0)
    {
        throw new Exception(_("Date de calcul incorrect"), 7);
    }
    if ($compute_date > 3000 && $compute_date < 1940)
    {
        throw new Exception(_("Date de calcul incorrect"), 8);
    }
    foreach ($atva as $tva)
    {
        if (isNumber($tva) == 0)
        {
            throw new Exception(_("ID Tva incorrect: [$tva]"), 5.1);
        }
    }
}
/**
 * Save a new request
 */
$request = new Transform_Request_SQL();
$request->r_type = 'intervat';
$request->r_start_date = $start_date;
$request->r_end_date = $end_date;
$request->insert();

$representative = new Transform_Representative();
$representative->data = new Intervat_Representative_SQL;
$representative->data->r_id = $request->r_id;
$representative->fromPost();
$representative->insert();

$declarant = new Transform_Declarant();
$declarant->data = new Intervat_Declarant_SQL;
$declarant->data->r_id = $request->r_id;
$declarant->fromPost();
$declarant->insert();

/* * ****************************************************************************
 * Save the file
 * ***************************************************************************** */
if ($inputtype == 1)
{
    if (count($_FILES) == 0)
        throw new Exception(_('Aucun fichier donné'), 1);

    $name = $_FILES['client_assujetti']['name'];
    $a_field=[';',','];
    $sep_field=$a_field[$_SESSION[SESSION_KEY.'csv_fieldsep']];

    $a_field=['.',','];
    $sep_dec=$a_field[$_SESSION[SESSION_KEY.'csv_decimal']];

    if (strlen($_FILES['client_assujetti']['tmp_name'][0]) != 0)
    {
        $new_name = tempnam($_ENV['TMP'], 'client_assujetti');
        if (!move_uploaded_file($_FILES['client_assujetti']['tmp_name'], $new_name))
        {
            throw new Exception(_('Impossible de sauver ce fichier'), 2);
        }
        $file = fopen($new_name, "r");
        $i = 0;
        $o_data = array();
        try
        {
            $cn->start();



            while ($data = fgetcsv($file, 0, $sep_field))
            {
                $i++;
                if (count($data) != 4 )
                {
                    $rejected[] = _('Ligne non importée') . join(' - ', $data);
                    continue;
                }
                /*
                 * insert into transform.intervat_client
                 */
                $data[2]=str_replace(",",".",$data[2]);
                $data[3]=str_replace(",",".",$data[3]);
                $o_data[$i] = new Transform_Client();
                $o_data[$i]->d_id = $declarant->data->d_id;
                $o_data[$i]->c_name = $data[0];
                $o_data[$i]->c_issuedby = "BE";
                $o_data[$i]->c_vatnumber = $data[1];
                if ( isNumber($data[2] ))
                    $o_data[$i]->c_amount_vat = number_format($data[2],2,$sep_dec,'');
                if ( isNumber($data[3] ))
                    $o_data[$i]->c_amount_novat = number_format($data[3],2,$sep_dec,'');
                $o_data[$i]->set_comment();
                $o_data[$i]->insert();
            }
            $cn->commit();
        } catch (Exception $ex)
        {
            $cn->rollback();
            throw new Exception(_('Ne peut pas ajouter ') . h($o_data[$i]->c_name) . '-' . h($o_data[$i]->c_vatnumber), 3);
        }
        $input_msg=_('Par fichier');
    }
}
//******************************************************************************
//----- Compute the data and insert them into the date
//******************************************************************************
if ($inputtype == 2)
{
    $ltva = "(" . implode(',', $atva) . ")";
    //------ Operation date ----------------
    if ($compute_date == 2)
    {
        $sql = "
      with  c as 
        (select qs_client,
         sum(qs_vat) as vat_amount,
         sum(qs_price) as amount 
         from quant_sold  
         join jrnx using (j_id)
         where 
         qs_vat_code in $ltva and
         j_date between to_date($1,'DD.MM.YYYY') and to_date($2,'DD.MM.YYYY')
        group by qs_client)
        ,f_name as 
        (select f_id,ad_value 
            from fiche_detail 
            where ad_id=1)  ,
        f_tvanum as 
        (select f_id,ad_value 
            from fiche_detail 
            where ad_id=13) 
select f_name.ad_value as name,
    f_tvanum.ad_value as tvanumb, 
   vat_amount,amount
from 
    c join f_name on (qs_client=f_name.f_id)
    join f_tvanum on (qs_client=f_tvanum.f_id);

    ";
        $input_msg=_('Par calcul : date opération');
    } elseif ($compute_date == 1) //------ Payment date ----------------
    {
        $input_msg=_('Par calcul : date paiement');
        $sql = "
        with  c as 
        (select qs_client,
            sum(qs_vat) as vat_amount,
            sum(qs_price) as amount 
        from 
            quant_sold join jrnx on (jrnx.j_id=quant_sold.j_id) 
        where 
        qs_vat_code in $ltva
        and j_grpt in (select jr_grpt_id 
                        from jrn 
                        where 
                        jr_date_paid between to_date($1,'DD.MM.YYYY') and to_date($2,'DD.MM.YYYY'))
         group by qs_client)
    ,f_name as 
    (select f_id,
        ad_value 
        from 
        fiche_detail 
        where 
        ad_id=1)  ,
    f_tvanum as 
    (select f_id,
        ad_value 
        from fiche_detail 
        where 
        ad_id=13) 
select f_name.ad_value as name,
      f_tvanum.ad_value as tvanumb, 
      vat_amount,amount
from 
 c join f_name on (qs_client=f_name.f_id)
   join f_tvanum on (qs_client=f_tvanum.f_id)
";
    }
    $a_listing = $cn->get_array($sql, array($start_date, $end_date));

    /**
     * Save data into Intervat_Client
     */
    $o_data = array();
    try
    {
        $cn->start();
        $nb = count($a_listing);
        for ($i = 0; $i < $nb; $i++)
        {
            /*
             * insert into transform.intervat_client
             */
            $o_data[$i] = new Transform_Client();
            $o_data[$i]->d_id = $declarant->data->d_id;
            $o_data[$i]->c_name = $a_listing[$i]['name'];
            $o_data[$i]->c_issuedby = "BE";
            $o_data[$i]->c_vatnumber = $a_listing[$i]['tvanumb'];
            $o_data[$i]->c_amount_vat = $a_listing[$i]['vat_amount'];
            $o_data[$i]->c_amount_novat = $a_listing[$i]['amount'];
            $o_data[$i]->set_comment();
            $o_data[$i]->insert();
        }
        $correct=new Transform_Client;

        $cn->commit();
    } catch (Exception $ex)
    {
        $cn->rollback();
        throw new Exception(_('Ne peut pas ajouter ') . h($o_data[$i]->c_name) . '-' . h($o_data[$i]->c_vatnumber), 3);
    }
}
$input_msg .= " ".sprintf(_('période %s entre [%s]  et [%s]'),$year,$start_date,$end_date);
?>
<h2> <?php echo _('Etape 2/3') ?></h2>
<h3><?php echo _('Mandataire'); ?></h3>
<?php
$representative->display();
?>
<h3><?php echo _('Déclarant'); ?></h3>
<?php
$declarant->display();
?>
<h3>
    <?php echo $input_msg;?>
</h3>
<p>
    <?php
    $a_listing = new Intervat_Client_SQL;
    $ret = $a_listing->seek(' where d_id = $1', array($declarant->data->d_id));
    require 'template/listing_client_display.php';
    ?>
    <?php
    if ($inputtype == 1) :
        ?>
<h3><?php echo _('Rejeté')?></h3>
    <ol>
        <?php
        for ($i = 0; $i < count($rejected); $i++):
            ?>        
            <li>
                <?php echo $rejected[$i]; ?>
            </li>
        <?php endfor; ?>
    </ol>
    <?php
endif;
?>

<form method="POST">
    <?php echo HtmlInput::hidden('r_id', $request->r_id); ?>
    <?php
    echo HtmlInput::request_to_hidden(array('gDossier', 'ac', 'plugin_code', 'sa'));
    echo HtmlInput::hidden('st_transf', 2);
    echo HtmlInput::submit('submit', 'Valider');
    ?>
</form>
