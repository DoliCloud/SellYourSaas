<?php
/* Copyright (C) 2006-2020 Laurent Destailleur  <eldy@users.sourceforge.net>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 * or see http://www.gnu.org/
 */

/**
 *	    \file       htdocs/core/lib/sellyoursaas.lib.php
 *		\brief      Some functions for module Sell-Your-Saas
 */


/**
 * getNextInstanceInChain
 *
 * @param 	Contrat  		$object  	Instance
 * @return 	Contrat|null				Next contract if found
 */
function getNextInstanceInChain($object)
{
	global $db;

	$contract = null;

	$sql="SELECT fk_object FROM ".MAIN_DB_PREFIX."contrat_extrafields WHERE cookieregister_previous_instance = '".$db->escape($object->ref_customer)."'";

	$resql = $db->query($sql);
	if ($resql) {
		$obj = $db->fetch_object($resql);
		if ($obj && $obj->fk_object > 0) {
			$contract = new Contrat($db);
			$contract->fetch($obj->fk_object);
		}
	} else {
		dol_print_error($db);
	}
	return $contract;
}

/**
 * getPreviousInstanceInChain
 *
 * @param 	Contrat   		$object     Instance
 * @return 	Contrat|null				Previous contract if found
 */
function getPreviousInstanceInChain($object)
{
	global $db;

	if (empty($object->array_options['options_cookieregister_previous_instance'])) {
		return null;
	}

	$contract = new Contrat($db);
	$result = $contract->fetch(0, '', $object->array_options['options_cookieregister_previous_instance']);		// $object->array_options['options_cookieregister_previous_instance'] is ref_customer of previous instance
	if ($result > 0) {
		return $contract;
	} else {
		return null;
	}
}

/**
 * getListOfInstances
 *
 * @param	Contrat 	$object    	Instance
 * @return	array					Array of instances
 */
function getListOfInstancesInChain($object)
{
	global $conf, $langs, $user, $db;

	$MAXPROTECTION = 100;

	$arrayofinstances = array();
	$arrayofinstances[$object->id] = $object;

	// Get next contracts
	$nextcontract = getNextInstanceInChain($object);
	if ($nextcontract) {
		$arrayofinstances[$nextcontract->id] = $nextcontract;
	}
	$i = 0;
	while ($nextcontract && $i < $MAXPROTECTION) {
		$i++;
		$nextcontract = getNextInstanceInChain($nextcontract);
		if ($nextcontract) {
			if (!array_key_exists($nextcontract->id, $arrayofinstances)) {
				$arrayofinstances[$nextcontract->id] = $nextcontract;
			}
		}
	}
	if ($i == $MAXPROTECTION) {
		dol_syslog("getNextInstanceInChain We reach loop of ".$MAXPROTECTION, LOG_WARNING);
	}

	// Get previous contracts
	$previouscontract = getPreviousInstanceInChain($object);
	if ($previouscontract) {
		$arrayofinstances[$previouscontract->id] = $previouscontract;
	}
	$i = 0;
	while ($previouscontract && $i < $MAXPROTECTION) {
		$i++;
		$previouscontract = getPreviousInstanceInChain($previouscontract);
		if ($previouscontract) {
			if (!array_key_exists($previouscontract->id, $arrayofinstances)) {
				$arrayofinstances[$previouscontract->id] = $previouscontract;
			}
		}
	}
	if ($i == $MAXPROTECTION) {
		dol_syslog("getPreviousInstanceInChain We reach loop of ".$MAXPROTECTION, LOG_WARNING);
	}

	$arrayofinstances = dol_sort_array($arrayofinstances, 'date_creation', 'asc');
	return $arrayofinstances;
}


/**
 * getListOfLinks
 *
 * @param	Object 	$object            	Object
 * @param	string 	$lastloginadmin    	Last login admin
 * @param	string 	$lastpassadmin     	Last pass admin
 * @return	string						HTML content with links
 */
