-- Tabelle di dropediarete usate dai test, con i nomi (maiuscole comprese) del vecchio codice.
-- Generato da database/legacy/dropediarete-struttura.sql. Solo per il DB di test.

DROP TABLE IF EXISTS `StazioniDropedia`;
CREATE TABLE `StazioniDropedia` (
  `Id` int NOT NULL AUTO_INCREMENT,
  `Nome` varchar(50) NOT NULL,
  `IdTipoLink` int NOT NULL,
  `IdCitta` int NOT NULL,
  `Lat` float NOT NULL,
  `Lng` float NOT NULL,
  `Alt` int NOT NULL,
  `Link` varchar(250) NOT NULL,
  `Note` varchar(250) DEFAULT NULL,
  `Immagine` varchar(200) NOT NULL DEFAULT '',
  `ImmagineStazione` varchar(200) NOT NULL DEFAULT '',
  `MeteoStazione` varchar(200) NOT NULL DEFAULT '',
  `UrlEnte` varchar(200) NOT NULL DEFAULT '',
  `IdTemplate` int NOT NULL DEFAULT '1',
  `HasPage` tinyint(1) NOT NULL DEFAULT '0',
  `monitored` bit(1) NOT NULL DEFAULT b'0',
  `link_nominale` varchar(250) NOT NULL DEFAULT '',
  `VoceMenu` varchar(150) NOT NULL DEFAULT '',
  `HasUv` tinyint(1) NOT NULL DEFAULT '0',
  `HasRadSol` tinyint(1) NOT NULL DEFAULT '0',
  `Dismessa` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`Id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

DROP TABLE IF EXISTS `DropediaLastRedData`;
CREATE TABLE `DropediaLastRedData` (
  `IdDato` int NOT NULL AUTO_INCREMENT,
  `idStazione` int DEFAULT NULL,
  `data` datetime DEFAULT NULL,
  `ora` time DEFAULT NULL,
  `TAttu` varchar(45) DEFAULT NULL,
  `TMax` varchar(45) DEFAULT NULL,
  `Tmin` varchar(45) DEFAULT NULL,
  `UR` varchar(45) DEFAULT NULL,
  `DP` varchar(45) DEFAULT NULL,
  `WSpeed` varchar(45) DEFAULT NULL,
  `WDirection` varchar(45) DEFAULT NULL,
  `WRun` varchar(45) DEFAULT NULL,
  `WHighSpeed` varchar(45) DEFAULT NULL,
  `WHighDir` varchar(45) DEFAULT NULL,
  `WChill` varchar(45) DEFAULT NULL,
  `HI` varchar(45) DEFAULT NULL,
  `THWI` varchar(45) DEFAULT NULL,
  `Press` varchar(45) DEFAULT NULL,
  `Rain` varchar(45) DEFAULT NULL,
  `RainRate` varchar(45) DEFAULT NULL,
  `WindTx` varchar(45) NOT NULL,
  `IssRecept` varchar(45) NOT NULL,
  PRIMARY KEY (`IdDato`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

DROP TABLE IF EXISTS `riepilogogiornalierodropedia`;
CREATE TABLE `riepilogogiornalierodropedia` (
  `IdDato` int NOT NULL AUTO_INCREMENT,
  `IdStazione` int NOT NULL,
  `TMax` varchar(45) NOT NULL,
  `TMin` varchar(45) NOT NULL,
  `PMax` varchar(45) NOT NULL,
  `PMin` varchar(45) NOT NULL,
  `DPMax` varchar(45) NOT NULL,
  `DPMIN` varchar(45) NOT NULL,
  `WRMax` varchar(45) NOT NULL,
  `WCMin` varchar(45) NOT NULL,
  `RRMax` varchar(45) NOT NULL,
  `HIMax` varchar(45) NOT NULL,
  `URMax` varchar(45) NOT NULL,
  `URMin` varchar(45) NOT NULL,
  PRIMARY KEY (`IdDato`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

DROP TABLE IF EXISTS `dati_stazioni_wlink1`;
CREATE TABLE `dati_stazioni_wlink1` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_stazione` int NOT NULL DEFAULT '-1',
  `data_inserimento` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `timestamp` bigint NOT NULL,
  `temp` float DEFAULT NULL,
  `temp_day_high` float DEFAULT NULL,
  `temp_day_low` float DEFAULT NULL,
  `temp_month_high` float DEFAULT NULL,
  `temp_month_low` float DEFAULT NULL,
  `temp_year_high` float DEFAULT NULL,
  `temp_year_low` float DEFAULT NULL,
  `pressure` float DEFAULT NULL,
  `pressure_day_high` float DEFAULT NULL,
  `pressure_day_low` float DEFAULT NULL,
  `pressure_month_high` float DEFAULT NULL,
  `pressure_month_low` float DEFAULT NULL,
  `pressure_year_high` float DEFAULT NULL,
  `pressure_year_low` float DEFAULT NULL,
  `dew` float DEFAULT NULL,
  `dew_day_high` float DEFAULT NULL,
  `dew_day_low` float DEFAULT NULL,
  `dew_month_high` float DEFAULT NULL,
  `dew_month_low` float DEFAULT NULL,
  `dew_year_high` float DEFAULT NULL,
  `dew_year_low` float DEFAULT NULL,
  `wind` float DEFAULT NULL,
  `wind_dir` float DEFAULT NULL,
  `wind_day_high` float DEFAULT NULL,
  `wind_month_high` float DEFAULT NULL,
  `wind_year_high` float DEFAULT NULL,
  `rain_day_in` float DEFAULT NULL,
  `rain_rate_day_high` float DEFAULT NULL,
  `rain_month_in` float DEFAULT NULL,
  `rain_rate_month_high` float DEFAULT NULL,
  `rain_year_in` float DEFAULT NULL,
  `rain_rate_year_high` float DEFAULT NULL,
  `rain_rate_in` float DEFAULT NULL,
  `rh` float DEFAULT NULL,
  `rh_day_low` float DEFAULT NULL,
  `rh_day_high` float DEFAULT NULL,
  `rh_month_low` float DEFAULT NULL,
  `rh_month_high` float DEFAULT NULL,
  `rh_year_low` float DEFAULT NULL,
  `rh_year_high` float DEFAULT NULL,
  `windchill` float DEFAULT NULL,
  `windchill_day_low` float DEFAULT NULL,
  `windchill_month_low` float DEFAULT NULL,
  `windchill_year_low` float DEFAULT NULL,
  `rad_sol` float DEFAULT NULL,
  `hi` float DEFAULT NULL,
  `hi_day_high` float DEFAULT NULL,
  `hi_month_high` float DEFAULT NULL,
  `hi_year_high` float DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

DROP TABLE IF EXISTS `dati_stazioni_wlink2`;
CREATE TABLE `dati_stazioni_wlink2` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_stazione` int NOT NULL DEFAULT '-1',
  `data_inserimento` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `timestamp` bigint NOT NULL,
  `ur` float DEFAULT NULL,
  `temp` float DEFAULT NULL,
  `dew_point` float DEFAULT NULL,
  `w_speed_last` float DEFAULT NULL,
  `w_dir_last` float DEFAULT NULL,
  `w_speed_hi_10_min` float DEFAULT NULL,
  `w_hi_dir_10_min` float DEFAULT NULL,
  `w_chill` float DEFAULT NULL,
  `heat_index` float DEFAULT NULL,
  `tshw_index` float DEFAULT NULL,
  `rain_day` float DEFAULT NULL,
  `rain_rate_last` float DEFAULT NULL,
  `rain_rate_hi_15_min` float DEFAULT NULL,
  `rain_60_min` float DEFAULT NULL,
  `rain_24_hr` float DEFAULT NULL,
  `rain_storm` float DEFAULT NULL,
  `rain_month` float DEFAULT NULL,
  `rain_year` float DEFAULT NULL,
  `rad_sol` float DEFAULT NULL,
  `pressure` float DEFAULT NULL,
  `pressure_absolute` float DEFAULT NULL,
  `uv` decimal(7,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_stazione` (`id_stazione`,`timestamp`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

DROP TABLE IF EXISTS `comuni`;
CREATE TABLE `comuni` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `id_provincia` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_provincia` (`id_provincia`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

DROP TABLE IF EXISTS `dati_stazioni_qaria`;
CREATE TABLE `dati_stazioni_qaria` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_stazione` int NOT NULL DEFAULT '-1',
  `timestamp` bigint NOT NULL DEFAULT '-1',
  `data_inserimento` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `pm_1` float DEFAULT NULL,
  `pm_10` float DEFAULT NULL,
  `pm_10_1_hour` float DEFAULT NULL,
  `pm_10_3_hour` float DEFAULT NULL,
  `pm_10_24_hour` float DEFAULT NULL,
  `pm_10_nowcast` float DEFAULT NULL,
  `pm_2p5` float DEFAULT NULL,
  `pm_2p5_1_hour` float DEFAULT NULL,
  `pm_2p5_nowcast` float DEFAULT NULL,
  `pm_2p5_24_hour` float DEFAULT NULL,
  `pm_2p5_3_hour` float DEFAULT NULL,
  `aqi_val` float DEFAULT NULL,
  `aqi_1_hour_val` float DEFAULT NULL,
  `aqi_nowcast_val` float DEFAULT NULL,
  `aqi_desc` varchar(50) DEFAULT NULL,
  `aqi_1_hour_desc` varchar(50) DEFAULT NULL,
  `aqi_nowcast_desc` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

DROP TABLE IF EXISTS `dropediacurrentmonthriepilogue`;
CREATE TABLE `dropediacurrentmonthriepilogue` (
  `IdDato` int NOT NULL AUTO_INCREMENT,
  `IdStazione` int NOT NULL,
  `TMax` varchar(45) NOT NULL,
  `TMin` varchar(45) NOT NULL,
  `PMax` varchar(45) NOT NULL,
  `PMin` varchar(45) NOT NULL,
  `DPMax` varchar(45) NOT NULL,
  `DPMIN` varchar(45) NOT NULL,
  `WRMax` varchar(45) NOT NULL,
  `WCMin` varchar(45) NOT NULL,
  `RRMax` varchar(45) NOT NULL,
  `HIMax` varchar(45) NOT NULL,
  `URMax` varchar(45) NOT NULL,
  `URMin` varchar(45) NOT NULL,
  `totRain` float NOT NULL DEFAULT '0',
  PRIMARY KEY (`IdDato`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

DROP TABLE IF EXISTS `dropediacurrentyearriepilogue`;
CREATE TABLE `dropediacurrentyearriepilogue` (
  `IdDato` int NOT NULL AUTO_INCREMENT,
  `IdStazione` int NOT NULL,
  `TMax` varchar(45) NOT NULL,
  `TMin` varchar(45) NOT NULL,
  `PMax` varchar(45) NOT NULL,
  `PMin` varchar(45) NOT NULL,
  `DPMax` varchar(45) NOT NULL,
  `DPMIN` varchar(45) NOT NULL,
  `WRMax` varchar(45) NOT NULL,
  `WCMin` varchar(45) NOT NULL,
  `RRMax` varchar(45) NOT NULL,
  `HIMax` varchar(45) NOT NULL,
  `URMax` varchar(45) NOT NULL,
  `URMin` varchar(45) NOT NULL,
  `totRain` float NOT NULL DEFAULT '0',
  PRIMARY KEY (`IdDato`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

DROP TABLE IF EXISTS `DatiStazioniDrop`;
CREATE TABLE `DatiStazioniDrop` (
  `IdDato` int NOT NULL AUTO_INCREMENT,
  `IdStazione` int DEFAULT NULL,
  `data` datetime DEFAULT NULL,
  `ora` time DEFAULT NULL,
  `TAttu` varchar(45) DEFAULT NULL,
  `TMax` varchar(45) DEFAULT NULL,
  `TMin` varchar(45) DEFAULT NULL,
  `UR` varchar(45) DEFAULT NULL,
  `DP` varchar(45) DEFAULT NULL,
  `WSpeed` varchar(45) DEFAULT NULL,
  `WDirection` varchar(45) DEFAULT NULL,
  `WRun` varchar(45) DEFAULT NULL,
  `WHighSpeed` varchar(45) DEFAULT NULL,
  `WHighDir` varchar(45) DEFAULT NULL,
  `WChill` varchar(45) DEFAULT NULL,
  `HI` varchar(45) DEFAULT NULL,
  `THWI` varchar(45) DEFAULT NULL,
  `Press` varchar(45) DEFAULT NULL,
  `Rain` varchar(45) DEFAULT NULL,
  `RainRate` varchar(45) DEFAULT NULL,
  `WindTX` varchar(45) DEFAULT NULL,
  `IssRecept` varchar(45) DEFAULT NULL,
  `rad_sol` varchar(45) NOT NULL DEFAULT '0',
  PRIMARY KEY (`IdDato`),
  KEY `data` (`data`),
  KEY `id_stazione` (`IdStazione`),
  KEY `data_staz` (`IdStazione`,`data`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

DROP TABLE IF EXISTS `webcams`;
CREATE TABLE `webcams` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_stazione` int NOT NULL,
  `percorso` varchar(250) NOT NULL,
  `nome` varchar(250) NOT NULL DEFAULT '',
  `note` text,
  `placeholder` varchar(50) NOT NULL DEFAULT ' ',
  `tipo_stazione` int NOT NULL DEFAULT '1',
  `tipo_webcam` int NOT NULL DEFAULT '1',
  `percorso_fisso` varchar(250) NOT NULL,
  `is_principale` tinyint(1) NOT NULL DEFAULT '0',
  `id_gruppo` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

DROP TABLE IF EXISTS `gruppi_webcam`;
CREATE TABLE `gruppi_webcam` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome_gruppo` varchar(150) NOT NULL,
  `nome_menu` varchar(150) NOT NULL,
  `id_stazione` int NOT NULL,
  `is_principale` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

DROP TABLE IF EXISTS `numeri_telefono`;
CREATE TABLE `numeri_telefono` (
  `id_numero` int NOT NULL AUTO_INCREMENT,
  `numero` varchar(15) NOT NULL DEFAULT ' ',
  `persona` varchar(250) NOT NULL DEFAULT ' ',
  `idStazione` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_numero`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
