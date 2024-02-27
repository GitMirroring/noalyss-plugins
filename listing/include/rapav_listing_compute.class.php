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

/**
 * Description of class_rapav_listing_compute
 *
 * @author dany
 */
require_once 'rapav_listing.class.php';
require_once 'rapav_listing_formula.class.php';
require_once 'rapport_avance_sql.class.php';
require_once 'rapav_listing_compute_fiche.class.php';

class RAPAV_Listing_Compute
{

    /**
     * < Data point to RAPAV_Listing_Compute_SQL
     */
    var $data;
    /**
     * < Data point to RAPAV_Listing
     */
    var $listing;

    /**
     * Type of operation
     *    - 0 all operations
     *    - 1 only paid operations
     *    - 2 only UNpaid operations
     */
    static $max_email_size="2000000";

    private $type_operation;

    function __construct()
    {
        $this->data = new RAPAV_Listing_Compute_SQL();
        $this->listing=new RAPAV_Listing();
    }
    function set_comment($p_comment)
    {
        $comment=strip_tags($p_comment);
        $this->data->l_description=$p_comment;
        $this->data->update();
        
    }
    function load($p_id)
    {
        $this->data->lc_id=$p_id;
        $this->data->load();
        $this->load_listing($this->data->l_id);
    }
    private function load_listing($p_id)
    {
        $this->listing->data->l_id=$p_id;
        $this->listing->data->load();
    }
    /**
     * Compute all the values and save them in the table rapav_listing_compute
     * @param RAPAV_Listing $rapav_listing
     * @param type $p_date_start
     * @param type $p_date_end
     */
    function compute(RAPAV_Listing &$rapav_listing, $p_date_start, $p_date_end)
    {
        global $cn;
        try
        {
            // save an object Listing_Compute with the flag to_keep to N
            $this->data->l_name=$rapav_listing->data->l_name;
            $this->data->l_start = $p_date_start;
            $this->data->l_end = $p_date_end;
            $this->data->l_keep = 'N';
            $this->data->l_id = $rapav_listing->data->l_id;
            $this->data->insert();
            $this->listing=clone $rapav_listing;

            // retrieve all the code from $rapav_listing
            $rapav_listing->load_detail();
            $a_code = $rapav_listing->a_detail;

            // for each code, compute the value must end with the rapav_listing_compute objects
            $nb = count($a_code);

            // ------------------------------------------------------
            // For each card
            $fiche_def = new Fiche_Def($cn);
            $fiche_def->id = $rapav_listing->data->getp('fiche_def_id');
            $a_fiche = $fiche_def->get_by_type();
            $nb_fiche = count($a_fiche);
            for ($e = 0; $e < $nb_fiche; $e++)
            {
                /*
                 * save a listing_compute_fiche
                 */
                $fiche = new RAPAV_Listing_Compute_Fiche_SQL();
                $fiche->f_id = $a_fiche[$e]['f_id'];
                $this->lc_id = $this->data->lc_id;
                $fiche->insert();

                $a_later = array();
                for ($i = 0; $i < $nb; $i++)
                {
                    //Compute if an object either Rapav_Formula_Account, Rapav_Formula_Attribute,
                    // Rapav_Formula_Compute or Rapav_Formula_Formula,
                    unset($compute);
                    $compute = RAPAV_Listing_Formula::make_object($a_code[$i]->Param);
                    $compute->fiche = $fiche;

                    if ($compute->sig == 'COMP')
                    {
                        tracedebug ("compute",$compute,"#1. compute object to compute later");
                        $a_later[] = clone $compute;
                    } else
                    {
                        $compute->set_listing_compute($this->data->lc_id);
                        $compute->filter_operation($this->type_operation);


                        //compute
                        $compute->compute($p_date_start, $p_date_end);
                        // save computed
                        $compute->save_computed();
                    }
                }
                $nb_later = count($a_later);

                /**
                 * for Listing_Formula_compute
                 */
                for ($i = 0; $i < $nb_later; $i++)
                {
                    tracedebug ("compute",$a_later[$i],"#2. object to compute ".$i);
                    $a_later[$i]->set_listing_compute($this->data->lc_id);
                    $a_later[$i]->compute($p_date_start, $p_date_end);
                    tracedebug ("compute",$a_later[$i],"#3. result compute before saving ".$i);
                    $a_later[$i]->save_computed();
                }
            }
        } catch (Exception $e)
        {
            $cn->rollback();
            throw $e;
        }
        $cn->commit();
    }

