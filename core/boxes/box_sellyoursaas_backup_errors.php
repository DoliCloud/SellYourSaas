<?php
/* Copyright (C) 2005      Christophe
 * Copyright (C) 2005-2013 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2005-2009 Regis Houssin        <regis.houssin@inodbox.com>
 * Copyright (C) 2013      Juanjo Menent        <jmenent@2byte.es>
 * Copyright (C) 2015      Frederic France      <frederic.france@free.fr>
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
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 *      \file       htdocs/core/boxes/box_sellyoursaas_backup_errors.php
 *      \ingroup    sellyoursaas
 *      \brief      Box to display backups in errors
 */
include_once DOL_DOCUMENT_ROOT.'/core/boxes/modules_boxes.php';
include_once DOL_DOCUMENT_ROOT.'/compta/bank/class/account.class.php';


/**
 * Class to manage the box to show bank accounts
 */
class box_sellyoursaas_backup_errors extends ModeleBoxes
{
	public $boxcode  = "sellyoursaasbackuperrors";

	public $boximg   = "sellyoursaas@sellyoursaas";

	public $boxlabel = "BoxTitleSellyoursaas";

	/**
	 * @var string Box language file if it needs a specific language file.
	 */
	public $lang = 'sellyoursaas@sellyoursaas';

	public $depends  = array("sellyoursaas"); // Box active if module sellyoursaas active

	public $enabled = 1;


	/**
	 *  Constructor
	 *
	 *  @param  DoliDB	$db      	Database handler
	 *  @param	string	$param		More parameters
	 */
	public function __construct($db, $param = '')
	{
		global $user;

		parent::__construct($db, $param);

		$this->hidden = !$user->hasRight('sellyoursaas', 'read');
	}

