# Modulo Telonio

Modulo base della suite: studi professionali (tenant), operatori e ruoli,
autenticazione, scrivania con gli indicatori dei moduli, layout comune e
componenti condivisi dagli applicativi.

Non dipende da nessun altro modulo della suite ed è il primo schema da
caricare nel database.

## Installazione

Il modulo è registrato in `MODULE_FOLDERS` per primo: il suo
`Database/schema.sql` (studi, utenti, password, registro degli
aggiornamenti) precede gli script di tutti gli altri moduli. Tabelle e dati
di riferimento di tutti i moduli si creano con `sisma aggiorna-database`
(vedi "Aggiornamenti").

Per creare uno studio in produzione (o un nuovo studio aggiuntivo) con il
suo primo utente amministratore si usa il comando CLI `sisma studio`:

```bash
# creazione guidata interattiva
docker exec -it telonio_php sh -c 'cd /var/www/html && sisma studio crea'

# oppure non interattiva tramite opzioni
docker exec telonio_php sh -c 'cd /var/www/html && sisma studio crea \
  --denominazione="Studio Rossi Associati" \
  --cf=80012345676 \
  --piva=01234560785 \
  --username=m.rossi \
  --cognome=Rossi \
  --nome=Mario \
  --email=m.rossi@studiorossi.it \
  --password=PasswordIniziale123'
```

Per lo sviluppo, lo studio demo (`Studio Demo Associati`), l'utente
amministratore `admin`/`admin` e l'operatore `operatore`/`operatore` vengono
creati dalle fixture (`Application/Fixtures`) eseguendo `sisma fixtures`.

## Accesso persistente

La sessione scade dopo un'ora di inattività (`SESSION_LIFETIME`) e si perde quando il container PHP viene ricreato, per esempio con un aggiornamento. Con la casella **Ricordami su questo dispositivo** del login l'utente resta riconosciuto per 30 giorni (`REMEMBER_ME_LIFETIME` in `Config/configFramework.php`) dall'accesso con la password, poi deve accedere di nuovo: quando la sessione non c'è più, il cookie `telonioRicordami` ricostruisce l'accesso e l'utente resta sulla pagina richiesta.

Il meccanismo è `RememberMeAuthentication` di SismaFramework:
- nel cookie ci sono un selettore e un validatore casuali, nella tabella `token_accesso` solo l'hash del validatore;
- a ogni ripristino il token viene sostituito da uno nuovo, quindi un cookie copiato vale al più fino al successivo uso da parte dell'utente; un validatore sbagliato per un selettore esistente fa revocare tutti i token dell'utente;
- il logout revoca il token del dispositivo; il cambio della propria password revoca quelli degli altri dispositivi e ne dà uno nuovo a quello in uso; la password reimpostata dall'amministratore o con `sisma studio amministratore` e la disattivazione dell'utente li revocano tutti;
- i token degli utenti disattivati o degli studi disattivati non valgono, e quelli scaduti vengono cancellati quando si presentano.

Non va usato su un computer condiviso: chi lo apre entra con l'utente ricordato fino al logout.

## Blocco della sessione

Dopo i minuti di inattività scelti nel profilo (**Blocco per inattività**: mai, 5, 10, 15, 30 o 60 minuti, 15 per default), oppure a mano con il lucchetto nella barra in alto o con **Ctrl+Alt+L**, tutte le schede di Telonio si coprono con una patina scura e il contenuto viene sfocato. Per riprendere serve la password dell'utente collegato; la pagina resta com'era, moduli non salvati compresi.