    /**
     * Filter the operations
     *    - 0 all operations
     *    - 1 only paid operations - only VEN & ACH
     *    - 2 only UNpaid operations - only VEN & ACH
     * @param $p_type
     */
    function filter_operation($p_type)
    {
        $this->type_operation = $p_type;
    }
    /**
     * Display the result of the computing, no card are deleted for the moment
     * @param $with_sel true display the checkbox, false don't
     * @param $form_name Name of the form (to compute it id)
     * @global type $cn
     */
    function display($with_sel,$form_name="")
    {
        global $cn;
        $http=new HttpInput();
        echo "<h1>{$this->data->l_name} </h1> <h2> Du  {$this->data->l_start} au {$this->data->l_end}</h2>";
        $ofiche=new RAPAV_Listing_Compute_Fiche_SQL();
        $r_fiche=$ofiche->seek (" where lc_id = $1",array($this->data->lc_id));
        $nb_fiche=Database::num_row($r_fiche);
        $comment=new ITextarea('description_listing');
        $script=sprintf("modify_listing_description('%s','%s','%s','%s')",
                $http->request('plugin_code'),
                $http->request('ac'),
                $http->request('gDossier'),
                $this->data->lc_id
                );
        echo '<span id="description_flag"></span>';
        echo '<textarea label="Description" style="width:75%;height:4em"  class="input_text" name="description" id="description">'.h($this->data->l_description).'</textarea>';
        if (! $with_sel ) 
            echo HtmlInput::button_action(_('Modifie description'), $script , 'modify_listing_description','tinybutton');
        echo '<p></p>';
        /* For each card */
        for ($i = 0;$i < $nb_fiche;$i++)
        {
            $fiche=$ofiche->next($r_fiche,$i);
            
            $odetail=new RAPAV_Listing_Compute_Detail_SQL();
            $r_detail=$odetail->seek(" where lf_id=$1 order by lc_order",array($fiche->lf_id));
            $nb_detail=Database::num_row($r_detail);
            // table header
            if ($nb_detail > 0 && $i == 0)
            {
                $col=array();
                for ($e=0;$e<$nb_detail;$e++)
                {
                    $col[]=$e;
                }
                $col_range=implode(",",$col);
                echo '<span class="noprint">';
                echo _("Cherche")." ".HtmlInput::filter_table($form_name."_tb", $col_range, 1);
                echo '</span>';
                echo '<table id="'.$form_name.'_tb" style="min-width:100%" class="sortable">';
                echo '<tr>';
                if ( $with_sel ) {
                    echo '<TH sorttable_customkey="1" ><INPUT TYPE="CHECKBOX" onclick="toggle_checkbox(\''.$form_name.'\')">'.Icon_Action::infobulle(17).'</TH>';
                }
                for ($e=0;$e<$nb_detail;$e++)
                {
                    $detail=$odetail->next($r_detail,$e);
                    if ( $detail->ld_value_numeric !== null )
                        echo th( $detail->lc_code,' style="text-align:right"');
                    else
                        echo th( $detail->lc_code,' style="text-align:center"');
                }
                echo th("Fichier");
                if ( GENERATE_PDF == 'YES')
                {
                    echo th('PDF');
                }
                echo '</tr>';
            }
            /** for each detail */
            $class=($i%2==0)?' class="even" ':'class="odd" ';
            echo '<tr '.$class.'>';
            for ($e=0;$e <$nb_detail;$e++)
            {
                $detail=$odetail->next($r_detail,$e);
                if ($e==0 && $with_sel)
                {
                     $check_box=new ICheckBox("selected_card[]", $fiche->lf_id);
                     echo td($check_box->input(),' sorttable_customkey="1" ');
                }
                echo (($detail->ld_value_numeric !== null)?td(nbm($detail->ld_value_numeric),' sorttable_customkey="'.$detail->ld_value_numeric.'"'.' class="num"'):"");
                echo (($detail->ld_value_text !== null)?td($detail->ld_value_text):"");
                echo (($detail->ld_value_date!== null)?td($detail->ld_value_date,' sorttable_customkey="'.$detail->ld_value_date.'"'):"");
                if (
                       $detail->ld_value_numeric === null 
                    && $detail->ld_value_text === null 
                    && $detail->ld_value_date === null )
                    echo '<td></td>';
            }
            if ( $fiche->lf_filename != "")
            {
                $arg=array("gDossier"=>Dossier::id(),
                    "plugin_code"=>$http->request('plugin_code'),
                    "ac"=>$http->request('ac'),
                    'act'=>'show_file',
                    'lf_id'=>$fiche->lf_id);
                $href=  "extension.raw.php?".http_build_query($arg);
                echo td('<a href="'.$href.'">'.$fiche->lf_filename);
            }
            else 
            { 
                echo td();
            }
            if ( $fiche->lf_pdf != "")
            {
                $arg=array("gDossier"=>Dossier::id(),
                    "plugin_code"=>$http->request('plugin_code'),
                    "ac"=>$http->request('ac'),
                    'act'=>'show_pdf',
                    'lf_id'=>$fiche->lf_id);
                $href=  "extension.raw.php?".http_build_query($arg);
                echo td('<a href="'.$href.'">'.$fiche->lf_pdf_filename);
            }
            else 
            { 
                echo td();
            }

            echo '</tr>';
        }
        echo '</table>';
    }
    /**
     * Set the flag to keep to Y
     * @param $p_id lc_id of the RAPAV_Listing_Compute to keep
     */
    function keep($p_id)
    {
        $this->data->lc_id=$p_id;
        $this->data->load();
        $this->data->l_keep='Y';
        $this->data->save();
    }
    /**
     * Return true or false if the corresponding RAPAV_Listing has a document
     * @return true if RAPAV_Listing has a template otherwise false
     */
    function has_template()
    {
        if ($this->listing->data->l_filename != "") 
            {
                return true;
            }
            else 
            {
                return false;
            }
    }
    /**
     * Save the card selected, they are in an array with the idx selected_fiche
     * @param $p_array array 
     */
    function save_selected($p_array)
    {
        global $cn;
        if (count($p_array)==0)
                return;
        $to_keep=implode(',',$p_array);
        $to_keep=sql_string($to_keep);
        $cn->exec_sql(" delete from rapport_advanced.listing_compute_fiche
            where lf_id not in ($to_keep) and lc_id=$1",array($this->data->lc_id));
    }
    function generate($p_id)
    {
        global $cn;
        $ofiche=new RAPAV_Listing_Compute_Fiche();
        $r_fiche=$ofiche->seek (" where lc_id = $1",array($this->data->lc_id));
        $nb_fiche=Database::num_row($r_fiche);
        if (isNumber($p_id)==0) {$p_id=0;}
        /* For each card */
        for ($i = 0;$i < $nb_fiche;$i++)
        {
            $fiche=$ofiche->next($r_fiche,$i);
            $fiche->set_listing_compute($this);
            $fiche->set_number($p_id);
            $p_id++;
            $fiche->generate_document();
        }
    }

    /**
     * @brief send email to all the card
     * @param $p_from
     * @param $p_subject
     * @param $p_message
     * @param $p_attach
     * @param $p_copy
     * @param $pa_attached_file
     * @return array
     */
    function send_mail($p_from,$p_subject,$p_message,$p_attach,$p_copy,$pa_attached_file)
    {
        global $cn;
        $ofiche=new RAPAV_Listing_Compute_Fiche();
        $r_fiche=$ofiche->seek (" where lc_id = $1",array($this->data->lc_id));
        $nb_fiche=Database::num_row($r_fiche);
        $a_result=array();
        /* For each card */
        for ($i = 0;$i < $nb_fiche;$i++)
        {
            $fiche=$ofiche->next($r_fiche,$i);
            $a_result[]=$fiche->send_mail($p_from,$p_subject,$p_message,$p_attach,$p_copy,$pa_attached_file);
        }
        return $a_result;
    }
    function create_pdf()
    {
        global $cn;
        $ofiche=new RAPAV_Listing_Compute_Fiche();
        $r_fiche=$ofiche->seek (" where lc_id = $1",array($this->data->lc_id));
        $nb_fiche=Database::num_row($r_fiche);
        /* For each card */
        for ($i = 0;$i < $nb_fiche;$i++)
        {
            $fiche=$ofiche->next($r_fiche,$i);
            $file=$fiche->create_pdf();
        }
    }
    /**
     * @brief display a form to generate CSV
     */
    function propose_CSV()
    {
        echo '<form method="GET" action="extension.raw.php" class="noprint" style="display:inline">';
        echo HtmlInput::array_to_hidden(array('ac','gDossier','plugin_code','sa'), $_REQUEST);
        echo HtmlInput::hidden('lc_id',$this->data->lc_id);
        echo HtmlInput::hidden('act','export_listing_csv');
        echo HtmlInput::submit("export_listing", "Export CSV","","smallbutton");
        echo '</form>';
    }
    /**
     * @brief display a form to generate document
     */

    function propose_generate()
    {
        echo '<form method="GET" action="do.php" class="noprint" style="display:inline" onsubmit="waiting_box();return true;">';
        $num=new IText('numerotation');
        echo "Numéro de document ".$num->input();
        echo HtmlInput::array_to_hidden(array('ac','gDossier','plugin_code','sa'), $_REQUEST);
        echo HtmlInput::hidden('lc_id',$this->data->lc_id);
        echo HtmlInput::submit("generate_document", "Génération des documents","","smallbutton");
        echo '</form>';
        
    }
    /**
     * @brief display a button to go to next screen
     */
    function propose_next()
    {
        echo '<form method="GET" action="do.php" class="noprint" style="display:inline">';
        echo HtmlInput::array_to_hidden(array('ac','gDossier','plugin_code','sa'), $_REQUEST);
        echo HtmlInput::hidden('lc_id',$this->data->lc_id);
        echo HtmlInput::submit("generate_document", "Suivant","","smallbutton");
        echo '</form>';
        
    }
    /**
     * @brief export to CSV
     */
    function to_csv()
    {
        $title = mb_strtolower($this->listing->data->l_name, 'UTF-8');
        $title = noalyss_str_replace(array('/', '*', '<', '>', '*', '.', '+', ':', '?', '!', " ", ";"), "_", $title);

        $out = fopen("php://output", "w");
        header('Pragma: public');
        header('Content-type: application/csv');
        header('Content-Disposition: attachment;filename="' . $title . '.csv"', FALSE);
        $ofiche=new RAPAV_Listing_Compute_Fiche_SQL();
        $r_fiche=$ofiche->seek (" where lc_id = $1",array($this->data->lc_id));
        $nb_fiche=Database::num_row($r_fiche);

        /* For each card */
        for ($i = 0;$i < $nb_fiche;$i++)
        {
            $fiche=$ofiche->next($r_fiche,$i);
            
            $odetail=new RAPAV_Listing_Compute_Detail_SQL();
            $r_detail=$odetail->seek(" where lf_id=$1 order by lc_order",array($fiche->lf_id));
            $nb_detail=Database::num_row($r_detail);
            // table header
            if ($nb_detail > 0 && $i == 0)
            {
                $col=array();
                for ($e=0;$e<$nb_detail;$e++)
                {
                    $detail=$odetail->next($r_detail,$e);
                    $col[]=$detail->lc_code;
                }
                fputcsv($out, $col, ";", '"');
            }
            /** for each detail */
            $det_csv=array();
            for ($e=0;$e <$nb_detail;$e++)
            {
                $detail=$odetail->next($r_detail,$e);
                $value= (($detail->ld_value_numeric !== null)?nb($detail->ld_value_numeric):"");
                $value.=(($detail->ld_value_text !== null)?$detail->ld_value_text:"");
                $value.=(($detail->ld_value_date!== null)?$detail->ld_value_date:"");
                $det_csv[]=$value;
            }
            fputcsv($out, $det_csv, ';', '"');
        }
        
    }

    /**
     * @brief create an iframe and call a procedure to have a form
     * @param $file_id , the bucket id
     * @param $listing_id the listing
     * @return void
     */
    static function file_upload($file_id,$listing_id)
    {
        global $g_dossier,$g_access,$g_plugin_code;

        $url="ajax.php?".http_build_query(array("ac"=>$g_access,"plugin_code"=>$g_plugin_code,"gDossier"=>$g_dossier,"file_id"=>$file_id,"act"=>"upload_file","listing_id"=>$listing_id));
        $file_title=_("Fichiers");
        echo <<<EOF

<h2>$file_title</h2>
<iframe class="myfieldset" style="border:0px;width: 100%;height: 20rem" src="$url" title="upload_file">
</iframe>

EOF;
    }

    function propose_send_mail()
    {
        
        echo '<form method="GET" action="ajax.php" id="parameter_send_mail_frm" onsubmit="parameter_send_mail();return false;" class="noprint" style="display:inline">';
        echo HtmlInput::array_to_hidden(array('ac','gDossier','plugin_code','sa'), $_REQUEST);
        echo HtmlInput::hidden('lc_id',$this->data->lc_id);
        echo HtmlInput::hidden('act','parameter_send_mail');
        echo HtmlInput::submit("export_send_mail", "Envoi par email","","smallbutton");

        echo '</form>';
        return 0;
    }
    function propose_include_follow()
    {
        
        echo '<form method="GET" action="ajax.php" onsubmit="js_include_follow();return false;" id="include_follow_frm" class="noprint" style="display:inline">';
        echo HtmlInput::array_to_hidden(array('ac','gDossier','plugin_code','sa'), $_REQUEST);
        echo HtmlInput::hidden('lc_id',$this->data->lc_id);
        echo HtmlInput::hidden('act','include_follow');
        echo HtmlInput::submit("include_follow", "Inclure dans les actions","","smallbutton");
        echo '</form>';
        return 0;
    }

    /**
     * @brief propose to download all the generated documents, not the attached files
     * @return int
     */
    function propose_download_all()
    {
        
        echo '<form method="GET" action="extension.raw.php" class="noprint" style="display:inline">';
        echo HtmlInput::array_to_hidden(array('ac','gDossier','plugin_code','sa'), $_REQUEST);
        echo HtmlInput::hidden('lc_id',$this->data->lc_id);
        echo HtmlInput::hidden('act','export_download_all');
        echo HtmlInput::submit("export_download_all", "Télécharger tous les documents","","smallbutton");
        echo '</form>';
        return 0;
    }
    /**
     * @brief show a dialog box for adding , deleting , files
     * @param lc_id int
     */
    function propose_attach_file()
    {
        global $g_access,$g_plugin_code,$g_dossier;

        echo \HtmlInput::button_action(_("Attacher des fichiers"),
            sprintf("listing_attach_file('%s','%s','%s','%s')",
                $g_plugin_code,$g_access,$g_dossier,$this->data->lc_id),uniqid(),"smallbutton");
        return 0;
    }

    function include_follow($p_array)
    {
        global $cn;
        $ofiche=new RAPAV_Listing_Compute_Fiche();
        $r_fiche=$ofiche->seek (" where lc_id = $1",array($this->data->lc_id));
        $nb_fiche=Database::num_row($r_fiche);
        $a_result=array();
        /* For each card */
        $cn->start();
        for ($i = 0;$i < $nb_fiche;$i++)
        {
            $fiche=$ofiche->next($r_fiche,$i);
            $a_result[]=$fiche->include_follow($p_array);
        }
        $cn->commit();
        return $a_result;
    }
    function create_zip()
    {
        global $cn;
        $ofiche = new RAPAV_Listing_Compute_Fiche();
        $r_fiche = $ofiche->seek(" where 
                coalesce(lf_filename,'') <> '' 
                and lc_id = $1", array($this->data->lc_id));
        $nb_fiche = Database::num_row($r_fiche);
        // -- no doc to download
        if ($nb_fiche == 0)
            return "";

        $dirname = tempnam($_ENV['TMP'],'download_');
        unlink($dirname);
        mkdir($dirname);

        /* For each card */
        $cn->start();
        for ($i = 0; $i < $nb_fiche; $i++)
        {
            $fiche = $ofiche->next($r_fiche, $i);
            $file = $dirname . '/' . $fiche->lf_filename;
            $cn->lo_export($fiche->lf_lob, $file);
            // also the PDF file
            if (! empty($fiche->lf_pdf_filename) && ! empty ($fiche->lf_pdf)) {
                $file = $dirname . '/' . $fiche->lf_pdf_filename;
                $cn->lo_export($fiche->lf_pdf, $file);
            }
        }
        $zip = new Zip_Extended;
        $file_download = $_ENV['TMP'].'/all_document-' . microtime(true) . ".zip";
        $res = $zip->open($file_download, ZipArchive::CREATE);
        if ($res !== TRUE)
        {
            echo __FILE__ . ":" . __LINE__ . "cannot recreate zip";
            exit;
        }
        $zip->add_recurse_folder($dirname . DIRECTORY_SEPARATOR);
        $zip->close();
        $cn->commit();
        return $file_download;
    }

    /**
     * @brief download files in /tmp/ to attach to the email
     * @return void
     */
    function export_attached_file()
    {
        global $cn;
        $a_files=$cn->get_array("select * from rapport_advanced.listing_document where listing_id=$1",
        [$this->data->lc_id]);

        if (empty($a_files)) return [];

        $tmp_file=tempnam($_ENV['TMP'], "send_file");
        unlink($tmp_file);
        mkdir ($tmp_file);
        $result=[];
        $cn->start();
        $size=0;
        foreach ($a_files as $file) {
            $filename=str_replace([" "], ".", $file['ld_filename']);
            $cn->lo_export($file['ld_lob'], $tmp_file."/".$filename);
            $file['full_path']=$tmp_file."/".$filename;
            $result[]=$file;
            $size+=$file['ld_size'];
        }
        $cn->commit();
        $sum_mb = round($size/10000)/100;
        $max_mb = round(self::$max_email_size/10000)/100;
        if ( $size > self::$max_email_size ) {
            throw new Exception(_("Documents attachés trop grand max {$max_mb} MB, vos documents {$sum_mb} MB"));
        }
        return $result;
    }
}
