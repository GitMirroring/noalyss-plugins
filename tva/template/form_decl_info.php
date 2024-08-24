<?php
//This file is part of NOALYSS and is under GPL 
//see licence.txt
?>
<h1 class="title">Cadre I : renseignements généraux</h1>

<table>
<tr>
<td>Année</td><td> <?php echo $ianne?></td>
</tr>
<?php if (isset ($str_date)) :?>
<tr>
<td>Date </td><td><?php echo $str_date?></td>
</tr>
<tr>
<td>Période début </td><td><?php echo $str_start?></td>
</tr>
<tr>
<td>Période fin </td><td><?php echo $str_end?></td>
</tr>
<?php 
endif;
?>


</table>
