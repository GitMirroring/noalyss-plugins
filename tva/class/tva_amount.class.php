<?php
namespace  Belgian_Tax;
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
/* $Revision$ */

// Copyright (c) 2002 Author Dany De Bontridder dany@alchimerys.be

/*!\file
 * \brief
 */


/*!\brief
 *
 *
 */
#[\AllowDynamicProperties]
class Tva_Amount
{

  private static $variable=array('amount'=>'amount',
				 'amount_tva'=>'amount_tva',
				 'param'=>'param',
				 'dir'=>'dir',
				 'start_periode'=>'start_periode',
				 'end_periode'=>'end_periode',
				 'grid'=>'grid'
				 );
  function __construct ($p_init,$p_dir,$p_start_periode,$p_end_periode) {
    $this->db=$p_init;
    $this->start_periode=$p_start_periode;
    $this->end_periode=$p_end_periode;
    $this->dir=$p_dir;
  }
  public function get_parameter($p_string) {
    if ( array_key_exists($p_string,self::$variable) ) {
      $idx=self::$variable[$p_string];
      return $this->$idx;
    }
    else
      throw new \Exception("Attribut inexistant $p_string");
  }
  public function set_parameter($p_string,$p_value) {
    if ( array_key_exists($p_string,self::$variable) ) {
      $idx=self::$variable[$p_string];
      $this->$idx=$p_value;
    }
    else
      throw new \Exception("Attribut inexistant $p_string");


  }
  public function get_info() {    return var_export(self::$variable,true);  }
  public function verify() {
    // Verify that the elt we want to add is correct
  }
  /**
   *@brief load parameters and set param to a array of value from parameter_chld
   */
  public function load_parameter() {
    //  get the vat code
     $ctva=$this->db->get_array("select tva_id,pcm_val,ledger_id from tva_belge.parameter_chld where pcode=$1",array($this->grid));
     if ( count($ctva)== 0 ) {
       $this->param=null;
     }
     $this->param=$ctva;
  }
  /**
   *@brief get the amount of vat thanks its code
   *@param $p_gril \Belgian_Tax\is the gril code
   *@param $p_dir \Belgian_Tax\is out or in in for the table quant_purchase and
   * out for the table quant_sold
   *@return \Belgian_Tax\a number
   */
  function amount_operation() {
    // get the VAT code
    $this->load_parameter();
    $result=0;
	bcscale(4);
	for ($i=0;$i<count($this->param);$i++)
	{
		$tmp_calc=$this->get_amount_filter($this->param[$i]['tva_id'],$this->param[$i]['pcm_val'],$this->param[$i]['ledger_id']);
		$result=bcadd($result,$tmp_calc);

	}
    return round($result,2);


  }
  function amount_vat() {
    // get the VAT code
   $this->load_parameter();
    $result=0;
	bcscale(4);
	for ($i=0;$i<count($this->param);$i++)
	{
		$tmp_calc=$this->get_vat_filter($this->param[$i]['tva_id'],$this->param[$i]['pcm_val'],$this->param[$i]['ledger_id']);
		$result=bcadd($result,$tmp_calc);

	}
    return round($result,2);


  }

  /**
   *@brief get the amount of operation from the table quant_sold or quant_purchase
   *@return \Belgian_Tax\amount
   */

  private function get_amount_filter($p_code,$p_account,$ledger_id) {
      $a_sql_param=array($p_code,
          $this->start_periode,
          $this->end_periode,
          $p_account);
      $filter_ledger="";
      if ( $ledger_id !="" ) {
          $filter_ledger=' and j_jrn_def=$5';
          $a_sql_param[]=$ledger_id;
      }
    if ( $this->dir == 'out' && trim($p_account) !='' && trim($p_code) !='' ) {
      $sql="select coalesce(sum(qs_price),0) as amount 
                from quant_sold
		        join jrnx using (j_id)
                where
                        qs_vat_code=$1
                    and (j_date >= to_date($2,'DD.MM.YYYY') 
                    and j_date <= to_date($3,'DD.MM.YYYY'))
                    and j_poste::text like ($4)
                    $filter_ledger
                    
                    
                    ";
      $res=$this->db->get_array($sql,$a_sql_param);
      return $res[0]['amount'];
    }

    if ( $this->dir == 'in' && trim($p_account) !='' && trim($p_code) !='' ) {
      $sql="select coalesce(sum(qp_price),0) as amount 
            from 
                quant_purchase 
                join jrnx using (j_id)
           where 
                   qp_vat_code=$1 
               and (j_date >= to_date($2,'DD.MM.YYYY') 
               and j_date <= to_date($3,'DD.MM.YYYY'))
               and j_poste::text like ($4)
               $filter_ledger
               ";
      $res=$this->db->get_array($sql,$a_sql_param);
      return $res[0]['amount'];
    }


    return 0;
  }

  /**
   *@brief get the amount of VAT from the table quant_sold or quant_purchase
   *@return \Belgian_Tax\amount
   */
  private function get_vat_filter($p_code,$p_account,$ledger_id) {
      $a_sql_param=array($p_code,
          $this->start_periode,
          $this->end_periode,
          $p_account);
      $filter_ledger="";
      if ( $ledger_id !="" ) {
          $filter_ledger=' and j_jrn_def=$5';
          $a_sql_param[]=$ledger_id;
      }
    if ( $this->dir == 'out' && trim($p_account) !='' && trim($p_code) !='' ) {
      $sql="select coalesce(sum(qs_vat),0) as amount 
            from 
                quant_sold 
                join jrnx using (j_id)
           where 
               qs_vat_code=$1
                and (j_date >= to_date($2,'DD.MM.YYYY')
                and j_date <= to_date($3,'DD.MM.YYYY'))
                and j_poste::text like ($4)
                $filter_ledger
                ";
      $res=$this->db->get_array($sql,$a_sql_param);
      return $res[0]['amount'];
    }

    if ( $this->dir == 'in' && trim($p_account) !='' && trim($p_code) !='' ) {
      $sql="select 
                coalesce(sum(qp_vat),0) as amount 
            from 
                quant_purchase 
                join jrnx using (j_id)
           where 
               qp_vat_code=$1
               and  (j_date >= to_date($2,'DD.MM.YYYY')
               and j_date <= to_date($3,'DD.MM.YYYY'))
               and j_poste::text like ($4)
               $filter_ledger
               ";
        $res=$this->db->get_array($sql,$a_sql_param);
      return $res[0]['amount'];
    }


    return 0;
  }

}

/* test::test_me(); */
