<?php
/**
 * @file
 
 @brief delete an asset
 */
require 'amortissement_sql.class.php';

$http=new \HttpInput();
$domid_dg=$http->request("t");
echo HtmlInput::title_box('Bien à amortir',$domid_dg);
$amrt=new Amortissement_Sql($cn,$http->get("a_id","number"));
$amrt->load();
$fiche = new Fiche($cn,$amrt->f_id);

echo '<h2 class="notice">'._('Effacé').'</h2>';
echo $fiche->getName()." ".$fiche->get_quick_code();
$amrt->delete();
echo '<p style="text-align:center">';
echo HtmlInput::button_close($domid_dg);
echo '</p>';