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
  /* $Revision$ */

  // Copyright (c) 2002 Author Dany De Bontridder dany@alchimerys.be

  /*!\file
   * \brief
   */
namespace  Belgian_Tax;

class Listing extends Ext_Tva_Gen {
  function find_tva_code($p_array)
	{
		$array=$this->db->make_list("
			select distinct tva_id  from tva_belge.parameter_chld
			where
			pcode=$1",
				array($p_array));

		return $array;
	}
    /**
     * @brief retrieve all accounts and tva_id from this code
     * @param $tva_code string CLINTRA (Intra Service),CLINTRAGD (Intra Good),CLINTRAT (Intra Transport),'ASSUJETTI'
     * @return array
     */
    function find_tva_acc($tva_code)
    {
        return $this->db->get_array('select pcm_val,tva_id,ledger_id from tva_belge.parameter_chld where pcode=$1',[$tva_code]);
    }

}