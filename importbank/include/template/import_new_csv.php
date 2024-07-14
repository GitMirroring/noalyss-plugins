<?php
//This file is part of NOALYSS and is under GPL 
//see licence.txt

// array of bank format
/**
 * @file
 * @brief show a list of existing bank format import , template for CSV
 */
$http=new \HttpInput();
?>
<h2>Etape 1 /4 : choix du format</h2>
<?php
$url = array(
    "gDossier" => \Dossier::id(),
    "plugin_code" => $http->request("plugin_code"),
    "ac" => $http->request("ac") ,
    "sc"=>"csv",
    "sb" => "select_form");
?>
<p class="text-muted" style="width:60%;margin-left: 20%"> choisissez un format CSV ou créez-en un nouveau pour importer vos opérations banquaires</p>
<p class="text-muted" style="width:60%;margin-left: 20%">
    Cliquer sur Aide pour accèder au manuel
</p>
<table class="vert_mtitle">
    <tr>
        <td class="first">
            <a href="?<?php echo http_build_query($url + array("format" => 0)) ?>">
                <?php echo _("Nouveau format"); ?>
            </a>
        </td>
    </tr>
    <?php $nb_format = count($a_format);
    for ($i = 0; $i < $nb_format; $i++): ?>
        <tr>
            <td>
                <a href="?<?php echo http_build_query($url + array("format" => $a_format[$i]['id'])) ?>">
                    <?php echo $a_format[$i]['format_name'] ?>
                </a>
            </td>
        </tr>

    <?php endfor; ?>
</table>