function getListOfLinks($object, $lastloginadmin, $lastpassadmin)
{
	global $db, $conf, $langs, $user;

	// Define links
	$links='';

	// Get the main application/service of contract
	include_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
	dol_include_once('sellyoursaas/class/packages.class.php');
	dol_include_once('sellyoursaas/lib/sellyoursaas.lib.php');

	$dataofcontract = sellyoursaasGetExpirationDate($object, 0);
	$tmpproduct = new Product($db);
	$tmppackage = new Packages($db);

	if ($dataofcontract['appproductid'] > 0) {
		$tmpproduct->fetch($dataofcontract['appproductid']);
		$tmppackage->fetch($tmpproduct->array_options['options_package']);
	}

	//if (empty($conf->global->DOLICLOUD_EXT_HOME)) $links='Error: DOLICLOUD_EXT_HOME not defined<br>';
	$domainforapp=$object->hostname_os;
	if (preg_match('/^[0-9\.]$/', $domainforapp)) {
		$domainforapp=$object->ref_customer;
	}	// If this is an ip, we use the ref_customer.

	// Application instance url
	if (empty($lastpassadmin)) {
		if (! empty($object->array_options['options_deployment_init_adminpass'])) {
			$url='https://'.$object->ref_customer.'?username='.urlencode($lastloginadmin).'&amp;password='.urlencode($object->array_options['options_deployment_init_adminpass']);
			$links .= img_picto('', 'globe', 'class="pictofixedwidth"').'Link to application (initial install pass)<br><div class="urllink">';
		} else {
			$url='https://'.$object->ref_customer.'?username='.urlencode($lastloginadmin);
			$links .= img_picto('', 'globe', 'class="pictofixedwidth"').'Link to application<br><div class="urllink">';
		}
	} else {
		$url='https://'.$object->ref_customer.'?username='.urlencode($lastloginadmin).'&amp;password='.urlencode($lastpassadmin);
		$links .= img_picto('', 'globe', 'class="pictofixedwidth"').'Link to application (last logged admin)<br><div class="urllink">';
	}
	$link = '<input type="text" class="quatrevingtpercentminusx" value="'.$url.'" spellcheck="false"> <a class="wordwrap" href="'.$url.'" target="_blank" id="dashboardlink">'.img_picto('', 'globe').'</a>';
	$links .= $link.'</div>';

	$links.='<br>';

	// Dashboard
	$url='';
	$thirdparty = null;
	if (get_class($object) == 'Societe') {
		$thirdparty = $object;
	} elseif (is_object($object->thirdparty)) {
		$thirdparty = $object->thirdparty;
	}
	if ($user->admin && is_object($thirdparty) && (! empty($thirdparty->array_options['options_dolicloud']))) {
		$urlmyaccount = getDolGlobalString('SELLYOURSAAS_ACCOUNT_URL');
		if (! empty($thirdparty->array_options['options_domain_registration_page'])
			&& $thirdparty->array_options['options_domain_registration_page'] != $conf->global->SELLYOURSAAS_MAIN_DOMAIN_NAME) {
			$constforaltname = $thirdparty->array_options['options_domain_registration_page'];
			$newurlkey = 'SELLYOURSAAS_ACCOUNT_URL-'.$constforaltname;
			if (getDolGlobalString($newurlkey)) {
				$urlmyaccount = getDolGlobalString($newurlkey);
			} else {
				$urlmyaccount = preg_replace('/' . getDolGlobalString('SELLYOURSAAS_MAIN_DOMAIN_NAME').'/', $thirdparty->array_options['options_domain_registration_page'], $urlmyaccount);
			}
		}
		$magiclinkkey = getDolGlobalString('SELLYOURSAAS_KEYFORHASH');
		if (dol_strlen($magiclinkkey) >= 32) {
			$dol_login_hash=dol_hash($magiclinkkey . $thirdparty->email.dol_print_date(dol_now(), 'dayrfc'), 5);	// hash is valid one hour
			$url=$urlmyaccount.'?mode=logout_dashboard&password=&username='.urlencode($thirdparty->email).'&login_hash='.urlencode($dol_login_hash);	// Note that password may have change and not being the one of dolibarr admin user
		} else {
			// No magic login link without a strong secret key
			$url=$urlmyaccount.'?mode=logout_dashboard&username='.urlencode($thirdparty->email);
		}
	}

	$link = '<input type="text" class="quatrevingtpercentminusx" value="'.$url.'" spellcheck="false"> <a class="wordwrap" href="'.$url.'" target="_blank" id="dashboardlink">'.img_picto('', 'globe').'</a>';
	$links .= img_picto('', 'globe', 'class="pictofixedwidth"').'Link to customer dashboard<br><div class="urllink">';
	$links .= $link.'</div>';

	$links.='<br>';

	$ispaid = sellyoursaasIsPaidInstance($object);

	// Home
	//$homestring=$conf->global->DOLICLOUD_INSTANCES_PATH.'/'.$object->username_os.'/'.preg_replace('/_([a-zA-Z0-9]+)$/','',$object->database_db);
	$homestring=getDolGlobalString('DOLICLOUD_INSTANCES_PATH') . '/'.$object->username_os;
	$links.='Home dir: ';
	$links.='<input type="text" name="homestring" id="homestring" value="'.$homestring.'" class="maxwidth250" spellcheck="false"> ';
	if ($conf->use_javascript_ajax) {
		$links.=ajax_autoselect('homestring');
	}
	//$links.='<br>';

	// BackupDir
	$backupstring=getDolGlobalString('DOLICLOUD_BACKUP_PATH') . '/'.$object->username_os;
	$links .= ' &nbsp; ';
	$links .= ' &nbsp; ';
	$links.='Backup dir: ';
	$links.='<input type="text" name="backupstring" id="backupstring" value="'.$backupstring.'" class="maxwidth250" spellcheck="false"> ';
	if ($conf->use_javascript_ajax) {
		$links.=ajax_autoselect('backupstring');
	}
	//$links.='<br>';

	// ArchiveDir
	$archivestring = getDolGlobalString('SELLYOURSAAS_TEST_ARCHIVES_PATH') . '/'.$object->username_os;
	$archivestringwithdb = $archivestring.'/'.preg_replace('/_([a-zA-Z0-9]+)$/', '', $object->database_db);
	if ($ispaid) {
		$archivestring = getDolGlobalString('SELLYOURSAAS_PAID_ARCHIVES_PATH') . '/'.$object->username_os;
		$archivestringwithdb = $archivestring.'/'.preg_replace('/_([a-zA-Z0-9]+)$/', '', $object->database_db);
	}
	$links .= ' &nbsp; ';
	$links .= ' &nbsp; ';
	$links .= 'Archive dir: ';
	$links .= '<input type="text" name="archivestring" id="archivestring" value="'.$archivestring.'" class="maxwidth250" spellcheck="false"><br>';
	if ($conf->use_javascript_ajax) {
		$links .= ajax_autoselect('archivestring');
	}

	// User and Password
	$userstring=$object->username_os;
	$links.=$langs->trans("User").': ';
	$links.='<input type="text" name="userstring" id="userstring" value="'.$userstring.'" class="maxwidth200" spellcheck="false">';
	if ($conf->use_javascript_ajax) {
		$links.=ajax_autoselect('userstring');
	}
	$links .= ' &nbsp; ';
	$links .= $langs->trans("Password").': ';
	$links.='<input type="text" name="sshpassword" id="sshpassword" value="'.dol_escape_htmltag($object->password_os).'" class="maxwidth200" spellcheck="false">';
	if ($conf->use_javascript_ajax) {
		$links.=ajax_autoselect('sshpassword');
	}
	$links.='<br>'."\n";

	$links.='<br>'."\n";

	$links.='<div class="info">'."\n";

	// SSH
	$sshconnectstring='ssh '.$object->username_os.'@'.$object->hostname_os;
	$links.='<span class="fa fa-terminal"></span> SSH connect string: ';
	$links.='<input type="text" name="sshconnectstring" id="sshconnectstring" value="'.dol_escape_htmltag($sshconnectstring).'" class="maxwidth250" spellcheck="false">';
	$links .= showValueWithClipboardCPButton($sshconnectstring, 0, 'none');
	if ($conf->use_javascript_ajax) {
		$links.=ajax_autoselect('sshconnectstring');
	}
	$links.='<br><span class="fa fa-terminal"></span> SU connect string: ';
	$sustring='su '.$object->username_os;
	$links.='<input type="text" name="sustring" id="sustring" value="'.$sustring.'" class="maxwidth200" spellcheck="false">';
	$links .= showValueWithClipboardCPButton($sustring, 0, 'none');
	if ($conf->use_javascript_ajax) {
		$links.=ajax_autoselect('sustring');
	}
	$links.='<br>';
	//$links.='<br>';

	// SFTP
	//$sftpconnectstring=$object->username_os.':'.$object->password_web.'@'.$object->hostname_os.$conf->global->DOLICLOUD_EXT_HOME.'/'.$object->username_os.'/'.preg_replace('/_([a-zA-Z0-9]+)$/','',$object->database_db);
	$sftpconnectstring='sftp://'.$object->username_os.'@'.$object->hostname_os.'/' . getDolGlobalString('DOLICLOUD_INSTANCES_PATH').'/'.$object->username_os.'/'.preg_replace('/_([a-zA-Z0-9]+)$/', '', $object->database_db);
	$links.='<span class="fa fa-terminal"></span> SFTP connect string: ';
	$links.='<input type="text" name="sftpconnectstring" id="sftpconnectstring" value="'.dol_escape_htmltag($sftpconnectstring).'" spellcheck="false">';
	$links .= showValueWithClipboardCPButton($sftpconnectstring, 0, 'none');
	$links.='<br>';
	if ($conf->use_javascript_ajax) {
		$links.=ajax_autoselect('sftpconnectstring');
	}
	//$links.='<br>';

	// MySQL
	$mysqlconnectstring='mysql -A -C -u '.$object->username_db.' -p\''.$object->password_db.'\' -h '.$object->hostname_db.' -D '.$object->database_db.' --skip-ssl';
	$links.='<span class="fa fa-database"></span> Mysql connect string: ';
	$links.='<input type="text" name="mysqlconnectstring" id="mysqlconnectstring" value="'.dol_escape_htmltag($mysqlconnectstring).'" spellcheck="false">';
	$links .= showValueWithClipboardCPButton($mysqlconnectstring, 0, 'none');
	$links.='<br>';
	if ($conf->use_javascript_ajax) {
		$links.=ajax_autoselect('mysqlconnectstring');
	}

	// MySQL backup
	/*$mysqlconnectstring='mysqldump -A -u '.$object->username_db.' -p\''.$object->password_db.'\' -h '.$object->hostname_db.' -D '.$object->database_db;
	$links.='Mysql connect string: ';
	$links.='<input type="text" name="mysqlconnectstring" value="'.$mysqlconnectstring.'" size="110"><br>';*/

	// JDBC
	$jdbcconnectstring='jdbc:mysql://'.$object->hostname_db.'/';
	//$jdbcconnectstring.=$object->database_db;
	$links.='<span class="fa fa-database"></span> JDBC connect string: ';
	$links.='<input type="text" name="jdbcconnectstring" id="jdbcconnectstring" value="'.dol_escape_htmltag($jdbcconnectstring).'" spellcheck="false">';
	$links .= showValueWithClipboardCPButton($jdbcconnectstring, 0, 'none');
	$links.='<br>';
	if ($conf->use_javascript_ajax) {
		$links.=ajax_autoselect('jdbcconnectstring');
	}

	$links.='</div>'."\n";

	$links.='<br>';
	$links.='<br>';

	$dirforexampleforsources = preg_replace('/__DOL_DATA_ROOT__/', DOL_DATA_ROOT, preg_replace('/\/htdocs\/?$/', '', $tmppackage->srcfile1));

	$upgradestring=getDolGlobalString('DOLICLOUD_SCRIPTS_PATH') . '/master_rsync_instance.php '.$dirforexampleforsources.' '.$object->hostname_os;

	$purgestring=DOL_DATA_ROOT.'/../dev/initdata/purge-data.php test (all|option) (all|YYYY-MM-DD) mysqli '.$object->hostname_db.' '.$object->username_db.' '.$object->password_db.' '.$object->database_db.' '.($object->database_port ? $object->database_port : 3306);

	// Mysql Backup database
	$mysqlbackupcommand='mysqldump -C -u '.$object->username_db.' -p\''.$object->password_db.'\' -h '.$object->hostname_db.' '.$object->database_db.' > ' . getDolGlobalString('DOLICLOUD_INSTANCES_PATH').'/'.$object->username_os.'/'.preg_replace('/_([a-zA-Z0-9]+)$/', '', $object->database_db).'/documents/admin/backup/mysqldump_'.$object->database_db.'_'.dol_print_date(dol_now(), 'dayhourlog').'.sql';
	$links.='<span class="fa fa-database"></span> ';
	$links.='Mysql backup database:<br>';
	$links.='<input type="text" id="mysqlbackupcommand" name="mysqlbackupcommand" value="'.$mysqlbackupcommand.'" class="quatrevingtpercent" spellcheck="false"><br>';
	if ($conf->use_javascript_ajax) {
		$links.=ajax_autoselect("mysqlbackupcommand", 0);
	}
	$links.='<br>';

	// Mysql to Restore a dump
	//$mysqlrestorecommand='mysql -C -A -u '.$object->username_db.' -p\''.$object->password_db.'\' -h '.$object->hostname_db.' -D '.$object->database_db.' < '.$conf->global->DOLICLOUD_INSTANCES_PATH.'/'.$object->username_os.'/'.preg_replace('/_([a-zA-Z0-9]+)$/', '', $object->database_db).'/documents/admin/backup/filetorestore.sql';
	$mysqlrestorecommand='mysql -C -A -u '.$object->username_db.' -p\''.$object->password_db.'\' -h '.$object->hostname_db.' -D '.$object->database_db.' < filetorestore.sql';
	$links.='<span class="fa fa-database"></span> ';
	$links.='Mysql restore database:<br>';
	$links.='<input type="text" id="mysqlrestorecommand" name="mysqlrestorecommand" value="'.$mysqlrestorecommand.'" class="quatrevingtpercent" spellcheck="false"><br>';
	if ($conf->use_javascript_ajax) {
		$links.=ajax_autoselect("mysqlrestorecommand", 0);
	}
	$links.='<br>';

	// Mysql command to block remote ip access (allow only master) or allow any ip.
	$ipofmaster = $_SERVER['SERVER_ADDR'];
	$mysqlblockallowremoteip = '-- Make db login usable from master only'."\n";
	$mysqlblockallowremoteip .= "CREATE USER '".$object->username_db."'@'".$ipofmaster."' IDENTIFIED BY '".$object->password_db."'; GRANT CREATE,CREATE TEMPORARY TABLES,CREATE VIEW,DROP,DELETE,INSERT,SELECT,UPDATE,ALTER,INDEX,LOCK TABLES,REFERENCES,SHOW VIEW ON ".$object->database_db.".* TO '".$object->username_db."'@'".$ipofmaster."';";
	$mysqlblockallowremoteip .= " DROP USER '".$object->username_db."'@'%';";
	$mysqlblockallowremoteip .= "\n";
	$mysqlblockallowremoteip .= "-- Allow db login from any remote ip\n";
	$mysqlblockallowremoteip .= "CREATE USER '".$object->username_db."'@'%' IDENTIFIED BY '".$object->password_db."'; GRANT CREATE,CREATE TEMPORARY TABLES,CREATE VIEW,DROP,DELETE,INSERT,SELECT,UPDATE,ALTER,INDEX,LOCK TABLES,REFERENCES,SHOW VIEW ON ".$object->database_db.".* TO '".$object->username_db."'@'%';";
	$mysqlblockallowremoteip .= " DROP USER '".$object->username_db."'@'".$ipofmaster."';";
	$links.='<span class="fa fa-database"></span> ';
	$links.='Mysql sql command to block/allow remote IP access:<br>';
	$links.='<textarea id="mysqlblockallowremoteip" name="mysqlblockallowremoteip" class="quatrevingtpercent" rows="'.ROWS_6.'" spellcheck="false">'.$mysqlblockallowremoteip.'</textarea>';
	//if ($conf->use_javascript_ajax) $links.=ajax_autoselect("mysqlblockallowremoteip", 0);
	$links.='<br><br>';

	// Rsync to copy Program directory
	$sftprestorestring='rsync -n -v -a --exclude \'conf.php\' --exclude \'*.cache\' htdocs/* '.$object->username_os.'@'.$object->hostname_os.':'.$object->database_db.'/htdocs/';
	$links.='<span class="fa fa-terminal"></span> ';
	$links.='Rsync to copy/overwrite application dir';
	$links.='<span class="opacitymedium"> (remove -n to execute really)</span>:<br>';
	$links.='<input type="text" id="sftprestoreappstring" name="sftprestoreappstring" value="'.$sftprestorestring.'" class="quatrevingtpercent" spellcheck="false"><br>';
	if ($conf->use_javascript_ajax) {
		$links.=ajax_autoselect("sftprestoreappstring", 0);
	}
	$links.='<br>';

	// Rsync to copy Document directory
	$sftprestorestring='rsync -n -v -a --exclude \'*.cache\' documents/* '.$object->username_os.'@'.$object->hostname_os.':'.$object->database_db.'/documents';
	$links.='<span class="fa fa-terminal"></span> ';
	$links.='Rsync to copy/overwrite document dir';
	$links.='<span class="opacitymedium"> (remove -n to execute really)</span>:<br>';
	$links.='<input type="text" id="sftprestorestring" name="sftprestorestring" value="'.$sftprestorestring.'" class="quatrevingtpercent" spellcheck="false"><br>';
	if ($conf->use_javascript_ajax) {
		$links.=ajax_autoselect("sftprestorestring", 0);
	}
	$links.='<br>';

	// Rsync to Deploy module
	$sftpdeploystring='rsync -n -v -a --exclude \'*.cache\' --exclude \'conf\.php\' '.DOL_DATA_ROOT.'/sellyoursaas/git/dir_namemodule/* '.$object->username_os.'@'.$object->hostname_os.':'.$object->database_db.'/htdocs/custom/namemodule';
	$links.='<span class="fa fa-terminal"></span> ';
	$links.='Rsync to install or overwrite module';
	$links.='<span class="opacitymedium"> (to run on the master server, remove -n to execute really)</span>:<br>';
	$links.='<input type="text" id="sftpdeploystring" name="sftpdeploystring" value="'.$sftpdeploystring.'" class="quatrevingtpercent" spellcheck="false"><br>';
	if ($conf->use_javascript_ajax) {
		$links.=ajax_autoselect("sftpdeploystring", 0);
	}
	$links.='<br>';

	// Upgrade link
	$upgradestringtoshow=$upgradestring.' test';
	$links.='<span class="fa fa-arrow-up"></span> ';
	$links.=$langs->trans("UpgradeMainApplication");
	$links.='<span class="opacitymedium"> (to run on the master server, replace "test" with "confirmunlock" to execute really)</span><br>';
	$links.='<input type="text" id="upgradestring" name="upgradestring" value="'.$upgradestringtoshow.'" class="quatrevingtpercent" spellcheck="false"><br>';
	if ($conf->use_javascript_ajax) {
		$links.=ajax_autoselect("upgradestring", 0);
	}
	$links.='<br>';

	// Deploy module command
	// The master unique key is a secret: with "-" it is prompted (read on stdin), so it is not shown here, nor in shell history or ps
	$deploymodulestring = getDolGlobalString('DOLICLOUD_SCRIPTS_PATH').'/deployment_deploy_module.php test PRODUCTREF '.$object->ref_customer.' onlypaid -';
	$links.='<span class="fa fa-cubes"></span> ';
	$links.=$langs->trans("UpgradeAModule");
	$links.='<span class="opacitymedium"> (to run as root on the deployment server, replace "test" with "confirm" to execute really, the master unique key will be prompted)</span><br>';
	$links.='<input type="text" id="deploymodulestring" name="deploymodulestring" value="'.dol_escape_htmltag($deploymodulestring).'" class="quatrevingtpercent" spellcheck="false"><br>';
	if ($conf->use_javascript_ajax) {
		$links.=ajax_autoselect("deploymodulestring", 0);
	}
	$links.='<br>';

	// Purge data
	$purgestringtoshow=$purgestring;
	$links.='<span class="fa fa-eraser"></span> ';
	$links.=$langs->trans("PurgeDataCommand");
	$links.='<span class="opacitymedium"> (to run on the master server, replace "test" with "confirm" to execute really)</span><br>';
	$links.='<input type="text" id="purgestring" name="purgestring" value="'.$purgestringtoshow.'" class="quatrevingtpercent" spellcheck="false"><br>';
	if ($conf->use_javascript_ajax) {
		$links.=ajax_autoselect("purgestring", 0);
	}
	$links.='<br>';

	// Generate certificate on customer domain name
	if (!empty($object->array_options['options_custom_url'])) {
		// doldataroot is only known on the target deployment server (its own /etc/sellyoursaas.conf),
		// never on the master rendering this suggested command - so resolve it in the pasted shell itself,
		// with the same fallback as every action_*.sh script, instead of hardcoding the old default path.
		// Also use ref_customer (the instance's own fqn, e.g. "instancename.withX.domain.com") and the
		// literal "-custom" suffix for the cache filename, matching exactly what action_suspend_unsuspend.sh/
		// action_deploy_undeploy.sh actually name these files ($fqn-custom.*) - hostname_db is unrelated
		// (it defaults to the instance's database server hostname/IP at provisioning time, only ever
		// happening to match ref_customer after a rename), and using the custom domain name itself as the
		// filename suffix instead of "-custom" would never match what the real vhost actually references.
		$generatecertif ='doldataroot=`grep "^doldataroot=" /etc/sellyoursaas.conf | cut -d "=" -f 2`'."\n";
		$generatecertif.='certbot certonly --webroot -w '.$homestring.'/'.$object->database_db.'/htdocs -d '.$object->array_options['options_custom_url']."\n";
		$generatecertif.='ln -fs /etc/letsencrypt/live/'.$object->array_options['options_custom_url'].'/privkey.pem ${doldataroot:-/home/admin/wwwroot/dolibarr_documents}/sellyoursaas_local/crt/'.$object->ref_customer.'-custom.key'."\n";
		$generatecertif.='ln -fs /etc/letsencrypt/live/'.$object->array_options['options_custom_url'].'/cert.pem ${doldataroot:-/home/admin/wwwroot/dolibarr_documents}/sellyoursaas_local/crt/'.$object->ref_customer.'-custom.crt'."\n";
		$generatecertif.='ln -fs /etc/letsencrypt/live/'.$object->array_options['options_custom_url'].'/fullchain.pem ${doldataroot:-/home/admin/wwwroot/dolibarr_documents}/sellyoursaas_local/crt/'.$object->ref_customer.'-custom-intermediate.crt'."\n";
	} else {
		$generatecertif='No custom domain for this instance';
	}
	$links.='<span class="fa fa-certificate"></span> ';
	$links.='Generate SSL certificate for the custom domain '.$object->array_options['options_custom_url'];
	$links.='<span class="opacitymedium"> (to run on the deployment server)</span>';
	$links.='<textarea name="generatecertifstring" id="generatecertifstring" class="centpercent marginleftonly" rows="'.ROWS_4.'" spellcheck="false">';
	//$links.='<input type="text" id="generatecertifstring" name="generatecertifstring" value="'.$generatecertif.'" class="marginleftonly quatrevingtpercent"><br>';
	$links.=$generatecertif;
	$links.='</textarea>';
	//if ($conf->use_javascript_ajax) $links.=ajax_autoselect("generatecertif", 0);
	$links.='<br>';



	// Upgrade link from V1
	/*
	$migratestring='sudo '.$conf->global->DOLICLOUD_SCRIPTS_PATH.'/old_migrate_v1v2.php '.$object->instance.' '.$object->instance.' confirm';
	$links.='Migrate v1 to V2 command line string (remplacer "test" par "confirm" pour exécuter réellement)<br>';
	$links.='<input type="text" id="v1tov2" name="v1tov2" value="'.$migratestring.'" class="marginleftonly quatrevingtpercent"><br>';
	if ($conf->use_javascript_ajax) $links.=ajax_autoselect("v1tov2", 0);
	$links.='<br>';
	*/

	return $links;
}


