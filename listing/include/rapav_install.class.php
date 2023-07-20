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

/**
 * @file
 * @brief install the rapport_advanced (RAPAV plugin)
 *
 */
class RAPAV_Install
{
	function __construct($cn)
	{
		$this->db=$cn;
	}
	function upgrade()
	{
		global $cn,$g_listing_home,$listing_version;


		$cur_version=$cn->get_value('select max(version_id) from rapport_advanced.version_listing');
		$cur_version++;
		for ($e=$cur_version ; $e<=$listing_version;$e++) {
			$this->db->execute_script($g_listing_home.'/sql/upgrade'.$e.'.sql');
		}

	}
}

?>
