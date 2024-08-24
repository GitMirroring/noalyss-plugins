<?php
//This file is part of NOALYSS and is under GPL 
//see licence.txt

// array of bank format
/**
 * @file
 * @brief show a list of existing bank format import , template for CSV
 */
\Noalyss\Dbg::echo_file(__FILE__);
$http=new \HttpInput();
?>
<h2>Chargement du fichier</h2>
<?php
$url = array(
    "gDossier" => \Dossier::id(),
    "plugin_code" => $http->request("plugin_code"),
    "ac" => $http->request("ac") ,
    "sc"=>"coda",
    "sb" => "upload_file");
?>
<p class="text-muted" style="width:60%;margin-left: 20%">
Introduisez ici un ou plusieurs fichiers en format CODA, non compressé ou compressé  avec zip.
</p>
<p class="text-muted" style="width:60%;margin-left: 20%">
Ces fichiers ne devront concerner qu'un seul compte en banque.
</p>
<p class="text-muted" style="width:60%;margin-left: 20%">
    Cliquer sur Aide pour accèder au manuel
</p>
<FORM METHOD="POST" ENCTYPE="multipart/form-data">
    <?php
    echo \HtmlInput::hidden("MAX_FILE_SIZE", MAX_FILE_SIZE);

    foreach ($url as $name=>$value) :
        echo \HtmlInput::hidden($name, $value);
    endforeach;
    $file=new \IFile("coda_file");
    $file->setAlertOnSize(true);
    echo $file->input();
    ?>
<?php
echo \HtmlInput::submit("upload",_('Chargement'));
?>

</FORM>
