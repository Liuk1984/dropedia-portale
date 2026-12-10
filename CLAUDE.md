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

## URL da mantenere

`config/stazioni.php` mappa le cartelle delle vecchie pagine `/stazioni/<cartella>/` sugli Id delle stazioni, ed elenca le cartelle con pagine statiche caricate via FTP dal software Davis (da non toccare). Vanno mantenuti anche `/StationsData/<Pagina>.php?idStazione=N`.

## Grafica

Layout `resources/views/layouts/dropedia.blade.php` e `public/css/dropedia.css`: riprendono le vecchie pagine delle stazioni (sfondo metallico, testata 960x198, barre blu). Numeri formattati all'italiana con `App\Support\Formato`.

## Stato (10 dicembre 2026)

M1 (fondamenta) quasi chiusa: 35 test Pest passano su MariaDB nel cloud di Claude; Larastan livello 6 e Pint puliti.
Da fare per chiudere M1: `php artisan migrate`, `php artisan test` e `php artisan serve` su WAMP (li lancia l'utente), controllo della home con i dati veri.
Poi M2: pagine delle stazioni (ultimi dati, grafici, riepiloghi mensile e annuale, webcam, mappa) con le rotte compatibili con i vecchi URL.

## Come lavora Claude qui

- Composer non raggiunge Packagist dalla shell nel cloud di Claude: i pacchetti li installa l'utente su Windows.
- Per i test Claude impacchetta il progetto con `vendor/` in `storage/app/_claude-progetto.tgz` (escluso da git), lo porta nel cloud e lo prova su MariaDB con il DB `dropediarete_test`.
- La shell di Claude sul PC dell'utente ha git ma non PHP. La cancellazione di file in questa cartella va chiesta all'utente (serve anche a git per i file `.lock`).

## Cartelle da ignorare

`_to_delete/` contiene file dello scheletro Laravel tolti (test di esempio, il CLAUDE.md originale): l'utente può cancellarla.
