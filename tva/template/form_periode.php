  <?php
//This file is part of NOALYSS and is under GPL 
//see licence.txt
?>
<div class="row m-0">

<div class="col-3 p-2">
<h3>
   <?php echo _('Période de la déclaration')?>

</h3>
<form class="print" method="GET">
<?php echo _('Année')?> <?php echo $str_year?><br/>
<?php echo $str_monthly?>   <?php echo _('Mois')?> : <?php echo $str_month?><br/>
<?php echo $str_quaterly?>   <?php echo _('Trimestre')?> : <?php echo $str_quater?><br/>
<?php echo $str_hidden?>
<?php
if (isset ($by_year) && $by_year == true ) :
?>
 <?php echo $str_byyear?> <?php echo _('Par année')?>
<?php
echo HtmlInput::request_to_hidden(array('ac'));
endif;
?>
<br>
<?php echo $str_submit?>
</form>

</div>

    <div class="col-3 p-2">
        <p class="notice">

        Avant de sauver cette déclaration , utilisez les balances , le récapitulatifs sur la TVA (P0TVA, P1TVA) , ...
        afin de corriger les montants si nécessaires.
        </p>
    </div>

</div>
