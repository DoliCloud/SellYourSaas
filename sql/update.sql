-- Script run each time the module is enabled (Dolibarr runs sql/update*.sql from
-- DolibarrModules::_load_tables(), after llx_*.sql, llx_*.key.sql and data*.sql).
-- It must stay idempotent: errors like "column/table/key already exists", "no such
-- table/field" and "no index to drop" are ignored by run_sql(), but UPDATE requests
-- must be safe to replay.
-- Keep the SQL content identical to dolibarr_allversions.sql, which is still run by
-- Dolibarr's install/upgrade.php.
--
-- To restrict request to Mysql version x.y minimum use -- VMYSQLx.y
-- To restrict request to Pgsql version x.y minimum use -- VPGSQLx.y
-- To rename a table:       ALTER TABLE llx_table RENAME TO llx_table_new;
-- To add a column:         ALTER TABLE llx_table ADD COLUMN newcol varchar(60) NOT NULL DEFAULT '0' AFTER existingcol;
-- To rename a column:      ALTER TABLE llx_table CHANGE COLUMN oldname newname varchar(60);
-- To drop a column:        ALTER TABLE llx_table DROP COLUMN oldname;
-- To change type of field: ALTER TABLE llx_table MODIFY COLUMN name varchar(60);
-- To drop a foreign key:   ALTER TABLE llx_table DROP FOREIGN KEY fk_name;
-- To create a unique index ALTER TABLE llx_table ADD UNIQUE INDEX uk_table_field (field);
-- To drop an index:        -- VMYSQL4.1 DROP INDEX nomindex on llx_table;
-- To drop an index:        -- VPGSQL8.2 DROP INDEX nomindex;
-- To make pk to be auto increment (mysql):
-- -- VMYSQL4.3 ALTER TABLE llx_table ADD PRIMARY KEY(rowid);
-- -- VMYSQL4.3 ALTER TABLE llx_table CHANGE COLUMN rowid rowid INTEGER NOT NULL AUTO_INCREMENT;
-- To make pk to be auto increment (postgres):
-- -- VPGSQL8.2 CREATE SEQUENCE llx_table_rowid_seq OWNED BY llx_table.rowid;
-- -- VPGSQL8.2 ALTER TABLE llx_table ADD PRIMARY KEY (rowid);
-- -- VPGSQL8.2 ALTER TABLE llx_table ALTER COLUMN rowid SET DEFAULT nextval('llx_table_rowid_seq');
-- -- VPGSQL8.2 SELECT setval('llx_table_rowid_seq', MAX(rowid)) FROM llx_table;
-- To set a field as NULL:                     -- VMYSQL4.3 ALTER TABLE llx_table MODIFY COLUMN name varchar(60) NULL;
-- To set a field as NULL:                     -- VPGSQL8.2 ALTER TABLE llx_table ALTER COLUMN name DROP NOT NULL;
-- To set a field as NOT NULL:                 -- VMYSQL4.3 ALTER TABLE llx_table MODIFY COLUMN name varchar(60) NOT NULL;
-- To set a field as NOT NULL:                 -- VPGSQL8.2 ALTER TABLE llx_table ALTER COLUMN name SET NOT NULL;
-- To set a field as default NULL:             -- VPGSQL8.2 ALTER TABLE llx_table ALTER COLUMN name SET DEFAULT NULL;
-- Note: fields with type BLOB/TEXT can't have default value.
-- To rebuild sequence for postgresql after insert by forcing id autoincrement fields:
-- -- VPGSQL8.2 SELECT dol_util_rebuild_sequences();



--update llx_societe_rib set card_type = 'mastercard' where card_type = 'MasterCard';
--update llx_societe_rib set card_type = 'amex' where card_type = 'American express';
--update llx_societe_rib set card_type = 'visa' where card_type = 'Visa';


ALTER TABLE llx_packages ADD COLUMN cliafterpaid text;
ALTER TABLE llx_packages ADD COLUMN sqlafterpaid text;
ALTER TABLE llx_packages ADD COLUMN sqlpasswordreset text;
ALTER TABLE llx_packages ADD COLUMN sqlafterundeployoption text;



CREATE TABLE llx_sellyoursaas_blacklistcontent(
	-- BEGIN MODULEBUILDER FIELDS
	rowid integer AUTO_INCREMENT PRIMARY KEY NOT NULL,
	entity integer DEFAULT 1 NOT NULL,
	content varchar(128) NOT NULL,
	date_creation datetime NOT NULL,
	tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	status integer DEFAULT 1 NOT NULL
	-- END MODULEBUILDER FIELDS
) ENGINE=innodb;


