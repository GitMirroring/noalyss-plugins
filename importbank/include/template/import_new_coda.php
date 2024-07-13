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
