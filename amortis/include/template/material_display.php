<?php
/*
 * Copyright 2010 De Bontridder Dany <dany@alchimerys.be>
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

\Noalyss\Dbg::echo_file(__FILE__);
?>
<h2 class="info">Détail de matériel</h2>
<span style="text-align:center;display:block;font-size:2em" id="p_card_label"  ><?php echo  $card->strAttribut(ATTR_DEF_NAME)?></span>
<table>
<tr>
	<td>Fiche</td>
	<td><?php echo $card->strAttribut(ATTR_DEF_QUICKCODE)?></td>
</tr>

<tr>
	<td>Date d'acquisition</td>
	<td><?php echo $p_date?></td>
</tr>

<tr>
	<td>Montant à amortir</td>
	<td><?php echo $p_amount?></td>
</tr>

<tr>
	<td>Année comptable d'achat</td>
	<td> <?php echo $p_year;?></td>
</tr>

<tr id="deb_use_account_tr_id">
	<td>Poste de charge dotations amortissement (débit)</td>
	<td><?php echo $p_deb?></td>
	<td><?php echo $deb_span?></td>
</tr>
<tr id="cred_use_account_tr_id">
	<td>Poste amortissement en contrepartie</td>
	<td><?php echo $p_cred;?></td>
	<td><?php echo $cred_span;?></td>
</tr>
<tr id="deb_use_card_tr_id">
	<td>Fiche de charge pour amortissement (déb) </td>
	<td><?php echo $p_card_deb->input()?><?php echo $p_card_deb->search()?></td>
</tr>
<tr id="cred_use_card_tr_id">
	<td>Fiche amortissement en contrepartie</td>
	<td><?php echo $p_card_cred->input();?><?php echo $p_card_cred->search()?></td>
</tr><tr>
        <td>Nombre d'années amortissement (non modifiable)</td>
        <td><?php echo $p_number?></td>
    </tr>
</tr><tr>
        <td>Prorata</td>
        <td><?php echo $amort->a_prorata,"/",$amort->a_fraction_prorata?></td>
    </tr>
</tr>
    <tr>
        <td>Date cession</td>
        <td><?php echo $amort->a_sale_date?></td>
    </tr>
    <tr>
        <td>Prix cession</td>
        <td><?php echo $amort->a_sale_price?></td>
    </tr>
</table>
<?php
    if ( $p_number == 0 ) :
        echo "Date ".date ('d.m.Y');
        echo HtmlInput::print_window();
        return;
    endif;
?>    
<fieldset><legend>Annuités</legend>
<table class="result">
<th>Année</th>
<th>Montant</th>
<th style="text-align:right" >Amortissement acté</th>
<th style="text-align:center">Pièce </th>
<th>n°  interne</th>


<th>Pourcent</th>

<?php 
bcscale(2);
$annuite=0;
$done=0;
for ($i=0;$i<count($array);$i++):
?>
<tr>
	<td>
	  <?php echo $array[$i]->ad_year?>
	</td>
	<td>
	<?php 
	echo nbm($array[$i]->ad_amount);
        ?>

</td>
	<?php 
	$annuite=bcadd($annuite,$array[$i]->ad_amount);

	$x=$cn->get_array('select ha_id,h_pj,jr_internal,h_amount from amortissement.amortissement_histo where a_id=$1 and h_year=$2',
	                   array($amort->a_id,$array[$i]->ad_year));
	if ( count ($x) == 1)
	{
	$done=bcadd($done,$x[0]['h_amount']);

	echo td(nbm($x[0]['h_amount']),' class="num"');

	echo td($x[0]['h_pj'],' style="text-align:center"');

	if ( $x[0]['jr_internal'] != '' ) {
	$jr_id=$cn->get_value('select jr_id from jrn where jr_internal=$1',array($x[0]['jr_internal']));
	echo td(HtmlInput::detail_op($jr_id,$x[0]['jr_internal']));
	} else {
	echo td();
	}
	}
	// echo td(nbm($array[$i]->ad_percentage).'%');
    if ( $p_amount != 0 ) {
        bcscale(4);
        $percentage=bcdiv($array[$i]->ad_amount*100,$p_amount,2);
        echo td($percentage." %");
    } else {
        echo td();
    }
	?>
</tr>


<?php 
endfor;
?>
</table>
<span style="font-size:120%;font-weight:bold;font-family:arial;font-style:italic;margin-right:10%">Total = <?php echo nbm($annuite)?></span>
<span style="font-size:120%;font-weight:bold;font-family:arial;font-style:italic;margin-right:10%">Amorti = <?php echo nbm($done)?></span>
<span style="font-size:120%;font-weight:bold;font-family:arial;font-style:italic;margin-right:10%">Reste = <?php echo nbm($p_amount-$done)?></span>

<?php 
if ( $annuite !=  $p_amount)
 {
 	echo '<h2 class="error">Différence entre le montant à amortir et le montant amorti =';
	echo nbm($annuite - $p_amount);
	echo '<h2>';
 }
 ?>
</fieldset>
<?php echo "Date ".date ('d.m.Y');?>
<p></p>
<?php echo HtmlInput::print_window()?>