Il meccanismo è `SessionLock` di SismaFramework, e il blocco vero è sul server:
- con la sessione bloccata le aree riservate rifiutano ogni richiesta: le pagine vanno alla schermata di sblocco (`/blocco/sblocca`, senza dati) e dopo lo sblocco tornano alla pagina richiesta; le chiamate `fetch` ricevono `423 Locked`. Togliere la patina con gli strumenti di sviluppo del browser non permette di navigare, salvare o scaricare;
- l'inattività la misura anche il server, dall'ultima richiesta; `blocco.js` segnala l'attività reale (mouse, tastiera, scorrimento) al massimo una volta al minuto (`/blocco/attivita`), così chi compila a lungo un modulo non viene bloccato al salvataggio;
- dopo 5 password sbagliate la sessione viene chiusa e il token "Ricordami" del dispositivo revocato;
- la sessione bloccata resta aperta (la patina la tiene viva) fino a 8 ore, poi viene chiusa;
- un accesso ricostruito dal cookie "Ricordami" parte bloccato se l'utente ha il blocco per inattività: il cookie si usa solo quando la sessione non c'è più, e senza questa regola aspettare la scadenza della sessione aggirerebbe il blocco. Per chi ha il blocco disattivato, il blocco a mano revoca il token "Ricordami" del dispositivo e lo riemette allo sblocco;
- le schede si bloccano e si sbloccano insieme; il titolo della scheda diventa "Telonio – bloccato" e la stampa della pagina bloccata è vuota.

La patina non toglie dalla memoria del browser i dati della pagina già caricata, leggibili dagli strumenti di sviluppo; il blocco del browser non sostituisce il blocco del sistema operativo (Win+L).

## Layout

Il layout comune (`Views/layout/header.php` e `footer.php`, stili in `Assets/css/suite.css`) ha la barra in alto fissa e, da 992 px di larghezza in su (punto `lg` di Bootstrap), il menu degli applicativi fisso a sinistra con uno scorrimento proprio: scorre solo il contenuto della pagina, che resta lo scorrimento del browser (ricerca, ancore, ripristino della posizione e stampa funzionano come prima; `scroll-padding-top` tiene le ancore sotto la barra).

Sotto i 992 px (tablet in verticale, telefoni) il menu diventa un pannello laterale (`offcanvas-lg` di Bootstrap) che si apre con il pulsante ☰ della barra in alto e mostra anche la denominazione dello studio; il nome dell'utente nella barra resta solo come icona sotto i 576 px. Il blocco della sessione chiude il pannello se è aperto.

L'icona della suite (`Assets/favicon.svg`, la griglia del marchio su fondo scuro) è inclusa nell'intestazione dal frammento `Views/layout/icone.php`, usato dal layout, dall'accesso e dalla schermata di sblocco. Per i browser che non leggono l'SVG e per le pagine senza layout (le stampe dei moduli, i PDF aperti nel browser) c'è `Assets/favicon.ico`, che il browser chiede da solo; per la schermata Home di iPhone e iPad `Assets/apple-touch-icon.png` (180 px, senza angoli arrotondati: li arrotonda il sistema). ICO e PNG si rigenerano dall'SVG con Chrome headless.

Fogli di stile e script si includono con `Risorsa::url('/css/…')`: il framework li serve con `Cache-Control: max-age` (24 ore) senza `Last-Modified` né `ETag`, quindi senza la data di modifica nell'indirizzo il browser userebbe per un giorno i file vecchi con le pagine nuove dopo un aggiornamento.

Per le viste dei moduli: le tabelle vanno dentro un `div.table-responsive`, così sui telefoni scorrono in orizzontale da sole senza allargare la pagina, e le griglie usano le colonne responsive di Bootstrap (`col-md-*`, `col-lg-*`) perché si impilino sugli schermi stretti.

## Modello dei dati

