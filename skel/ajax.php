<?php
//This file is part of NOALYSS and is under GPL 
//see licence.txt

$http=new Http_Input();
try 
{
    $file=$http->request("act");
    $a_action=['info'];
    if ($file in_array ($a_action) ) 
    {
            require_once 'ajax_'.$file.'.php';   
            return;
    } else {
        throw new Exception (_("Action invalide") ) ;
        
    }
} catch (Exception $e) {
    record_log($e->getMessage());
    record_log($e->getTraceAsString());
    
}


?>
