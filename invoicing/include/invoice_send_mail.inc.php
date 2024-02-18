<?php
/*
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
// Copyright (c) 2002 Author Dany De Bontridder dany@alchimerys.be

/**
 * @file
 * @brief 
 * @param email_from send of emails
 * @param email_subject subject of email
 * @param email_message text 
 * @param email_copy copy to sender
 * @param pdf convert to pdf
  @endnote
 */
require_once NOALYSS_INCLUDE.'/class/sendmail.class.php';
require_once NOALYSS_INCLUDE.'/class/follow_up.class.php';
require_once 'invoicing_recorded_message.class.php';
global $cn;

//----- Mail
$from = HtmlInput::default_value_post('email_from', 'null');
$subject = HtmlInput::default_value_post('email_subject', 'null');
$message = HtmlInput::default_value_post('email_message', 'null');
$copy = HtmlInput::default_value_post('email_copy', '-1');
$pdf = HtmlInput::default_value_post('pdf', 'null');

// -- save message
$save_message=HtmlInput::default_value_post("save_message", 0);

//-- Follow up
$ag_timestamp = HtmlInput::default_value_post('ag_timestamp', date('d.m.Y'));
$ag_title = HtmlInput::default_value_post('ag_title', $message);
$ag_remind_date=HtmlInput::default_value_post('ag_remind_date','');
$ag_dest=HtmlInput::default_value_post('ag_dest',1);

if (isDate($ag_timestamp) == null)
    $ag_timestamp = date('d.m.Y');

if (trim($ag_title) == "")
    $ag_title = $subject;

if (isDate($ag_remind_date) == null) {
    $ag_remind_date=null;
}


if ($from == "null")
{
    die(_("Désolé mais il faut donner l'email de celui qui envoie"));
}
if ($subject == "null")
{
    die(_("Le sujet est obligatoire"));
}

if ($message == "null")
{
    $message = $subject;
}
$feedback = array();
$dirname = tempnam($_ENV['TMP'], 'invoice');
unlink($dirname);
umask(0);
mkdir($dirname);