CREATE TABLE llx_sellyoursaas_blacklistfrom(
	-- BEGIN MODULEBUILDER FIELDS
	rowid integer AUTO_INCREMENT PRIMARY KEY NOT NULL,
	entity integer DEFAULT 1 NOT NULL,
	content varchar(128) NOT NULL,
	date_creation datetime NOT NULL,
	tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	status integer DEFAULT 1 NOT NULL
	-- END MODULEBUILDER FIELDS
) ENGINE=innodb;



CREATE TABLE llx_sellyoursaas_blacklistip(
	-- BEGIN MODULEBUILDER FIELDS
	rowid integer AUTO_INCREMENT PRIMARY KEY NOT NULL,
	entity integer DEFAULT 1 NOT NULL,
	content varchar(128) NOT NULL,
	date_creation datetime NOT NULL,
	tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	status integer DEFAULT 1 NOT NULL
	-- END MODULEBUILDER FIELDS
) ENGINE=innodb;





CREATE TABLE llx_sellyoursaas_blacklistto(
	-- BEGIN MODULEBUILDER FIELDS
	rowid integer AUTO_INCREMENT PRIMARY KEY NOT NULL,
	entity integer DEFAULT 1 NOT NULL,
	content varchar(128) NOT NULL,
	date_creation datetime NOT NULL,
	tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	status integer DEFAULT 1 NOT NULL
	-- END MODULEBUILDER FIELDS
) ENGINE=innodb;



CREATE TABLE llx_sellyoursaas_blacklistdir(
	-- BEGIN MODULEBUILDER FIELDS
	rowid integer AUTO_INCREMENT PRIMARY KEY NOT NULL,
	entity integer DEFAULT 1 NOT NULL,
	content varchar(128) NOT NULL,
	noblacklistif varchar(255),
	date_creation datetime NOT NULL,
	tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	status integer DEFAULT 1 NOT NULL
	-- END MODULEBUILDER FIELDS
) ENGINE=innodb;

CREATE TABLE llx_sellyoursaas_deploymentserver(
	-- BEGIN MODULEBUILDER FIELDS
	rowid integer AUTO_INCREMENT PRIMARY KEY NOT NULL,
	ref varchar(128) NOT NULL,
	hostname varchar(64),
	label varchar(64),
	entity integer DEFAULT 1 NOT NULL,  -- multi company id
	note_private text,
	note_public text,
	date_creation datetime NOT NULL,
	date_modification timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	status integer NOT NULL,
	fk_country integer,
	fromdomainname varchar(128),
	ipaddress varchar(128) NOT NULL,
	servercountries varchar(128),
	servercustomerannouncestatus integer,
	servercustomerannounce text,
	serversignaturekey varchar(128),
	fk_user_creat int DEFAULT NULL,
	fk_user_modif int DEFAULT NULL
	-- END MODULEBUILDER FIELDS
) ENGINE=innodb;


CREATE TABLE llx_sellyoursaas_whitelistemail(
	-- BEGIN MODULEBUILDER FIELDS
	rowid integer AUTO_INCREMENT PRIMARY KEY NOT NULL,
	entity integer DEFAULT 1 NOT NULL,
	content varchar(128) NOT NULL,
	comment varchar(255) NULL,
	date_creation datetime NOT NULL,
	tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	status integer DEFAULT 1 NOT NULL
	-- END MODULEBUILDER FIELDS
) ENGINE=innodb;

ALTER TABLE llx_sellyoursaas_whitelistemail ADD UNIQUE INDEX uk_sellyoursaas_whitelistemail_content (content);

ALTER TABLE llx_sellyoursaas_blacklistip ADD COLUMN date_use datetime;
ALTER TABLE llx_sellyoursaas_blacklistip ADD COLUMN comment varchar(255);
ALTER TABLE llx_sellyoursaas_whitelistip ADD COLUMN comment varchar(255);

ALTER TABLE llx_sellyoursaas_blacklistdir ADD COLUMN noblacklistif varchar(255);

ALTER TABLE llx_sellyoursaas_deploymentserver ADD COLUMN servercountries text;

ALTER TABLE llx_sellyoursaas_blacklistdir DROP INDEX idx_sellyoursaas_blacklistto_content;
ALTER TABLE llx_sellyoursaas_blacklistto DROP INDEX idx_sellyoursaas_blacklistto_content;
ALTER TABLE llx_sellyoursaas_blacklistfrom DROP INDEX idx_sellyoursaas_blacklistfrom_content;
ALTER TABLE llx_sellyoursaas_blacklistip DROP INDEX idx_sellyoursaas_blacklistip_content;
ALTER TABLE llx_sellyoursaas_whitelistip DROP INDEX idx_sellyoursaas_whitelistip_content;

