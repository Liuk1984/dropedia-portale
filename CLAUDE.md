# CLAUDE.md

Nuovo portale Dropedia (Laravel 13, PHP 8.3, Pest 4, Larastan, Pint). Sostituisce il vecchio WordPress di www.dropedia.it e il backend PHP `StationsData`.
**Con l'utente si parla sempre in italiano**, e in italiano sono anche codice, commenti, documentazione e messaggi di commit.

Piano, decisioni e storia sono nella documentazione del vecchio progetto: `C:\Users\liuc8\OneDrive\Dropedia\Portale 2025\Documentazione\` (soprattutto `09-nuovo-portale.md`, `02-dati-e-tabelle.md`, `04-cron-e-allarmi.md`, `08-incidente-wordpress-2026.md`). La copia locale della produzione è in `D:\REPO\dropedia`.

## Comandi

```
php artisan test                      # Pest; i test di dropediarete usano il DB dropediarete_test
vendor/bin/phpstan analyse            # Larastan, livello 6 (phpstan.neon)
vendor/bin/pint                       # formattazione
php artisan serve                     # http://127.0.0.1:8000
```

## Database

- `portale` (connessione di default): tabelle nuove del portale, con le migrazioni Laravel.
- `dropediarete` (connessione `dropediarete`): DB delle stazioni, **condiviso con tre parser Java** che ci scrivono ogni 5 minuti. Lo schema non si cambia e da qui si legge soltanto. I modelli in `app/Models/Legacy` usano il trait `SolaLettura`, che blocca `save()` e `delete()`.
- Nomi delle tabelle con le maiuscole del vecchio codice (`StazioniDropedia`, `DropediaLastRedData`, …): in produzione MySQL gira su Linux e distingue le maiuscole. La struttura completa è in `database/legacy/dropediarete-struttura.sql` (estratta da Windows, quindi in minuscolo).
- Test: `tests/Support/DropediareteDiTest.php` crea le tabelle da `tests/Support/dropediarete-test.sql` e si rifiuta di girare se il DB non finisce con `_test`. Le tabelle sono MyISAM: niente transazioni, si svuotano prima di ogni test.

## Dati delle stazioni

`App\Dati\SorgenteDati` legge ultima osservazione e riepilogo del giorno. La tabella dipende da `StazioniDropedia.IdTipoLink` (`App\Dati\TipoSorgente`): 5 e 7 → `dati_stazioni_wlink2`, 6 → `dati_stazioni_wlink1` (fermo al 2022), gli altri → `DropediaLastRedData` + `riepilogogiornalierodropedia`. Riproduce i calcoli del vecchio `StazioneDropedia`, con una correzione voluta: per WeatherLink v2 gli estremi del giorno sono della sola stazione (il vecchio codice non filtrava per stazione).

## Indirizzi e immagini

`App\Stazioni\Indirizzi` calcola l'URL di una stazione: la cartella del vecchio portale se c'è (`config/stazioni.php`), altrimenti `/stazione/<id>`. Laravel toglie la `/` finale (anche il `.htaccess` di `public/` rimanda lì), i vecchi link con la `/` funzionano lo stesso.

Le immagini salvate nel DB come `/StationsData/Images/...` e `/StationsData/Uploads/...` sono copiate in `public/StationsData/` (solo file immagine, presi dalla copia della produzione l'8 dicembre 2026). `Stazione::urlImmagine()` le risolve; `DROPEDIA_URL_VECCHIO_SITO` permette di prenderle da un altro sito.

Il nome della stazione va mostrato con `nomeLeggibile()`: nel DB ci sono entità HTML (`Libert&agrave;`) e spazi doppi. Non usare un accessor `nome`: Laravel lo confonderebbe con la colonna `Nome`.

## Cartelle di /stazioni: dinamiche e statiche

Nel vecchio portale `/stazioni/<cartella>/` era di due tipi:
- **dinamiche**: le 22 della chiave `cartelle` di `config/stazioni.php`, che usavano `StationsData`. Ora le genera questo portale;
- **statiche**: pagine Davis caricate via FTP (chiave `statiche`) e cartelle delle webcam (non presenti in locale). Restano file: in produzione stanno in `public/stazioni/` e le serve Apache.

Se una richiesta per una cartella statica arriva comunque a Laravel (per esempio con `php artisan serve`), `StazioneController::perCartella` restituisce il suo `index.htm`. Dettagli in `Documentazione/03` del progetto Portale 2025.

## URL da mantenere

`config/stazioni.php` mappa le cartelle delle vecchie pagine `/stazioni/<cartella>/` sugli Id delle stazioni, ed elenca le cartelle con pagine statiche caricate via FTP dal software Davis (da non toccare). Vanno mantenuti anche `/StationsData/<Pagina>.php?idStazione=N`.

## Grafica

Layout `resources/views/layouts/dropedia.blade.php` e `public/css/dropedia.css`: riprendono le vecchie pagine delle stazioni (sfondo metallico, testata 960x198, barre blu). Numeri formattati all'italiana con `App\Support\Formato`.

## Stato (10 dicembre 2026)

**Decisione (10 dicembre 2026):** il pannello scrive **direttamente in `StazioniDropedia`** di dropediarete, con una connessione e un utente MySQL dedicati che possono modificare solo le tabelle dell'anagrafica. Le pagine pubbliche restano sulla connessione in sola lettura. Lo stato "dismessa" è la colonna nuova `Dismessa` (in fondo alla tabella, predefinita 0), da aggiungere a mano con `database/legacy/modifiche/2026-12-10-stazioni-dismessa.sql` su ogni DB; il DB di test la ha già. Pannello con **Filament 5** (supporta Laravel 13).

**Prossimo: M5** (15–19 dicembre): ricalcolo dei riepiloghi nel portale, allarmi di Seregno affiancati al vecchio sistema (dry-run), decisione su Monza Parco, avviso per le stazioni ferme. M4 è chiusa. Roadmap concordata con l'utente: M4 entro il 14/12, M5 (allarmi, ricalcolo riepiloghi) 15–19/12, M6 (server nuovo, collaudo) 22–24/12, passaggio 28–31/12. Dettagli in `Portale 2025/CLAUDE.md` e `Documentazione/09`.

**Come si lavora qui (pratico):** il contenitore cloud non raggiunge Packagist: i pacchetti nuovi li installa l'utente con composer, poi si copiano in `_to_delete/*.tgz` le cartelle di `vendor/` cambiate (tar a pezzi, perché leggere tutto `vendor/` dal PC va oltre i 3 minuti) e si estraggono in una copia del progetto nel contenitore, dove girano test (MariaDB, `service mariadb start`), Larastan e Pint. I file modificati tornano come tgz in `_to_delete/` e si estraggono con `tar xzf --overwrite`. Il pannello si prova in Chrome su `localhost:8000/admin` (sessione dell'utente). Se git lascia `.lock` sotto `.git` (permesso di cancellare scaduto), spostarli con `mv` su un nome nuovo.

M4 (amministrazione con Filament) chiusa l'11 dicembre. Fatto: pannello, utenti con ruoli, anagrafica delle stazioni (M4.1). Fatto anche M4.2 (numeri degli allarmi e webcam). Restano: pagine con un editor, export Excel, zone del menu dall'anagrafica invece che da `config('stazioni.menu')`. Poi M5 (allarmi e cron) e M6 (produzione).

- **M1 chiusa**: scheletro, connessioni, `SorgenteDati`, layout, home. Provata su WAMP con i dati veri.
- **M2.1 fatta**: pagina della stazione (`StazioneController`, vista `stazioni/pagina.blade.php`) con dati attuali, estremi del giorno, previsioni (iframe `MeteoStazione`), qualità dell'aria, tendina "Altre stazioni a …", logo del comune e foto. Indirizzi: `/stazioni/<cartella>` (anche con `/` finale e `index.php`), `/stazione/<id>` per le stazioni senza cartella, `/StationsData/StationDropedia.php?idStazione=N` → 301. 44 test.
- **M2.2 fatta**: estremi mensili e annuali (`stazioni/riepilogo.blade.php`, `SorgenteDati::riepilogoPeriodo`, enum `Periodo`). WeatherLink v2 (tipi 5 e 7) aggrega `dati_stazioni_wlink2` sul mese o anno in corso; gli altri tipi leggono `dropediacurrentmonthriepilogue` / `dropediacurrentyearriepilogue` (ricalcolate dal vecchio cron `UpdateMonthYearObs.php`). Sottopagine con i vecchi nomi: `/stazioni/<cartella>/RiepilogoMensileDropedia.php` e `RiepilogoAnnualeDropedia.php`, anche sotto `/stazione/<id>/`; redirect 301 da `/StationsData/<Pagina>.php?idStazione=N`. 57 test.
- **M2.3 fatta**: grafici con **ECharts 5.6** (scelta dell'utente, gratuito; Highcharts del vecchio portale richiedeva una licenza). File in `public/vendor/echarts/` (da npm, niente CDN). `App\Dati\Grafici` prepara le serie come le vecchie callback: WeatherLink v2 → 10 grafici sugli ultimi 2 giorni (9 per Bellusco, `config('stazioni.giorni_grafici')`); classiche → ultimi 2 giorni più pioggia e raffica giornaliere degli ultimi 2 mesi (pioggia: XML `MAX`, TXT `SUM`, altri tipi niente). Differenze volute: il periodo finisce all'ultimo dato e non all'ora attuale; righe ripetute del parser contate una volta; direzione del vento non disegnata con vento calmo. Pagina `GraficiStazioneDropedia.php`, dati incorporati come JSON. 65 test.
- **M2.4 fatta, M2 chiusa**: pagina `webcams.php` (gruppi di `gruppi_webcam` con `id_stazione` della stazione, modelli `Webcam` e `GruppoWebcam`, `App\Stazioni\ImmaginiWebcam` che trova l'immagine in `public/stazioni/` e la sua ora dal file; link "Webcam" nel menu solo se la stazione ne ha) e `mappa.php` (live map MeteoNetwork in iframe centrata su `Lat`/`Lng`, regione in `config('stazioni.mappa')`). Webcam attive: solo le 3 di Alpe Motta. 68 test.
- **M3 fatta (contenuti e home)**: tabella `pagine` nel DB `portale` (migrazione `2026_12_10_000000_create_pagine_table`, modello `App\Models\Pagina`), testi recuperati dal WordPress e ripuliti a mano in `database/seeders/PagineSeeder.php` (home, i-nostri-servizi, chi-siamo; dalla home è stato tolto un link nascosto degli intrusi). Pagine a `/<slug>.htm` come i permalink WordPress (`PaginaController`); redirect 301 da `/portfolio.htm`, `/news.htm`, `/home.htm`, `/stazioni-meteo.htm`, `/dropedia.htm` e da `/?page_id=N` / `/?p=N`. Menu globale in `layouts/dropedia.blade.php` (dati da `App\View\MenuComposer`): tendina "Stazioni meteo" per zona da `config('stazioni.menu')` (dinamiche → pagina del portale, statiche → cartella), poi le pagine con `nel_menu`. Il contenuto delle pagine si stampa senza escaping: oggi lo scrive solo il seeder; con l'editor del pannello (M4) andrà ripulito prima di salvarlo. I test Feature usano `RefreshDatabase` (SQLite in memoria per `portale`). 81 test.
- **M4.1 fatta (pannello, utenti, anagrafica stazioni)**: Filament 5 a `/admin` (`App\Providers\Filament\AdminPanelProvider`), login, profilo, verifica in due passaggi con app obbligatoria (`config('dropedia.2fa_obbligatoria')`, env `DROPEDIA_2FA_OBBLIGATORIA`). **Utenti con ruoli** (enum `App\Enums\Ruolo`: amministratore = tutto e utenti; tecnico = stazioni, webcam, numeri; redattore = pagine; consultazione = solo lettura), colonne `ruolo`, `attivo`, 2FA e `ultimo_accesso_at` sulla tabella `users` (migrazione `2026_12_10_100000`). Permessi nelle policy `App\Policies\{StazionePolicy,UserPolicy}` (registrate in `AppServiceProvider`): nessuno cancella le stazioni; un amministratore non può togliersi il ruolo, sospendersi o cancellarsi. Primo utente: `php artisan dropedia:crea-utente`. Risorse in `app/Filament/Resources/{Stazioni,Utenti}` (nomi italiani: `ElencoStazioni`, `CreaStazione`, `ModificaStazione`…). **Anagrafica**: modello scrivibile `App\Models\Anagrafica\Stazione` sulla connessione `dropediarete_anagrafica` (env `DB_ANAGRAFICA_*`, se vuote usa le credenziali di lettura); `monitored` è BIT(1) e si scrive come intero (accessor nel modello). Elenco con ultimo dato e stazioni ferme in rosso, filtro "in servizio / dismesse", azione Dismetti/Rimetti in servizio. `App\Stazioni\StazioniDismesse` toglie le dismesse da home e menu (se la colonna manca: nessuna dismessa e avviso nel log). Messaggi di validazione in `lang/it/validation.php`. IdTipoLink nel DB locale: 1, 2, 4 (12 stazioni senza dati, nessun lettore), 5, 6, 7 e -2 (Valbrona): tutti in `Stazione::TIPI_COLLEGAMENTO`, altrimenti il modulo rifiuta di salvarle. Solo Monza Parco ha `monitored` = 1. Il pannello si apre su `localhost:8000`: la sessione di `127.0.0.1:8000` è un altro cookie. 113 test.
- **M4.2 fatta (numeri degli allarmi e webcam)**: modelli scrivibili `App\Models\Anagrafica\{NumeroTelefono,Webcam,GruppoWebcam}` (connessione `dropediarete_anagrafica`), policy comune `App\Policies\AnagraficaPolicy` (tutti vedono, tecnici e amministratori modificano e cancellano). Risorse `NumeriTelefono` (pagina unica `GestisciNumeri`, numero salvato senza spazi né trattini, massimo 15 cifre come la colonna), `Webcam` (anteprima dell'immagine con `ImmaginiWebcam`, campi diversi per tipo 2 "nome fisso" e tipo 1 "più recente della cartella", niente `..` nel percorso) e `GruppiWebcam` (non si cancella un gruppo con webcam). Scelta della stazione comune in `App\Filament\Support\SceltaStazione` (-1 = nessuna stazione). `numeri_telefono` è nel DB di test. 126 test.
- **M4 chiusa (11 dicembre)**: **editor delle pagine** (`app/Filament/Resources/Pagine`, gruppo "Sito"): RichEditor senza allegati; il modello `Pagina` passa sempre il contenuto da `App\Contenuti\PulisciHtml` (symfony/html-sanitizer, arrivato con Filament: niente script, iframe, `style`, link javascript; resta `class`; `@` e `'` diventano entità HTML); `PaginaPolicy` (redattori e amministratori modificano, solo amministratori cancellano, la home non si cancella né si spubblica né cambia indirizzo); `SLUG_RISERVATI`; colonna `modificata_da`. **Esportazione Excel** (`App\Dati\Esportazione` + `FileExcel`, OpenSpout): azione "Esporta" sull'elenco stazioni, misure o riepilogo giornaliero, massimo 366 giorni, anche WeatherLink v2 (righe ripetute contate una volta; pioggia TXT sommata, XML e WL2 cumulata). **Menu delle stazioni dal pannello**: tabella `voci_menu` nel DB `portale` (la migrazione copia `config('stazioni.menu')`), risorsa `VociMenu` con ordine da trascinare e voci raggruppate per zona; `MenuComposer` legge il DB e torna alla configurazione se è vuoto. 152 test.
- **M5.1 fatta (riepiloghi)**: per le stazioni classiche `SorgenteDati` calcola ultimo dato e riepiloghi di giorno, mese e anno da `DatiStazioniDrop` (`config('stazioni.calcolo_diretto')`, env `DROPEDIA_CALCOLO_DIRETTO`, predefinito true): non servono più i cron `UpdateLastObservations.php` e `UpdateMonthYearObs.php`. Stesse regole del vecchio `StazioneDropedia` (pioggia: tipi 1 e 4 sommano il massimo di ogni giorno, 2 e 3 sommano tutto), ma i campi vuoti non valgono 0. Verifica: `php artisan dropedia:confronta-riepiloghi --tutte`. I test delle tabelle del cron usano `calcoloDiretto: false`.
- **M5.2 fatta (motore degli allarmi)**: tabelle `regole_allarme` e `allarmi_inviati` (DB portale), `App\Allarmi\Controllo` (ultima misura via `SorgenteDati`, `Grandezza`: raffica, temperatura, intensità, pioggia), comando `dropedia:controlla-allarmi` ogni 3 minuti. Ripetizioni come `SendAlarmSmsSeregno.php`: avviso, conferma con una misura nuova entro `conferma_entro_minuti`, poi `pausa_ore` di silenzio; differenza voluta: misure più vecchie di `misura_valida_minuti` non fanno scattare niente. SMS a `numeri_telefono` della stazione (+39 davanti) con `App\Allarmi\Sms\SmsTools` (API smstools.it come il vecchio `SendSmsfunctionGet`; credenziali NUOVE in `DROPEDIA_SMS_*`, se mancano `SmsSimulato`), email con Laravel Mail. **In prova finché `DROPEDIA_ALLARMI_INVIO_REALE=false`** (registro con "Prova"). Regola di Seregno: `php artisan dropedia:importa-allarme-seregno <percorso del vecchio SendAlarmSmsSeregno.php>` (legge stazione, soglia e indirizzi dal file: gli indirizzi dei clienti non stanno nel codice). Pannello: gruppo "Allarmi" (regole: tecnici e amministratori; registro: tutti, sola lettura). 167 test.
- **Controllo dello spazio su disco** (anticipato da M5, chiesto dall'utente): comando `php artisan dropedia:controlla-disco` (`--senza-email` per provarlo), schedulato ogni giorno alle 07:00 in `routes/console.php`. Logica in `App\Monitoraggio\{LettoreDisco,ControlloDisco,StatoDisco}`, email `App\Mail\AvvisoSpazioDisco` (oggetto [AVVISO] o [CRITICO]). Configurazione in `config/monitoraggio.php` con le variabili `DROPEDIA_DISCHI_*` e `DROPEDIA_EMAIL_AVVISI` (`.env.example`); soglie predefinite 85% e 95%, cartella predefinita quella del portale; una cartella illeggibile conta come critica. Esce con codice 1 se c'è qualcosa da segnalare. Sul server serve la riga di crontab `* * * * * php artisan schedule:run` (M6). 88 test.
- `public/stazioni/` è esclusa da git: in produzione è la cartella `stazioni/` dove arrivano i caricamenti FTP (pagine Davis e webcam). In locale contiene solo le 3 immagini di `mottamadesimowebcam` per le prove.
- Le sottopagine si aggiungono in `StazioneController::SOTTOPAGINE` e `ESPRESSIONE_PAGINE`; testata e menu comuni stanno in `layouts/stazione.blade.php`.

Scelte rispetto al vecchio portale: numeri con la virgola decimale, trattino al posto di "0,0" quando il dato manca, etichette in italiano ("Intensità" invece di "Rain rate"), radiazione solare letta davvero (il vecchio codice la mostrava sempre a 0 per WeatherLink v2).

## Come lavora Claude qui

- Composer non raggiunge Packagist dalla shell nel cloud di Claude: i pacchetti li installa l'utente su Windows.
- Per i test Claude impacchetta il progetto con `vendor/` in `storage/app/_claude-progetto.tgz` (escluso da git), lo porta nel cloud e lo prova su MariaDB con il DB `dropediarete_test`.
- La shell di Claude sul PC dell'utente ha git ma non PHP. La cancellazione di file in questa cartella va chiesta all'utente (serve anche a git per i file `.lock`).

## Cartelle da ignorare

`_to_delete/` contiene file dello scheletro Laravel tolti (test di esempio, il CLAUDE.md originale): l'utente può cancellarla.