/**
 * getvalfromkey
 *
 * @param 	DoliDB	$db		Database handler
 * @param 	string	$param	Param
 * @param	string	$val	Val
 * @return	string			Value
 */
function getvalfromkey($db, $param, $val)
{
	$sql ="select ".$param." as val from dolicloud_saasplex.app_instance, dolicloud_saasplex.customer, dolicloud_saasplex.address, dolicloud_saasplex.country_region";
	$sql.=" where dolicloud_saasplex.address.country_id=dolicloud_saasplex.country_region.id AND";
	$sql.=" dolicloud_saasplex.customer.address_id=dolicloud_saasplex.address.id AND dolicloud_saasplex.app_instance.customer_id = dolicloud_saasplex.customer.id AND dolicloud_saasplex.customer.org_name = '".$db->escape($val)."'";
	//print $sql;
	$resql=$db->query($sql);
	if ($resql) {
		$obj=$db->fetch_object($resql);
		$ret=$obj->val;
	} else {
		dol_print_error($db, 'Failed to get key sql='.$sql);
	}
	return $ret;
}


/**
 * Prepare array with list of tabs
 *
 * @param   Object	$object		Object related to tabs
 * @param   string  $prefix     Prefix
 * @return  array				Array of tabs to shoc
 */
function dolicloud_prepare_head($object, $prefix = '')
{
	global $langs, $conf;

	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath('/sellyoursaas/backoffice/instance_links'.$prefix.'.php', 1).'?id='.$object->id;
	$head[$h][1] = $langs->trans("UsefulLinks");
	$head[$h][2] = 'upgrade';
	$h++;

	$head[$h][0] = dol_buildpath('/sellyoursaas/backoffice/instance_users'.$prefix.'.php', 1).'?id='.$object->id;
	$head[$h][1] = $langs->trans("Users");
	$head[$h][2] = 'users';
	$h++;

	$head[$h][0] = dol_buildpath('/sellyoursaas/backoffice/instance_backup'.$prefix.'.php', 1).'?id='.$object->id;
	$head[$h][1] = $langs->trans("Backup");
	$head[$h][2] = 'backup';
	$h++;

	// Show more tabs from modules
	// Entries must be declared in modules descriptor with line
	// $this->tabs = array('entity:+tabname:Title:@mymodule:/mymodule/mypage.php?id=__ID__');   to add new tab
	// $this->tabs = array('entity:-tabname:Title:@mymodule:/mymodule/mypage.php?id=__ID__');   to remove a tab
	complete_head_from_modules($conf, $langs, $object, $head, $h, 'contact');

	return $head;
}

