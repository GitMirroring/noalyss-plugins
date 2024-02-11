<?php
//This file is part of NOALYSS and is under GPL 
//see licence.txt

/**
 * @file
 * @brief display a declaration from history but you can't modify it
 */
require_once $g_listing_home.'/include/rapav_listing_compute.class.php';
global $cn,$http;
$id=$http->get("d_id","number");
echo '<div class="content">';
\Noalyss\Dbg::echo_file(__FILE__);
echo '<p>';
echo HtmlInput::button_action("Retour","$('declaration_list_div').show(); $('declaration_display_div').hide();",'rttop'.$id,'smallbutton');
echo '</p>';
$listing = new RAPAV_Listing_Compute();
$listing->load($id);
$listing->display(false);
//echo $listing->anchor_document();
echo '<hr>';
$listing->propose_CSV();
$listing->propose_send_mail();
$listing->propose_include_follow();
$listing->propose_download_all();
$listing->propose_attach_file();

echo HtmlInput::button_action("Retour","$('declaration_list_div').show(); $('declaration_display_div').hide();",'rt'.$id,'smallbutton');
echo '</div>';
echo create_script('sorttable.makeSortable($("_tb"))');