ALTER TABLE llx_sellyoursaas_blacklistcontent ADD INDEX idx_sellyoursaas_blacklistcontent_date_creation (date_creation);

ALTER TABLE llx_sellyoursaas_blacklistdir ADD UNIQUE INDEX uk_sellyoursaas_blacklistdir_content (content);
ALTER TABLE llx_sellyoursaas_blacklistto ADD UNIQUE INDEX uk_sellyoursaas_blacklistto_content (content);
ALTER TABLE llx_sellyoursaas_blacklistfrom ADD UNIQUE INDEX uk_sellyoursaas_blacklistfrom_content (content);
ALTER TABLE llx_sellyoursaas_blacklistip ADD UNIQUE INDEX uk_sellyoursaas_blacklistip_content (content);
ALTER TABLE llx_sellyoursaas_whitelistip ADD UNIQUE INDEX uk_sellyoursaas_whitelistip_content (content);



ALTER TABLE llx_dolicloud_stats RENAME TO llx_sellyoursaas_stats;

ALTER TABLE llx_sellyoursaas_deploymentserver ADD COLUMN fk_user_creat integer;
ALTER TABLE llx_sellyoursaas_deploymentserver ADD COLUMN fk_user_modif integer;
ALTER TABLE llx_sellyoursaas_deploymentserver ADD COLUMN note_public text;
ALTER TABLE llx_sellyoursaas_deploymentserver ADD COLUMN serversignaturekey varchar(128);
ALTER TABLE llx_sellyoursaas_deploymentserver ADD COLUMN label varchar(64);
ALTER TABLE llx_sellyoursaas_deploymentserver ADD COLUMN hostname varchar(64);

UPDATE llx_actioncomm SET code = 'AC_PAYMENT_STRIPE_IPN_SEPA_KO' where code = 'AC_IPN' and label like 'Payment error (SEPA%';


--UPDATE llx_facture SET dispute_status = 1 WHERE rowid IN (SELECT fe.fk_object FROM llx_facture_extrafields as fe WHERE fe.invoicepaymentdisputed = 1) AND dispute_status = 0;
--UPDATE llx_facture_extrafields SET invoicepaymentdisputed = NULL WHERE invoicepaymentdisputed = 1;


update llx_societe_rib set ext_payment_site = 'StripeLive' where stripe_account like '%pk_live%' AND ext_payment_site IS NULL;
update llx_societe_rib set ext_payment_site = 'StripeTest' where stripe_account like '%pk_test%' AND ext_payment_site IS NULL;

update llx_societe_rib set ext_payment_site = 'StripeLive' where type = 'card' AND card_type IN ('visa', 'mastercard', 'amex') AND ext_payment_site IS NULL AND (stripe_card_ref like 'card_%' OR stripe_card_ref LIKE 'pm%');

-- Back up llx_societe_rib and audit affected rows before applying the purge:
-- SELECT rowid, entity, fk_soc FROM llx_societe_rib WHERE type = 'card' AND (number IS NOT NULL OR cvn IS NOT NULL);
UPDATE llx_const SET value = __ENCRYPT('0')__ WHERE __DECRYPT('name')__ = 'STRIPE_ALLOW_LOCAL_CARD';
UPDATE llx_societe_rib SET number = NULL, cvn = NULL WHERE type = 'card' AND (number IS NOT NULL OR cvn IS NOT NULL);

ALTER TABLE llx_packages ADD COLUMN sqlafterundeployoption text;

UPDATE llx_extrafields SET enabled = 'isModEnabled("sellyoursaas")' WHERE enabled = '$conf->sellyoursaas->enabled';
ALTER TABLE llx_packages ADD COLUMN cliafterdeployoption text;

ALTER TABLE llx_packages ADD COLUMN otherinformations_formula text;
ALTER TABLE llx_packages ADD COLUMN sqltoupdateeinvoiceconst text;

-- Remove duplicated rows with same code into llx_c_sellyoursaas_source_choice (keep the most recent row, so with the label matching the latest data.sql) before adding the unique index
DELETE FROM llx_c_sellyoursaas_source_choice WHERE rowid NOT IN (SELECT keep.rid FROM (SELECT MAX(rowid) AS rid FROM llx_c_sellyoursaas_source_choice GROUP BY code) AS keep);
ALTER TABLE llx_c_sellyoursaas_source_choice ADD UNIQUE INDEX uk_c_sellyoursaas_source_choice_code (code);