| Entità | Contenuto |
|---|---|
| `Studio` | studio professionale titolare dei dati (tenant): denominazione, codice fiscale (11 cifre per società/studi associati o 16 caratteri per professionista singolo), partita IVA, attivo sì/no |
| `Utente` | operatore dello studio (`Studio`), username univoco, cognome, nome, e-mail, ruolo (`Enumerations\RuoloUtente`: `amministratore` o `operatore`), attivo sì/no, data e ora dell'ultimo accesso, minuti di inattività prima del blocco della sessione (`Enumerations\TempoBloccoInattivita`: mai, 5, 10, 15, 30 o 60; 15 per default) |
| `Password` | hash bcrypt della password dell'utente con data di creazione; le password precedenti restano storicizzate ed è valida quella più recente |
| `TokenAccesso` | token dell'accesso persistente ("Ricordami su questo dispositivo") di un utente su un dispositivo: selettore, hash del validatore, scadenza e data di creazione. Lo gestisce `RememberMeAuthentication` di SismaFramework (vedi [Accesso persistente](#accesso-persistente)) |
| `CasellaPosta` | casella di posta in uscita dello studio, una per tipo (`Enumerations\TipoCasellaPosta`: e-mail ordinaria o PEC): server SMTP, porta, protezione (`Enumerations\CifraturaSmtp`: SSL/TLS, STARTTLS, nessuna), utente, password cifrata (`addEncryptedProperty`, vettore d'inizializzazione proprio), indirizzo e nome del mittente (vuoto: la denominazione dello studio) |

Ogni utente appartiene sempre a uno studio (`utente.studio_id NOT NULL`):
non esiste un account web trasversale a più studi. L'autenticazione
(`UtenteModel::getValidAuthenticableInterfaceByIdentifier` e
`SuiteController::caricaUtente`) richiede che siano attivi sia l'utente sia
lo studio di appartenenza.

## Ruoli e gestione via web

All'interno dello studio gli utenti hanno uno dei due ruoli definiti in
`Enumerations\RuoloUtente`:

- **`amministratore`**: oltre a operare su tutti gli applicativi della suite,
  può modificare i dati identificativi del proprio studio (`/studio/update`)
  e gestire gli utenti dello studio (`/utente/index`, `/utente/create`,
  `/utente/update`, `/utente/password`) e la posta in uscita
  (`/casella-posta/index`), verificati da `StudioPermission`
  (`StudioVoter`) e `UtentePermission` (`UtenteVoter`).
- **`operatore`**: opera sugli applicativi dello studio e gestisce solo il
  proprio profilo personale (`/profilo/update`) e il cambio della propria
  password (`/profilo/password`, previa verifica della password attuale).

Regole di sicurezza applicate da `UtenteForm`:

- un amministratore non può disattivare il proprio account né revocare a se
  stesso il ruolo di amministratore;
- non è possibile disattivare o declassare un amministratore se nello studio
  non resta almeno un altro amministratore attivo.

## Posta in uscita

Gli studi inviano documenti ai clienti (es. le deleghe F24) da due
caselle, configurate in Studio > Posta in uscita (`CasellaPostaController`):
l'**e-mail ordinaria** e la **PEC**, scelte a ogni invio. Ognuna ha il suo
server SMTP; "Invia una prova" manda un messaggio all'utente collegato.

- La password SMTP è cifrata nel database con `ENCRYPTION_PASSPHRASE`;
  lasciata vuota nella modifica resta quella salvata, e senza utente
  l'autenticazione non si usa e la password viene tolta.
- Senza la casella e-mail dello studio valgono i parametri `MAIL_*` del
  `.env` dell'installazione (`InvioPosta::getCasellaAmbiente`), con il nome
  dello studio come mittente. La PEC non ha alternative: ha valore di PEC
  (d.P.R. 68/2005) solo il messaggio che parte dalla casella PEC dello
  studio, con il server del gestore (di norma porta 465, SSL/TLS).
- `Services\Posta\InvioPosta::invia(Studio, TipoCasellaPosta, Messaggio)`
  invia un messaggio in testo semplice con allegati (`Messaggio::allega`)
  tramite PHPMailer e restituisce il Message-ID; casella mancante,
  indirizzo non valido o errore del server sollevano
  `InvioPostaException`, con il messaggio da mostrare all'utente. La
  consegna al server è una closure sostituibile, usata nei test.

In sviluppo la fixture `CasellaPostaPecFixture` configura la PEC dello
studio demo su Mailpit (http://mail.telonio.localhost), dove arrivano
anche le e-mail dei parametri `MAIL_*`.

## Comando CLI (`sisma studio`)

`Console\Commands\StudioCommand` gestisce il ciclo di vita degli studi
(tenant) e il recupero degli accessi di amministrazione da terminale:

```bash
# elenca gli studi registrati e i relativi utenti con ruolo e stato
docker exec telonio_php sh -c 'cd /var/www/html && sisma studio'

# crea un nuovo studio e il suo primo amministratore
docker exec -it telonio_php sh -c 'cd /var/www/html && sisma studio crea'

# aggiunge un amministratore a uno studio esistente (per ID o codice fiscale),
# oppure promuove/riattiva e reimposta la password se lo username esiste già nello studio
docker exec -it telonio_php sh -c 'cd /var/www/html && sisma studio amministratore --studio=80012345676'

# sospende o riattiva l'accesso per tutti gli utenti di uno studio
docker exec telonio_php sh -c 'cd /var/www/html && sisma studio disattiva --studio=1'
docker exec telonio_php sh -c 'cd /var/www/html && sisma studio attiva --studio=1'
```

## Aggiornamenti

### Database (`sisma aggiorna-database`)

Porta il database alla versione del codice con gli script dei moduli in
`<Modulo>/Database`, nell'ordine di `MODULE_FOLDERS` (dipendenze prima),
collegandosi come root con `DB_ROOT_PASSWORD` (l'utente dell'applicazione ha
solo i permessi DML). Il piano (`Services\Aggiornamenti\PianoAggiornamentoDatabase`):

- **modulo non installato** (nessuna tabella del suo `schema.sql` esiste):
  `schema.sql`, registrazione degli `aggiornamento-<versione>.sql` (lo
  schema è già quello della versione) e `dati-riferimento.sql`;
- **modulo installato**: gli `aggiornamento-<versione>.sql` non registrati,
  in ordine di versione, poi `schema.sql` (tabelle nuove), la registrazione
  e `dati-riferimento.sql`.

Le migrazioni dei dati che non si scrivono in SQL (es. le partite aperte
ricavate dalle registrazioni già presenti in Contabilita 0.8.1) sono script
`aggiornamento-<versione>.php` che restituiscono una funzione con un
parametro per i messaggi:

```php
<?php
return function (callable $messaggio): void {
    // migrazione idempotente con le entità e i servizi del modulo
    $messaggio('fatto');
};
```

Per i moduli installati si eseguono alla fine, dopo lo schema e i dati di
riferimento di tutti i moduli, e si registrano come gli script SQL; sui
moduli nuovi si registrano soltanto (non ci sono dati da migrare). Così
`aggiorna.sh`, che esegue `sisma aggiorna-database`, non richiede passi
manuali.

Il registro è la tabella `aggiornamento_database` (modulo, script, data).
Sui database aggiornati a mano, prima del registro, gli script di
aggiornamento vengono rieseguiti una volta: per questo **tutti gli script
devono essere idempotenti** (`CREATE TABLE IF NOT EXISTS`, `ADD COLUMN IF
NOT EXISTS`, `FOREIGN KEY IF NOT EXISTS`, `INSERT ... ON DUPLICATE KEY
UPDATE`, `UPDATE ... WHERE <colonna> IS NULL`) e creare essi stessi le
tabelle che modificano. Le `SELECT` degli script (es. dati da completare
dopo una modifica dello schema) vengono stampate. Al termine il comando
elimina `Cache/referenceCache.json`; con `--simula` mostra il piano.

### Versioni (`sisma aggiornamenti`, avviso in scrivania)

`Services\Aggiornamenti\ArchivioRelease` legge le release dall'API pubblica
di GitHub (solo pubblicate, con tag semver, archivio zip e impronta
SHA-256); `ControlloAggiornamenti` sceglie l'ultima successiva alla
versione installata (`www/composer.json`) nel canale
(`Enumerations\CanaleAggiornamenti`: alpha, beta, rc, stabile; ogni canale
accetta le versioni più stabili) di `CANALE_AGGIORNAMENTI` o, se assente,
della versione installata. `sisma aggiornamenti` interroga sempre GitHub
(`--formato=shell` per `aggiorna.sh`); la scrivania, solo per gli
amministratori, usa la cache `Cache/aggiornamenti.json` (12 ore, un'ora
dopo un errore di rete, timeout di 5 secondi) e si disattiva con
`CONTROLLO_AGGIORNAMENTI=false` o con una configurazione non valida.
Le versioni installate (suite da `www/composer.json`, moduli da
`module.json`, lette una volta per richiesta da `HelperClasses\Versioni`;
`ModuloSuite::getVersione()`) sono nel piè di pagina comune e nei riquadri
della scrivania.
L'installazione dell'aggiornamento è a cura di `aggiorna.sh` nella radice
del progetto (vedi il README principale, "Aggiornamento").

## Architettura e componenti condivisi

- **`BaseClasses\SuiteController`**: controller base esteso dai controller
  di tutti i moduli della suite; verifica la sessione autenticata, espone
  `$this->utente` e `$this->studio`, gestisce il token CSRF, i messaggi
  flash e la validazione congiunta di più form (`isInvioValido`).
- **`Enumerations\ModuloSuite`**: registro degli applicativi della suite
  mostrati nella barra laterale e nella scrivania; un modulo risulta
  disponibile quando è registrato in `Config\MODULE_FOLDERS`.
- **Scrivania (`HomeController`)**: interroga automaticamente per ciascun
  modulo disponibile l'eventuale servizio `<Modulo>\Application\Services\RiepilogoScrivania::getIndicatori(Studio)`.
- **Scadenze dei moduli (`Interfaces\FonteScadenze`, `Services\Scadenza`,
  `Services\RaccoltaScadenze`)**: ogni modulo che ha scadenze le espone
  con la classe `<Modulo>\Application\Services\ScadenzeModulo`, che
  implementa `FonteScadenze::getScadenze(Studio, dal, al, ?soggetto)` e
  restituisce oggetti `Scadenza` (modulo, riferimento stabile, termine
  effettivo, descrizione, soggetto, importo, collegamento, completata);
  `RaccoltaScadenze` le raccoglie dai moduli disponibili in ordine di
  data. Lo scadenzario del modulo `GestioneStudio` le usa senza dipendere
  dai moduli che le producono: un nuovo modulo vi entra dichiarando la
  sua fonte.
- **Helper di vista (`HelperClasses`)**:
  - `Layout::percorso`: inclusione di `header` e `footer` comuni da
    qualsiasi modulo;
  - `Risorsa::url`: indirizzo di un foglio di stile o di uno script dei
    moduli con la data di modifica del file (`/css/suite.css?v=…`), da usare
    in ogni `<link>` e `<script>` verso le `Assets`;
  - `Html`: escaping, formattazione di date e valori delle entità, classi e
    messaggi di errore dei form;
  - `Campo`: generazione uniforme dei campi Bootstrap 5 (`testo`, `data`,
    `password`, `areaTesto`, `selezione`, `selezioneEnum`, `spunta`,
    `autocompleta`).
- **Validatori fiscali e bancari (`HelperClasses`)**:
  - `CodiceFiscale`: normalizzazione, validazione formale (persone fisiche a
    16 caratteri, omocodie comprese, e codici numerici a 11 cifre), calcolo
    ed estrazione di sesso, data di nascita e codice catastale;
  - `PartitaIva`: normalizzazione e controllo di validità a 11 cifre;
  - `Iban`: normalizzazione, formattazione, verifica modulo 97 (ISO 13616) e
    controllo del CIN nazionale per i conti italiani.
- **Termini fiscali (`HelperClasses\Calendario`)**: giorni lavorativi con
  le festività nazionali (art. 2 L. 260/1949, Lunedì dell'Angelo e, dal
  2026, il 4 ottobre, L. 151/2025), primo giorno lavorativo per i termini
  che cadono di sabato o in un giorno festivo (art. 7, c. 1, lett. h, D.L.
  70/2011) e `termineFiscale`, che prima differisce al 20 agosto i termini
  dal 1° al 20 agosto (art. 37, c. 11-bis, D.L. 223/2006); usato da tutti
  i moduli che calcolano scadenze.
