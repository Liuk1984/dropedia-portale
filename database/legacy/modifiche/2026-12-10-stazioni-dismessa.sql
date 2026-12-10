-- Anagrafica stazioni (M4): stato "dismessa".
-- Decisione dell'utente (10 dicembre 2026): il pannello del nuovo portale scrive direttamente in
-- StazioniDropedia, con un utente MySQL che può modificare solo le tabelle dell'anagrafica.
--
-- Una stazione dismessa esce dalla tabella della home e dal menu "Stazioni meteo", ma la sua pagina
-- resta raggiungibile. La colonna è aggiunta IN FONDO alla tabella e ha un valore predefinito, così
-- non cambia niente per chi legge con SELECT * per posizione (parser Java, vecchio StationsData) né
-- per chi inserisce indicando le colonne (StazioneDropedia.php).
--
-- Da eseguire una volta, a mano, su ogni database dropediarete (locale, poi produzione con un utente
-- che abbia ALTER). Il nome StazioniDropedia va bene ovunque: su Windows MySQL non distingue
-- maiuscole e minuscole, su Linux è il nome usato dal vecchio codice.

ALTER TABLE `StazioniDropedia`
    ADD COLUMN `Dismessa` tinyint(1) NOT NULL DEFAULT 0;
