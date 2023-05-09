<?php


$date_purchase=new IDate("p_purchase");
$date_purchase->id="p_purchase";

$date_start=new IDate("p_start_exercice");
$date_start->id="p_start_exercice";

$date_end=new IDate("p_end_exercice");
$date_end->id="p_end_exercice";



$date_purchase=new IDate("p_purchase");
$date_purchase->id="p_purchase";

$date_start=new IDate("p_start_exercice");
$date_start->id="p_start_exercice";

$date_end=new IDate("p_end_exercice");
$date_end->id="p_end_exercice";
?>
<div class="row">
    <div class="col">
        <?php echo _("Date achat");?>
    </div>
    <div class="col">
        <?php
        echo $date_purchase->input();
        ?>
    </div>
</div>

<div class="row">
    <div class="col">
        <?php
        echo _("Début d'exercice");?>
    </div>
    <div class="col">
        <?php
        echo $date_start->input();
        ?>
    </div>
</div>

<div class="row">
    <div class="col">
        <?php
      echo _("Fin d'exercice");?>
    </div>
    <div class="col">
        <?php
       echo $date_end->input();
        ?>
    </div>
</div>






<button class="button" onclick="amortz.compute_remaining_time();return false;"><?=_("Calcul jour et mois")?> </button>


<div id="info_prorata_div">
</div>