/**
 * Check if Windows system
 *
 * @return boolean  true or false
 */
function is_windows()
{
	return strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
}

/**
 * Check if shell command exists and executable.
 * This function must be used only for command line PHP. The method shell_exec should not available in web context with recommended setup.
 *
 * @param   string  $command    Name of shell command (eg zstd)
 * @return  boolean             true or false
 */
function command_exists($command)
{
	$test = is_windows() ? "where" : "which";
	return is_executable(trim(exec("$test $command")));
}

/**
 * Update instance info by connecting to it and getting some info like version, list of modules, last admin user/pass, etc.
 * Saving data is also done if something has changed.
 * It also sets ->nbofusers from the qty of the contract line with the 'User' resource (value refreshed by the 'refresh' action).
 *
 * @param	Object	$object		Object instance to update
 * @return 	int					Return <0if KO, >0 if OK
 */
function updateInstanceInfo($object)
{
	global $user, $langs, $conf, $db;

	$error = 0;

	$hostname_db  = $object->array_options['options_hostname_db'];
	$username_db  = $object->array_options['options_username_db'];
	$password_db  = $object->array_options['options_password_db'];
	$database_db  = $object->array_options['options_database_db'];
	$port_db      = (!empty($object->array_options['options_port_db']) ? $object->array_options['options_port_db'] : 3306);
	$prefix_db    = (!empty($object->array_options['options_prefix_db']) ? $object->array_options['options_prefix_db'] : 'llx_');
	$hostname_os  = $object->array_options['options_hostname_os'];
	$username_os  = $object->array_options['options_username_os'];
	$password_os  = $object->array_options['options_password_os'];
	$version      = $object->array_options['options_instanceversion'];
	$username_web = $object->thirdparty->email;
	$password_web = $object->thirdparty->array_options['options_password'];
	$type_db = $conf->db->type;

	$tmp = explode('.', $object->ref_customer, 2);

	$object->instance = $tmp[0];
	$object->hostname_db  = $hostname_db;
	$object->username_db  = $username_db;
	$object->password_db  = $password_db;
	$object->database_db  = $database_db;
	$object->port_db      = $port_db;
	$object->prefix_db    = $prefix_db;
	$object->username_os  = $username_os;
	$object->password_os  = $password_os;
	$object->hostname_os  = $hostname_os;
	$object->version      = $version;
	$object->username_web = $username_web;
	$object->password_web = $password_web;

	// Set the nb of users from the qty of contract lines with the 'User' resource (qty is the value refreshed by the 'refresh' action)
	dol_include_once('/sellyoursaas/lib/sellyoursaas.lib.php');
	$tmpdataofcontract = sellyoursaasGetExpirationDate($object, 0);
	$object->nbofusers = $tmpdataofcontract['nbusers'];

	// Connect to remote instance
	$newdb = getDoliDBInstance($type_db, $hostname_db, $username_db, $password_db, $database_db, $port_db);
	$newdb->prefix_db = $prefix_db;

	$savetodo = 0;
	$stringofversion = '';
	$stringoflistofmodules = '';

	$lastloginadmin = '';
	$lastpassadmin = '';
	$other_informations = array();

	if (is_object($newdb) && $newdb->connected) {
		// Get $lastloginadmin, $lastpassadmin, $stringoflistofmodules
		$stringoflistofmodules='';

		// Define actions specific to some deployed applications (off by default).
		$fordolibarr = getDolGlobalString('SELLYOURSAAS_ALLOW_DOLIBARR_SPECIFIC') ? 1 : 0;
		$forglpi = 0;
		if (preg_match('/glpi.*\.cloud/', $object->ref_customer)) {
			$fordolibarr = 0;
			$forglpi = 1;
		}

		// Get user/pass of last admin user
		if (!empty($fordolibarr)) {
			// TODO Put the definition of sql to get last used admin user into the package.
			$sql="SELECT login, pass FROM ".$prefix_db."user WHERE admin = 1 ORDER BY statut DESC, datelastlogin DESC LIMIT 1";
			if (preg_match('/glpi.*\.cloud/', $object->ref_customer)) {
				$sql="SELECT name as login, password as pass FROM glpi_users WHERE 1 = 1 ORDER BY is_active DESC, last_login DESC LIMIT 1";
			}

			$resql=$newdb->query($sql);
			if ($resql) {
				$obj = $newdb->fetch_object($resql);
				$object->lastlogin_admin = $obj->login;
				$object->lastpass_admin = $obj->pass;
				$lastloginadmin = $object->lastlogin_admin;
				$lastpassadmin = $object->lastpass_admin;
			} else {
				setEventMessages('Success to connect to server, but failed to read last admin/pass user: '.$newdb->lasterror(), null, 'errors');
			}
		}

		// Get user/pass of last admin user
		if (!empty($forglpi)) {
			// TODO Put the definition of sql to get last used admin user into the package.
			$sql="SELECT name as login, password as pass FROM glpi_users WHERE 1 = 1 ORDER BY is_active DESC, last_login DESC LIMIT 1";

			$resql=$newdb->query($sql);
			if ($resql) {
				$obj = $newdb->fetch_object($resql);
				if ($obj) {
					$object->lastlogin_admin = $obj->login;
					$object->lastpass_admin = $obj->pass;
					$lastloginadmin = $object->lastlogin_admin;
					$lastpassadmin = $object->lastpass_admin;
				}

				$newdb->free($resql);
			} else {
				setEventMessages('Success to connect to server, but failed to read last admin/pass user: '.$newdb->lasterror(), null, 'errors');
			}
		}

		// Replace __INSTANCEDBPREFIX__
		$substitarray = array(
			'__INSTANCEDBPREFIX__' => $prefix_db
		);

		// Get $stringofversion and $stringoflistofmodules
		$formula = '';
		$sqltogetpackage = 'SELECT p.version_formula FROM '.$db->prefix().'packages as p, '.$db->prefix().'contratdet as cd, '.$db->prefix().'product_extrafields as pe';
		$sqltogetpackage .= ' WHERE cd.fk_contrat = '.((int) $object->id);
		$sqltogetpackage .= ' AND cd.fk_product = pe.fk_object';
		$sqltogetpackage .= " AND pe.app_or_option = 'app'";
		$sqltogetpackage .= ' AND pe.package = p.rowid';
		$sqltogetpackage .= ' LIMIT 1';		// We should always have only one contract line with type 'app', so one line linked to a package with a version_formula.

		$resqltogetpackage = $db->query($sqltogetpackage);
		if ($resqltogetpackage) {
			$obj = $db->fetch_object($resqltogetpackage);
			if ($obj) {
				$formula = $obj->version_formula;
			}
		} else {
			setEventMessages('Failed to execute SQL: '.$db->lasterror(), null, 'warnings');
			$error++;
		}
		if (preg_match('/SQL:/', $formula)) {
			// Set $stringofversion with result of sql defined into formula to get version of instance. This sql must return a field "version" and a field "name" (name of version).
			$formula = preg_replace('/SQL:/', '', $formula);
			$formula = make_substitutions($formula, $substitarray);
			// 'MAIN_VERSION_LAST_UPGRADE='.$confinstance->global->MAIN_VERSION_LAST_UPGRADE;
			$resqlformula = $newdb->query($formula);

			if ($resqlformula) {
				$num = $newdb->num_rows($resqlformula);

				$i=0;
				while ($i < $num) {
					$obj = $newdb->fetch_object($resqlformula);
					$stringofversion .= ($i > 0 ? ' / ' : '');
					if ($obj) {
						$stringofversion .= $obj->name.'='.$obj->version;
					} else {
						$stringofversion .= $langs->trans("Unknown");
					}
					$i++;
				}

				$object->version = $stringofversion;

				if ($stringofversion && $stringofversion != $object->array_options['options_instanceversion']) {
					$savetodo = 1;
					$object->array_options['options_instanceversion'] = $stringofversion;	// Version has changed, we must save it.
				}
			} else {
				setEventMessages('Failed to execute SQL: '.$newdb->lasterror(), null, 'warnings');
				$error++;
			}
		}

		if ($fordolibarr) {
			// Set ->modulesenabled with list of enabled modules
			$confinstance = new Conf();
			$confinstance->setValues($newdb);
			// Define $stringoflistofmodules
			// TODO Put the definition in a sql into package after formula
			$i=0;
			foreach ($confinstance->global as $key => $val) {
				if (preg_match('/^MAIN_MODULE_[^_]+$/', $key) && ! empty($val)) {
					if ($i > 0) {
						$stringoflistofmodules .= ', ';
					}
					$stringoflistofmodules .= preg_replace('/^MAIN_MODULE_/', '', $key);
					$i++;
				}
			}

			$object->modulesenabled = $stringoflistofmodules;

			/* property not yet stored into database, so we don't persist it */
			if ($stringoflistofmodules && $stringoflistofmodules != $object->array_options['options_instancemodules']) {
				$savetodo = 1;
				$object->array_options['options_instancemodules'] = $stringoflistofmodules;	// Version has changed, we must save it.
			}
		}

		// Get other information from database
		$other_informations = array();
		$formula = '';
		$sqltogetpackage = 'SELECT p.otherinformations_formula FROM '.$db->prefix().'packages as p, '.$db->prefix().'contratdet as cd, '.$db->prefix().'product_extrafields as pe';
		$sqltogetpackage .= ' WHERE cd.fk_contrat = '.((int) $object->id);
		$sqltogetpackage .= ' AND cd.fk_product = pe.fk_object';
		$sqltogetpackage .= " AND pe.app_or_option = 'app'";
		$sqltogetpackage .= ' AND pe.package = p.rowid';
		$sqltogetpackage .= ' LIMIT 1';		// We should always have only one contract line with type 'app', so one line linked to a package with a version_formula.

		$resqltogetpackage = $db->query($sqltogetpackage);
		if ($resqltogetpackage) {
			$obj = $db->fetch_object($resqltogetpackage);
			if ($obj) {
				$formula = $obj->otherinformations_formula;
			}
		} else {
			setEventMessages('Failed to execute SQL: '.$db->lasterror(), null, 'warnings');
			$error++;
		}

		if (preg_match('/SQL:/', $formula)) {
			// Set $stringofversion with result of sql defined into formula to get version of instance. This sql must return a field "version" and a field "name" (name of version).
			$formula = preg_replace('/SQL:/', '', $formula);
			$formula = make_substitutions($formula, $substitarray);
			$resqlformula = $newdb->query($formula);

			if ($resqlformula) {
				$num = $newdb->num_rows($resqlformula);

				$i=0;
				while ($i < $num) {
					$obj = $newdb->fetch_object($resqlformula);
					$other_informations[$obj->name] = $obj->value;
					$i++;
				}
			} else {
				setEventMessages('Failed to execute SQL: '.$newdb->lasterror(), null, 'warnings');
				$error++;
			}
		}
	}

	// We have value that has changed, we saved them
	if ($savetodo) {
		$object->update($user, 1);
	}

	if ($error) {
		return -1;
	} else {
		return array("lastloginadmin" => $lastloginadmin, "lastpassadmin" => $lastpassadmin, "other_informations"=>$other_informations);
	}
}
