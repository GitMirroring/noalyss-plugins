<?php
//This file is part of NOALYSS and is under GPL 
//see licence.txt
// Copyright (c) 2002 Author Dany De Bontridder dany@alchimerys.be

/*!
 * @file
 * @brief : this file is called from Import_Bank::list_record , it lets you
 * set the tiers, remove, transfer the imported operation
 * @see Import_Bank::list_record
 */
// variable


$dossier_id = \Dossier::id();
$http = new \HttpInput();
$plugin_code = $http->request('plugin_code');

// Duplicate database conx
//
$conx2 = clone $cn;
$conx3 = clone $cn;
\Noalyss\Dbg::echo_file(__FILE__);

// Prepare SQL for suggest
$suggest_sql = $conx2->prepare('get_suggest', '
    select id, temp_bank_id,jr_id,f_id 
    from 
    importbank.suggest_bank
    where
    temp_bank_id=$1');

?>

<script>

    /**
     * Check all the operations
     * @returns {undefined}
     */
    function impb_check_all() {
        waiting_box();
        var check = ($('check_all').checked) ? 1 : 0;
        var gDossier = '<?php echo $dossier_id; ?>';
        var plugin_code = '<?php echo $plugin_code; ?>';

        var tb = document.getElementById('record_tb_id');
        var a = tb.getElementsByTagName('input');


        var i = 0;
        nb = a.length;
        for (i = 0; i < a.length; i++) {
            if (a[i].id == 'check_all') {
                continue;
            }

            // Avoid selecting the no visible row
            if (!a[i].parentNode.parentNode.visible()) {
                continue;
            }

            if (check == 0) {
                a[i].checked = false;
            } else {
                a[i].checked = true;
            }
            var row_id = a[i].id;
            row_id = row_id.replace(/temp_bank/, "");
            impb_check_item(gDossier, plugin_code, row_id, false);

        }
        remove_waiting_box();
    }

    function display_duplicate(p_id) {
        waiting_box();
        new Ajax.Request('ajax.php',
            {
                method: 'get',
                parameters: {
                    'gDossier':<?php echo $dossier_id;?>,
                    'act': 'display_duplicate',
                    'plugin_code': '<?php echo $plugin_code;?>',
                    'temp_bank_id': p_id,
                    'ac': '<?php echo $http->request("ac")?>'
                },
                onSuccess: function (req, json) {
                    remove_waiting_box();
                    var pos = fixed_position(50, 100);
                    // Display a div to select the tiers
                    var div1 = {
                        "id": "display_duplicate_div_id",
                        "cssclass": "inner_box",
                        "style": pos,
                        "html": req.responseText
                    };
                    try {
                        add_div(div1);
                        req.responseText.evalScripts();
                    } catch (e) {
                        error_message(e.getMessage);
                    }

                }
            });
    }

    var lastcheck = null;
    var endcheck = null;

    /**
     * For each checkbox , add an event on click
     * @param {string} p_range_name name of the checkbox object
     * @returns {undefined}
     */
    var importbankjs = {
        activate_checkbox_range: function (p_range_name) {
            let node_lstCheckBox = document.getElementsByClassName(p_range_name);
            var aCheckBox = Array.from(node_lstCheckBox)
            if (aCheckBox == undefined) {
                console.error("activate_checkbox_range_failed")
            }

            aCheckBox.forEach(elt => elt.addEventListener('click', function (event) {
                importbankjs.checkbox_set_range(event, elt, p_range_name);
            }, false));
        },


        /**
         * Check or uncheck checkbox if shift key is pressed and between the last checked elemet and the current one
         * @param {type} evt event
         * @param {type} elt Dom element
         * @param {type} p_name name of range
         */
        checkbox_set_range: function (evt, elt, p_name) {
            waiting_box();
         
            if (!evt.shiftKey) {
                lastcheck = elt;
                return;
            }
            var aName = document.getElementsByClassName(p_name);

            var from = 0;
            var end = 0;
            for (var i = 0; i < aName.length; i++) {
                if (aName[i] == elt) {
                    endcheck = aName[i];
                    from = i;
                }
                if (aName[i] == lastcheck) {
                       end = i;
                }
            }
            if (from > end) {
                let a = from;
                from = end;
                end = a;
            }
            var check = (aName[from].checked) ? true : false;
            for (x = from+1; x < end; x++) {
                if (aName[x].parentNode.parentNode.visible()) {
                    aName[x].click();
                    aName[x].checked = check;
                }
            }
            remove_waiting_box();
        }
    };


</script>

<h2 class="info">

    <?php
    if (isset ($array[0]['id'])) {
        echo $array[0]['id'] . " " . $array[0]['i_date'] . " " . h($array[0]['format_name']);
    }
    ?>
    <?php echo _('Journal') . " " . h($jrn_name) . " " . _('Fiche ') . h($jrn_account) ?>


</h2>
<h3>
    <?php
    $a_date = $conx2->get_array(
        " select 
                    (select min(tp_date) from importbank.temp_bank as tb2 where tb2.import_id=im1.id) as min_date,
                    (select max(tp_date) from importbank.temp_bank as tb3 where tb3.import_id=im1.id) as max_date
                  from 
                  importbank.import as im1
                  where
                  im1.id=$1", [$http->request("id", "number")]
    );
    printf(_("Période %s %s %s"), $a_date[0]['min_date'], "&#x2192;", $a_date[0]['max_date']);
    ?>
</h3>
<form method="get">

    Filtrer : <?php echo $filter->input() ?>
    <?php echo HtmlInput::request_to_hidden(array('gDossier', 'plugin_code', 'ac',  'sa', 'id')) ?>
    <?php echo \HtmlInput::hidden("sb","list");?>
    <?php echo HtmlInput::submit('refresh', 'Recharger') ?>
</form>
<?php
if (!$remove):
    ?>

    <form method="get" id="show_list_frm2" onsubmit="return confirm_box('show_list_frm2','Vous confirmez?')">
        <?php echo HtmlInput::request_to_hidden(array('gDossier', 'plugin_code', 'ac',  'sa', 'id', $filter->name)) ?>
        <?php echo \HtmlInput::hidden("sb","list");?>
        <?php echo HtmlInput::hidden('form_action2', ''); ?>
        <?php echo HtmlInput::submit('delete_record', _('A Effacer'),
            ' onclick="waiting_box();$(\'form_action2\').value=\'delete_record\';"'); ?>
        <?php echo HtmlInput::submit('transfer_record', _('Transfèrer'),
            ' onclick="waiting_box();$(\'form_action2\').value=\'transfer_record\';"'); ?>
        <?php echo HtmlInput::submit('suggest_record', _('Reconciliation automatique'),
            ' onclick="waiting_box();$(\'form_action2\').value=\'reconcile_auto\';"'); ?>
        <?php echo HtmlInput::submit('selected_record', _('Opérations sélectionnées'),
            ' onclick="waiting_box();$(\'form_action2\').value=\'selected_record\';"'); ?>
        <select name="select_action" id="select_action">
            <option selected="" value="0"><?php echo _("--choix--") ?>
            </option>
             <optgroup label="<?php echo _("Contrepartie") ?>">
                <option value="1"><?php echo _("Donner la contrepartie") ?></option>
                <option value="2"><?php echo _("Supprimer la contrepartie") ?></option>
            </optgroup>
            <optgroup label="<?php echo _("Réconciliation") ?>">

                <option value="4"><?php echo _("Valider réconciliation") ?></option>
                <option value="3"><?php echo _("Supprimer réconciliation") ?></option>
            </optgroup>
            <optgroup label="<?php echo _("Suppression") ?>">
                <option value="5"><?php echo _("Marquer pour suppression") ?></option>
                <option value="6"><?php echo _("Enlever le marquage de suppression") ?></option>
                <option value="7"><?php echo _("Supprime statut d'erreur") ?></option>

            </optgroup>
        </select>

    </form>
<?php endif; ?>
<?php echo HtmlInput::filter_table('record_tb_id', '1,2,3,4,5,6,7,8,9,10', 1); ?>
<table id="record_tb_id" class="sortable">
    <TR>
        <th class="sorttable_nosort">
            <?php
            $check_all = new \ICheckBox('check_all');
            $check_all->javascript = ' onclick = "impb_check_all()"';
            echo $check_all->input();
            ?>
        </th>
        <TH><?php echo _("n° opération") ?></TH>
        <th class=" sorttable_sorted"><?php echo _("Date") ?> </th>
        <th><?php echo _("Banque") ?></th>
        <th><?php echo _("Montant") ?></th>
        <th><?php echo _("Etat") ?></th>
        <th><?php echo _("Tiers") ?></th>
        <th><?php echo _("Contrepartie") ?></th>
        <th><?php echo _("Opération liée") ?></th>
        <th><?php echo _("Doublon") ?></th>
        <th><?php echo _("Libellé") ?></th>
        <th><?php echo _("Extra") ?></th>
    </TR>
    <?php
    $gdossier = \Dossier::id();

    $nb_row = Database::num_row($ret);
    for ($i = 0; $i < $nb_row; $i++):
        $row = Database::fetch_array($ret, $i);
        $suggest = $conx2->execute('get_suggest', array($row['id']));
        $a_suggest = Database::fetch_all($suggest);
        if ($a_suggest == false) {
            $a_suggest = array();
        }
        $class = ($i % 2 == 0) ? ' class="even"' : 'class="odd"';

        $javascript = sprintf("onclick=\"reconcilie('div%s','%s','%s','%s')\"",
            $row['id'],$gdossier,$row['id'],$plugin_code);

        ?>
        <tr <?php echo $class ?> >
            <td sorttable_customkey="<?php echo $row['is_checked'] ?>">
                <?php
                // Display a check button and update automatically in ajax the table
                // temp_checked
                $checked_js = sprintf("onclick=\"impb_check_item(%d,'%s','%s',true)\"", $dossier_id, $plugin_code, $row['id']);
                $check = new \ICheckBox(sprintf('temp_bank%s', $row['id']));
                $check->javascript = $checked_js;
                $check->value = $row['is_checked'];
                $check->set_check(1);
                $check->set_range("ck_row_list");
                echo $check->input();
                ?>
            </td>
            <TD>
                <?php echo $row['ref_operation'] ?>
            </TD>

            <TD sorttable_customkey="<?php echo $row['tp_date']; ?>">
                <?php echo HtmlInput::anchor(format_date($row['tp_date']), "", $javascript) ?>
            </TD>
            <td id="ldg<?=$row['id']?>">
                <?=$row['jrn_def_name']?>
            </td>
            <td class="num" sorttable_customkey="<?php echo $row['amount']; ?>">
                <?php echo HtmlInput::anchor(nbm($row['amount']), "", $javascript) ?>
            </td>
            <td id="<?php echo 'st' . $row['id'] ?>" <?php echo \Noalyss\Import_Bank\Import_Bank::color_status($row['status']) ?> >
                <?=$row['f_status']?>
            </td>

            <td>
                <?php echo HtmlInput::anchor(h($row['tp_third']), "", $javascript) ?>
            </td>
            <td id="tiers<?php echo $row['id'] ?>">
                <?php
                if ($row['f_id'] != "") {
                    $fiche = new Fiche($conx3, $row['f_id']);
                    $qcode = $fiche->get_quick_code();
                    if ($qcode != null) {
                        echo HtmlInput::card_detail($qcode);
                    }
                } else {
                    $text = sprintf(_('Possibles %d'), count($a_suggest));
                    $js_suggest = sprintf("onclick=\"display_suggest('%s','%s','%s')\"",
                        $dossier_id, $plugin_code, $row["id"]);
                    echo HtmlInput::anchor($text, "", $js_suggest);
                }
                ?>
            </td>
            <td id="concop<?php echo $row['id'] ?>">
                <?php
                if ($row['tp_rec'] != "") {
                    $a_rec = explode(",", $row['tp_rec']);
                    $nb_arec = count($a_rec);
                    $virg = "";
                    for ($j = 0; $j < $nb_arec; $j++) {
                        $ref = $conx3->get_value('select jr_internal from jrn where jr_id=$1',
                            array($a_rec[$j]));
                        echo $virg . HtmlInput::detail_op($a_rec[$j], $ref);
                        $virg = " , ";
                    }
                } else {
                    if (count($a_suggest) == 1) {
                        $ref = $conx3->get_value('select jr_internal from jrn where jr_id=$1',
                            array($a_suggest[0]['jr_id']));
                        echo HtmlInput::detail_op($a_suggest[0]['jr_id'], _('Valide?') . $ref);
                    }
                }

                ?>
            </td>
            <td>
                <?php
                //-------------
                // Show the amount of duplicate
                //---------------
                if ($row['nb_duplicate'] > 0) {
                    $str = sprintf("display_duplicate(%s)", $row['id']);
                    ?>
                    <a class="line" onclick="<?= $str ?>"><?= $row['nb_duplicate'] ?>
                    <span style="color:red" class="icon">&#xe80e;</span>
                    </a>
                <?php } ?>
            </td>
            <td>
                <?php echo HtmlInput::anchor(h($row['libelle']), "", $javascript) ?>
            </td>


            <td>
                <?php echo HtmlInput::anchor(h($row['tp_extra']), "", $javascript) ?>
            </td>
        </tr>
    <?php
    endfor;
    ?>

</table>
<form method="get" id="show_list_frm" onsubmit="return confirm_box('show_list_frm','Vous confirmez?')">
    <?php echo \HtmlInput::hidden("sb","list"); ?>
    <?php echo HtmlInput::request_to_hidden(array('gDossier', 'plugin_code', 'ac',  'sa', 'id', $filter->name)) ?>
    <?php echo HtmlInput::hidden('form_action', ''); ?>
    <?php echo HtmlInput::submit('delete_record', _('Effacer'),
        ' onclick="$(\'form_action\').value=\'delete_record\';"'); ?>
    <?php echo HtmlInput::submit('transfer_record', _('Transfèrer'),
        ' onclick="$(\'form_action\').value=\'transfer_record\';"'); ?>
</form>
<script>
    $('select_action').onchange = function () {

        if (this.value == 1) {
            waiting_box();
            this.value = 0;
            new Ajax.Request('ajax.php',
                {
                    method: 'get',
                    parameters: {
                        'gDossier':<?php echo $dossier_id;?>,
                        'act': 'display_tiers',
                        'status':<?php echo $filter->selected;?>,
                        'plugin_code': '<?php echo $plugin_code;?>',
                        'import_id':<?php echo $array[0]['id'];?>,
                        'ac': '<?php echo $http->request("ac")?>'
                    },
                    onSuccess: function (req, json) {
                        remove_waiting_box();
                        var pos = fixed_position(50, 100);
                        // Display a div to select the tiers
                        var div1 = {
                            "id": "select_tiers_div",
                            "cssclass": "inner_box",
                            "style": pos,
                            "html": req.responseText
                        };
                        try {
                            add_div(div1);
                            req.responseText.evalScripts();
                        } catch (e) {
                            error_message(e.getMessage);
                        }

                    }
                });
        }
    }
    importbankjs.activate_checkbox_range("ck_row_list");
</script>