foreach ($_GET['sel_sale'] as $key => $value)
{
    $a_invoice = $cn->get_array("select jr_id,jr_pj_name,jr_pj,qs_client ,jr_pj_type
            from jrn join quant_sold on (jr_internal=qs_internal) 
            where jr_id = $1", array($value));
    $invoice = $a_invoice[0];
    $dest = new Fiche($cn, $invoice['qs_client']);
    $dest_mail = $dest->strAttribut(ATTR_DEF_EMAIL);
    $dest_name = $dest->strAttribut(ATTR_DEF_NAME);
    $dest_qcode = $dest->strAttribut(ATTR_DEF_QUICKCODE);

    /**
     * Something to send
     */
    if ($invoice['jr_pj_name'] != "" && $invoice['jr_pj'] != "" && $dest_mail != "" && $dest_mail != NOTFOUND)
    {
        $cn->start();
        // -- send mail --//
        
        $file = $dirname . '/' . $invoice['jr_pj_name'];
        $cn->lo_export($invoice['jr_pj'], $file);
        $cn->commit();
        $filetosend = $file;
        /*
         * convert to PDF
         */
        if (GENERATE_PDF != "YES" && $pdf != 'null')
        {
            $feedback[] ='I109 '. _('Pas de conversion en PDF disponible');
            continue;
        }
        if (GENERATE_PDF == 'YES' && $pdf == 'on')
        {
            $cn->start();
            // convert to PDF
            //rename $filetosend : remove accentuated letter
             ini_set('mbstring.substitute_character', "none");
            $file_rename= mb_convert_encoding($file, 'ASCII', 'UTF-8'); 
            $file=$file_rename;
            $cn->lo_export($invoice['jr_pj'], $file);
            $cn->commit();
            
            // remove extension
            $ext = strrpos($file, ".");
            $filetosend = substr($file, 0, $ext);
            $filetosend .=".pdf";

            passthru(OFFICE . escapeshellarg($file), $status);
            if ($status == 1)
            {
                $feedback[] = 'I125 '."Cannot convert to PDF , email not sent for " .
                        $dest_mail . " qcode = " . $dest_qcode . " name = " . $dest_name;
                continue;
            } elseif ( !file_exists($filetosend)) {
                $feedback[] = 'I129 '.sprintf(_(" PDF pour %s non généré "),$filetosend );
                continue;
            }
        }
        $sendmail = new Sendmail();
        $sendmail->set_from($from);
        $to = $dest_mail;

        if ($copy != '-1')
        {
            $dest_mail = $dest_mail . ',' . $from;
        }
        $sendmail->mailto($dest_mail);
        $sendmail->set_subject($subject);

        if (noalyss_strlentrim($message) == 0)
        {
            $message = $subject;
        }

        $sendmail->set_message($message);
        $ofile = new FileToSend($filetosend);
        $sendmail->add_file($ofile);
        try
        {
            $cn->start();
            $sendmail->compose();
            $sendmail->send();
            $feedback[] = _('Envoi facture ') . $invoice['jr_pj_name'] . _(' destinataire ') . $dest_qcode . " " . $dest_name . " " . $dest_mail;
            /**
             * Save into follow up
             */
            $action = new Follow_Up($cn);
            $a_follow['ag_dest'] = $ag_dest;
            $ag_comment ='<h3>'.  _("Envoi facture") ." ". _('date ').date("d/m/Y H:i")." " . $invoice['jr_pj_name'].
                    " "._(' à ').$dest_mail."</h3>".
                "\n".'<h4>'._('sujet'). " ".$subject.'</h4>'."\n".$message;
            $a_follow['ag_comment']="<pre> $ag_comment </pre>";
            $a_follow['ag_title']=$ag_title;
            $a_follow['ag_timestamp']=$ag_timestamp;
            $a_follow['ag_remind_date']=$ag_remind_date;
            $a_follow['dt_id']=HtmlInput::default_value_post('dt_id',-1);
            $action->fromArray($a_follow);

            $action->f_id_dest = $invoice['qs_client'];
            $action->qcode_dest = $dest_qcode;
            $_POST['nb_item'] = 0;
            $action->save();
            $action->operation = $value;
            $action->insert_operation();
            $cn->commit();
// return $fiche->strAttribut(ATTR_DEF_QUICKCODE) . ' inclus dans Suivi';
        } catch (Exception $e)
        {
            $cn->rollback();
            $feedback[] ='I181 '. _('Envoi echoué') . " " . $e->getMessage() . " $dest_qcode $dest_name $dest_mail ";
            if ( $e->getCode() == EMAIL_LIMIT) {
                $feedback[] = _("Limite email que vous pouvez envoyer est atteinte, contactez votre administrateur");
            } else {
                $feedback[] = $e->getMessage();
                record_log($e->getMessage()." ".$e->getTraceAsString());
            }
            
        }
        try
        {
            /**
             * Save generated document in follow-up
             * 
             */
            $cn->start();
            $document=new Document($cn);
            $document->ag_id=$action->ag_id;
            $document->d_filename=basename($file);
            $document->d_number=1;
            $document->d_description=$file;
            $document->d_mimetype=$invoice['jr_pj_type'];
            $document->d_lob=$cn->lo_import($file);
            if ( $document->d_lob == false )
            {
                echo "ne peut pas importer [$file]";
                $cn->rollback();
                return 1;
            }

            $sql="insert into document(ag_id,d_lob,d_number,d_filename,d_mimetype)
             values ($1,$2,$3,$4,$5)";

            $cn->exec_sql($sql,      array($document->ag_id,
                                             $document->d_lob,
                                             $document->d_number,
                                             $document->d_filename,
                                             $document->d_mimetype));
            $cn->commit();
            
            /*
             * Save also PDF if any
             */
            if ( file_exists($filetosend)) {
                $cn->start();
                $document=new Document($cn);
                $document->ag_id=$action->ag_id;
                $document->d_filename=basename($filetosend);
                $document->d_number=1;
                $document->d_description=$filetosend;
                $document->d_mimetype="application/pdf";
                $document->d_lob=$cn->lo_import($filetosend);
                if ( $document->d_lob == false )
                {
                    echo "ne peut pas importer [$filetosend]";
                    return 1;
                }

                $sql="insert into document(ag_id,d_lob,d_number,d_filename,d_mimetype)
                 values ($1,$2,$3,$4,$5)";

                $cn->exec_sql($sql,      array($document->ag_id,
                                                 $document->d_lob,
                                                 $document->d_number,
                                                 $document->d_filename,
                                                 $document->d_mimetype));
                $cn->commit();

            }
        }
        catch (Exception $exc)
        {
            $feedback[] = 'I248 '._('echec chargement fichier') . " $document->d_filename " . $exc->getMessage() ;
            error_log($exc->getTraceAsString());
            error_log($exc->getMessage());
        }
    } else if ($invoice['jr_pj_name'] == "" || $invoice['jr_pj'] == "")
    {
        $feedback[] ='I254 '. _('Aucune pièce à envoyer') . " $dest_qcode $dest_name $dest_mail";
    } else if ($dest_mail == "" || $dest_mail == NOTFOUND)
    {
        $feedback[] ='I57 '. _('Aucune adresse email trouvée') . " $dest_qcode $dest_name $dest_mail";
    }
}
$cn->commit();
if ( $save_message == 1) {
    $recorder_message=new Invoicing_Recorded_Message($cn);
    $recorder_message->add_message($from,$subject,$message);
}
?>
<ol>
    <?php foreach ($feedback as $line): ?>

        <li>
            <?php echo $line; ?>
        </li>
    <?php endforeach; ?>
</ol>


