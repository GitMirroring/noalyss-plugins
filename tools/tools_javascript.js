//This file is part of NOALYSS and is under GPL 
//see licence.txt
var a_div=["anlt_div","div_poste","div_card","div_ledger","div_card_account","div_tag"];
var Tools={
   toggle:function (p_div) {
        for (let x in a_div) {
            if ( a_div[x] == p_div) { $(a_div[x] ).show(); } else { $(a_div[x]).hide();}
        }
   }
};

   