	/**
	 *  Load data into info_box_contents array to show array later.
	 *
	 *  @param	int		$max        Maximum number of records to load
	 *  @return	void
	 */
	public function loadBox($max = 5)
	{
		global $user, $langs;

		require_once DOL_DOCUMENT_ROOT.'/core/lib/date.lib.php';
		require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';

		$langs->loadLangs(array("sellyoursaas@sellyoursaas", "other"));

		$this->max = $max;

		$this->info_box_head = array('text' => $langs->trans("BoxTitleSellyoursaas"));
		$error = 0;

		dol_syslog(get_class($this)."::loadBox", LOG_DEBUG);

		if ($user->hasRight('sellyoursaas', 'read')) {
			$nbinstancebackuperror = 0;
			$nbinstanceremotebackuperror = 0;

			$modearray = array("", "remote");
			foreach ($modearray as $mode) {
				$sql = "SELECT c.ref_customer as status,";
				$sql .= " ce.latestbackup".$mode."_date as datetry, ce.latestbackup".$mode."_date_ok as dateok";
				$sql .= " FROM ".$this->db->prefix()."contrat as c, ".$this->db->prefix()."contrat_extrafields as ce";
				$sql .= " WHERE ce.fk_object = c.rowid";
				$sql .= " AND ce.deployment_status IN ('done', 'processing')";
				$sql .= " AND (ce.suspendmaintenance_message IS NULL OR ce.suspendmaintenance_message NOT LIKE 'http%')";	// Not a redirection instance
				$sql .= " AND ce.latestbackup".$mode."_status = 'KO'";

				$resql = $this->db->query($sql);
				if ($resql) {
					while ($obj = $this->db->fetch_object($resql)) {
						// Faire le test pour savoir si oui ou non > 48 dernière reussite
						$datetry = $this->db->jdate($obj->datetry);
						$dateok = $this->db->jdate($obj->dateok);
						$datetryminus2day = dol_time_plus_duree($datetry, -2, "d");
						if ($datetryminus2day > $dateok) {
							if ($mode != "") {
								$nbinstanceremotebackuperror++;
							} else {
								$nbinstancebackuperror++;
							}
						}
					}
				} else {
					$error++;
				}
				$this->db->free($resql);
			}

			// Number of deployments in error: still 'processing' after the max delay (same rule as in myaccount/register_instance.php)
			$maxdelayfordeployment = getDolGlobalInt('SELLYOURSAAS_MAXDELAYFORDEPLOYMENTINPROGRESS', 3600);
			if ($maxdelayfordeployment <= 0) {
				$maxdelayfordeployment = 3600;
			}
			$nbdeploymenterror = 0;
			$sql = "SELECT COUNT(c.rowid) as nb";
			$sql .= " FROM ".$this->db->prefix()."contrat as c, ".$this->db->prefix()."contrat_extrafields as ce";
			$sql .= " WHERE ce.fk_object = c.rowid";
			$sql .= " AND c.entity IN (".getEntity('contract').")";
			$sql .= " AND ce.deployment_status = 'processing'";
			$sql .= " AND (ce.deployment_date_start IS NULL OR ce.deployment_date_start < '".$this->db->idate(dol_now() - $maxdelayfordeployment)."')";

			$resql = $this->db->query($sql);
			if ($resql) {
				$obj = $this->db->fetch_object($resql);
				if ($obj) {
					$nbdeploymenterror = (int) $obj->nb;
				}
			} else {
				$error++;
			}
			$this->db->free($resql);

			$nbpendingreseller = 0;
			$sql = "SELECT COUNT(s.rowid) as nb";
			$sql .= " FROM ".$this->db->prefix()."societe as s, ".$this->db->prefix()."societe_extrafields as se";
			$sql .= " WHERE se.fk_object = s.rowid";
			$sql .= " AND se.date_apply_for_reseller > '2000-01-01'";
			$sql .= " AND NOT EXISTS (SELECT * FROM ".$this->db->prefix().'categorie_fournisseur as cf WHERE cf.fk_soc = s.rowid AND cf.fk_categorie = '.getDolGlobalInt("SELLYOURSAAS_DEFAULT_RESELLER_CATEG").")";

			$resql = $this->db->query($sql);
			if ($resql) {
				$obj = $this->db->fetch_object($resql);
				if ($obj) {
					$nbpendingreseller = $obj->nb;
				}
			} else {
				$error++;
			}
			$this->db->free($resql);

			// Start dates for the count of invoices with mixed VAT rates (default is today - 1 month, kept in session)
			$defaultdatemixedvat = dol_time_plus_duree(dol_get_first_hour(dol_now(), 'tzuserrel'), -1, 'm');
			$datemixedvatsince = '';
			if (GETPOSTISSET('mixedvatsinceyear') || !empty($_SESSION['DOLDATE_boxmixedvatsince_year'])) {
				$datemixedvatsince = GETPOSTDATE('mixedvatsince', '', 'tzuserrel', 'boxmixedvatsince');
			}
			if (empty($datemixedvatsince)) {
				$datemixedvatsince = $defaultdatemixedvat;
			}
			$datemixedvatrecsince = '';
			if (GETPOSTISSET('mixedvatrecsinceyear') || !empty($_SESSION['DOLDATE_boxmixedvatrecsince_year'])) {
				$datemixedvatrecsince = GETPOSTDATE('mixedvatrecsince', '', 'tzuserrel', 'boxmixedvatrecsince');
			}
			if (empty($datemixedvatrecsince)) {
				$datemixedvatrecsince = $defaultdatemixedvat;
			}

			$nbinvoicesmixedvat = 0;
			$sql = "SELECT COUNT(*) as nb";
			$sql .= " FROM (";
			$sql .= " SELECT fd.fk_facture";
			$sql .= " FROM ".$this->db->prefix()."facture as f, ".$this->db->prefix()."facturedet as fd";
			$sql .= " WHERE fd.fk_facture = f.rowid";
			$sql .= " AND f.entity IN (".getEntity('facture').")";
			$sql .= " AND f.datef >= '".$this->db->idate($datemixedvatsince)."'";
			$sql .= " GROUP BY fd.fk_facture";
			$sql .= " HAVING COUNT(DISTINCT fd.tva_tx) > 1";
			$sql .= " ) as tcount";

			$resql = $this->db->query($sql);
			if ($resql) {
				$obj = $this->db->fetch_object($resql);
				if ($obj) {
					$nbinvoicesmixedvat = $obj->nb;
				}
			} else {
				$error++;
			}
			$this->db->free($resql);

			$nbinvoicerecmixedvat = 0;
			$sql = "SELECT COUNT(*) as nb";
			$sql .= " FROM (";
			$sql .= " SELECT fd.fk_facture";
			$sql .= " FROM ".$this->db->prefix()."facture_rec as f, ".$this->db->prefix()."facturedet_rec as fd";
			$sql .= " WHERE fd.fk_facture = f.rowid";
			$sql .= " AND f.entity IN (".getEntity('invoice').")";
			$sql .= " AND f.date_when >= '".$this->db->idate($datemixedvatrecsince)."'";
			$sql .= " GROUP BY fd.fk_facture";
			$sql .= " HAVING COUNT(DISTINCT fd.tva_tx) > 1";
			$sql .= " ) as tcount";

			$resql = $this->db->query($sql);
			if ($resql) {
				$obj = $this->db->fetch_object($resql);
				if ($obj) {
					$nbinvoicerecmixedvat = $obj->nb;
				}
			} else {
				$error++;
			}
			$this->db->free($resql);


			if (!$error) {
				$form = new Form($this->db);

				// Line for information on local backup
				$textbackup = "";
				if (!$nbinstancebackuperror) {
					$textbackup .= '<div class="badge badge-status4 nounderline">'.$nbinstancebackuperror.'</div>';
				} else {
					$textbackup .= '<div class="badge badge-danger nounderlineimp"><i class="fa fa-exclamation-triangle"></i> '.$nbinstancebackuperror.'</div>';
				}
				$line = 0;
				$this->info_box_contents[$line][] = array(
					'td' => 'width="16"',
					'url' => DOL_URL_ROOT."/contrat/list.php?search_options_latestbackup_status=KO&search_options_deployment_status=processing%2Cdone&sortfield=ef.latestbackup_date&sortorder=asc",
					'logo' => 'contract',
					'tooltip' => $langs->trans("NbPersistentErrorLocalBackup"),
				);
				$this->info_box_contents[$line][] = array(
					'td' => '',
					'text' => $langs->trans("NbPersistentErrorLocalBackup"),
					'tooltip' => $langs->trans("NbPersistentErrorLocalBackup"),
				);
				$this->info_box_contents[$line][] = array(
					'td' => 'class="right"',
					'text' => $textbackup,
					'url' =>  DOL_URL_ROOT."/contrat/list.php?search_options_latestbackup_status=KO&search_options_deployment_status=processing%2Cdone&sortfield=ef.latestbackup_date&sortorder=asc",
					'tooltip' => $langs->trans("NbPersistentErrorLocalBackup"),
				);

				// Line for information on remote backup
				$textremotebackup = "";
				if (!$nbinstanceremotebackuperror) {
					$textremotebackup .= '<div class="badge badge-status4 nounderline">'.$nbinstanceremotebackuperror.'</div>';
				} else {
					$textremotebackup .= '<div class="badge badge-danger nounderlineimp"><i class="fa fa-exclamation-triangle"></i> '.$nbinstanceremotebackuperror.'</div>';
				}
				$line++;
				$this->info_box_contents[$line][] = array(
					'td' => 'width="16"',
					'url' => DOL_URL_ROOT."/contrat/list.php?search_options_latestbackupremote_status=KO&search_options_deployment_status=processing%2Cdone&sortfield=ef.latestbackupremote_date&sortorder=asc",
					'logo' => 'contract',
					'tooltip' => $langs->trans("NbPersistentErrorRemoteBackup"),
				);
				$this->info_box_contents[$line][] = array(
					'td' => '',
					'text' => $langs->trans("NbPersistentErrorRemoteBackup"),
					'tooltip' => $langs->trans("NbPersistentErrorRemoteBackup"),
				);
				$this->info_box_contents[$line][] = array(
					'td' => 'class="right"',
					'text' => $textremotebackup,
					'url' =>  DOL_URL_ROOT."/contrat/list.php?search_options_latestbackupremote_status=KO&search_options_deployment_status=processing%2Cdone&sortfield=ef.latestbackupremote_date&sortorder=asc",
					'tooltip' => $langs->trans("NbPersistentErrorRemoteBackup"),
				);

				// Line for information on deployments in error
				$textdeploymenterror = "";
				if (!$nbdeploymenterror) {
					$textdeploymenterror .= '<div class="badge badge-status4 nounderline">'.$nbdeploymenterror.'</div>';
				} else {
					$textdeploymenterror .= '<div class="badge badge-danger nounderlineimp"><i class="fa fa-exclamation-triangle"></i> '.$nbdeploymenterror.'</div>';
				}
				$urldeploymenterror = DOL_URL_ROOT."/contrat/list.php?search_options_deployment_status[]=processing&sortfield=ef.deployment_date_start&sortorder=asc";
				$line++;
				$this->info_box_contents[$line][] = array(
					'td' => 'width="16"',
					'url' => $urldeploymenterror,
					'logo' => 'contract',
					'tooltip' => $langs->trans("NbOfDeploymentsInErrorDesc", (string) round($maxdelayfordeployment / 60)),
				);
				$this->info_box_contents[$line][] = array(
					'td' => '',
					'text' => $langs->trans("NbOfDeploymentsInError"),
					'tooltip' => $langs->trans("NbOfDeploymentsInErrorDesc", (string) round($maxdelayfordeployment / 60)),
				);
				$this->info_box_contents[$line][] = array(
					'td' => 'class="right"',
					'text' => $textdeploymenterror,
					'url' => $urldeploymenterror,
					'tooltip' => $langs->trans("NbOfDeploymentsInErrorDesc", (string) round($maxdelayfordeployment / 60)),
				);

				// Line for information on pending reseller
				if (getDolGlobalString("SELLYOURSAAS_ALLOW_RESELLER_PROGRAM")) {
					$textpendingreseller = "";
					if (!$nbpendingreseller) {
						$textpendingreseller .= '<div class="badge badge-status4 nounderline">'.$nbpendingreseller.'</div>';
					} else {
						$textpendingreseller .= '<div class="badge badge-warning nounderlineimp"><i class="fa fa-exclamation-triangle"></i> '.$nbpendingreseller.'</div>';
					}
					$line++;
					$this->info_box_contents[$line][] = array(
						'td' => 'width="16"',
						'url' =>  DOL_URL_ROOT."/societe/list.php?contextpage=sellyoursaasresellers&search_categ_sup=-2&search_options_date_apply_for_reseller_startday=1&search_options_date_apply_for_reseller_startmonth=1&search_options_date_apply_for_reseller_startyear=2000",
						'logo' => 'company',
						'tooltip' => $langs->trans("NbOfPendingReseller"),
					);
					$this->info_box_contents[$line][] = array(
						'td' => '',
						'text' => $langs->trans("NbOfPendingReseller"),
						'tooltip' => $langs->trans("NbOfPendingReseller"),
					);
					$this->info_box_contents[$line][] = array(
						'td' => 'class="right"',
						'text' => $textpendingreseller,
						'url' =>  DOL_URL_ROOT."/societe/list.php?contextpage=sellyoursaasresellers&search_categ_sup=-2&search_options_date_apply_for_reseller_startday=1&search_options_date_apply_for_reseller_startmonth=1&search_options_date_apply_for_reseller_startyear=2000",
						'tooltip' => $langs->trans("NbOfPendingReseller"),
					);
				}

				// Line for information on invoices with mixed VAT rates
				$textinvoicesmixedvat = "";
				if (!$nbinvoicesmixedvat) {
					$textinvoicesmixedvat .= '<div class="badge badge-status4 nounderline">'.$nbinvoicesmixedvat.'</div>';
				} else {
					$textinvoicesmixedvat .= '<div class="badge badge-danger nounderlineimp"><i class="fa fa-exclamation-triangle"></i> '.$nbinvoicesmixedvat.'</div>';
				}
				$line++;
				$this->info_box_contents[$line][] = array(
					'td' => 'width="16"',
					'url' => dol_buildpath('/sellyoursaas/invoices_list_mixedvat.php', 1),
					'logo' => 'bill',
					'tooltip' => $langs->trans("InvoicesWithMixedVATRates"),
					);
				$textmixedvatsince = '<form method="GET" action="'.dolPrintHTMLForAttribute($_SERVER["PHP_SELF"]).'" class="inline-block">';
				$textmixedvatsince .= $langs->trans("InvoicesWithMixedVATRatesSince").' ';
				$textmixedvatsince .= $form->selectDate($datemixedvatsince, 'mixedvatsince', 0, 0, 0, '', 1, 0, 0, '', '', '', '', 1, '', '', 'tzuserrel');
				$textmixedvatsince .= ' <button type="submit" class="button buttongen nominwidth nomargintop nomarginbottom nomarginleft nomarginright">'.$langs->trans("Refresh").'</button>';
				$textmixedvatsince .= '</form>';
				$this->info_box_contents[$line][] = array(
					'td' => 'class="nopaddingtopimp nopaddingbottomimp"',
					'text' => $textmixedvatsince,
					'asis' => 1,
					'tooltip' => $langs->trans("InvoicesWithMixedVATRates"),
					);
				$this->info_box_contents[$line][] = array(
					'td' => 'class="right"',
					'text' => $textinvoicesmixedvat,
					'url' => dol_buildpath('/sellyoursaas/invoices_list_mixedvat.php', 1),
					'tooltip' => $langs->trans("InvoicesWithMixedVATRates"),
					);

				// Line for information on recurring invoices with mixed VAT rates
				$textinvoicerecmixedvat = "";
				if (!$nbinvoicerecmixedvat) {
					$textinvoicerecmixedvat .= '<div class="badge badge-status4 nounderline">'.$nbinvoicerecmixedvat.'</div>';
				} else {
					$textinvoicerecmixedvat .= '<div class="badge badge-danger nounderlineimp"><i class="fa fa-exclamation-triangle"></i> '.$nbinvoicerecmixedvat.'</div>';
				}
				$line++;
				$this->info_box_contents[$line][] = array(
					'td' => 'width="16"',
					'url' => dol_buildpath('/sellyoursaas/invoices_list_mixedvat.php', 1).'?mode=rec',
					'logo' => 'bill',
					'tooltip' => $langs->trans("RecurringInvoicesWithMixedVATRates"),
					);
				$textmixedvatsince = '<form method="GET" action="'.dolPrintHTMLForAttribute($_SERVER["PHP_SELF"]).'" class="inline-block">';
				$textmixedvatsince .= $langs->trans("RecurringInvoicesWithMixedVATRatesSince").' ';
				$textmixedvatsince .= $form->selectDate($datemixedvatrecsince, 'mixedvatrecsince', 0, 0, 0, '', 1, 0, 0, '', '', '', '', 1, '', '', 'tzuserrel');
				$textmixedvatsince .= ' <button type="submit" class="button buttongen nominwidth nomargintop nomarginbottom nomarginleft nomarginright">'.$langs->trans("Refresh").'</button>';
				$textmixedvatsince .= '</form>';
				$this->info_box_contents[$line][] = array(
					'td' => 'class="nopaddingtopimp nopaddingbottomimp"',
					'text' => $textmixedvatsince,
					'asis' => 1,
					'tooltip' => $langs->trans("RecurringInvoicesWithMixedVATRates"),
					);
				$this->info_box_contents[$line][] = array(
					'td' => 'class="right"',
					'text' => $textinvoicerecmixedvat,
					'url' => dol_buildpath('/sellyoursaas/invoices_list_mixedvat.php', 1).'?mode=rec',
					'tooltip' => $langs->trans("RecurringInvoicesWithMixedVATRates"),
					);
			} else {
				$this->info_box_contents[0][0] = array(
					'td' => '',
					'maxlength'=>500,
					'text' => ($this->db->error().' sql='.$sql),
				);
			}
		} else {
			$this->info_box_contents[0][0] = array(
				'td' => 'class="nohover left"',
				'text' => '<span class="opacitymedium">'.$langs->trans("ReadPermissionNotAllowed").'</span>'
			);
		}
	}

	/**
	 *  Method to show box
	 *
	 *  @param  array   $head       Array with properties of box title
	 *  @param  array   $contents   Array with properties of box lines
	 *  @param  int     $nooutput   No print, only return string
	 *  @return string
	 */
	public function showBox($head = null, $contents = null, $nooutput = 0)
	{
		return parent::showBox($this->info_box_head, $this->info_box_contents, $nooutput);
	}
}
