# Modulo Deleghe

Deleghe di pagamento F24 dei soggetti dello studio: archivio dei versamenti e
dei crediti di ogni contribuente, generazione delle deleghe per data di
versamento con le compensazioni, controlli di compilazione secondo le tabelle e
le specifiche tecniche dell'Agenzia delle Entrate, ripartizione su più modelli,
ravvedimento operoso, sanzioni civili INPS e INAIL, ciclo di vita fino alla
quietanza, stampa sul modello ufficiale e file telematico per Entratel.

È il punto di raccolta dei versamenti calcolati dagli altri moduli (IMU,
IVA, dichiarazioni): ogni modulo registra i versamenti dovuti
nell'archivio del contribuente, Deleghe genera le deleghe.

## Flusso di lavoro

Si lavora per contribuente, come nella gestione per ditta: "Deleghe F24"
apre l'elenco dei contribuenti (di default i soli clienti) e la scheda del
contribuente ha tre schede:

- **Da versare**: i versamenti non ancora in una delega, raggruppati per
  data di versamento. Per ogni data "Genera la delega" raccoglie quelli
  spuntati (di default tutti) nella delega in bozza di quella data (creata
  se manca), separando ELIDE e accise nei loro modelli, e a richiesta li
  compensa con i crediti disponibili; quelli non spuntati restano da versare
  (es. da pagare in un'altra data o da ravvedere dopo la scadenza). Il
  modello si sceglie quando è possibile (`GenerazioneDeleghe::getModelli`):
  ordinario o semplificato per Erario, Regioni, IMU e tributi locali (di
  default l'ordinario, o il semplificato se c'è già una bozza semplificata
  da completare); ELIDE e accise hanno il loro modello e INPS, INAIL e altri
  enti solo l'ordinario, quindi con il semplificato vanno tolti dalla scelta.
  I versamenti con data superata non si generano: "Ravvedi" apre il calcolo
  del ravvedimento nella delega della data scelta, con i dati del
  versamento, che non risulta più da versare.
- **Deleghe**: le deleghe del contribuente, filtrabili per stato e anno.
- **Crediti**: i crediti da utilizzare in compensazione con importo,
  utilizzi e residuo.

"Nuova delega" chiede la data di versamento (proponendo le date che hanno
versamenti da versare) e vi inserisce subito i versamenti di quella data
spuntati nell'elenco (di default tutti) e ammessi dal modello, con le
compensazioni se richieste; se nel form si cambia la data, i versamenti
della nuova data si scelgono poi dalla delega con "Aggiungi alla delega". Il riepilogo dei
crediti con residuo è anche in testa alla scheda "Da versare".

I versamenti si inseriscono nell'archivio ("Nuovo versamento") o
direttamente in una delega in bozza; dalla delega un versamento si può
togliere con "Togli dalla delega" (torna da versare con la data della
delega) ed eliminando la delega tornano tutti da versare, tranne gli
utilizzi dei crediti e i versamenti calcolati nella delega (ravvedimenti e
sanzioni civili). "Elimina" invece cancella il versamento dall'archivio
(quelli generati da un altro modulo tornano con il suo ricalcolo). Nella
delega in bozza i versamenti da versare della stessa data rimasti fuori
sono elencati e si aggiungono scegliendoli uno per uno. Gli invii telematici, gli
intermediari e i codici tributo restano a livello di studio.

## Installazione

Il modulo è registrato in `MODULE_FOLDERS` e richiede Telonio e
Anagrafica (tabella `conto_corrente`). Script da eseguire come root dopo
quelli di Anagrafica:

1. `Deleghe/Database/schema.sql`
2. `Deleghe/Database/dati-riferimento.sql` (tabelle F24, tassi, regole di
   ravvedimento: necessari anche in produzione, vedi "Tabelle di
   riferimento")

L'immagine Docker deve contenere `bsdtar` (pacchetto `libarchive-tools`,
nel `Dockerfile`) per estrarre l'archivio RAR delle tabelle dell'Agenzia e
`pdftocairo`/`pdftotext` (pacchetto `poppler-utils`) e `qpdf` per
convertire i modelli F24 ufficiali usati dalla stampa e dal PDF. Gli SVG
e i PDF già convertiti sono nel modulo (`Application/Assets/svg` e
`Application/Assets/pdf`): `sisma modelli-f24` serve solo ad aggiornarli.
Il PDF e l'invio usano le librerie PHP FPDF, FPDI e (tramite `Telonio`)
PHPMailer, installate da Composer.

Le fixture (`sisma fixtures`) creano: i conti correnti di Rossi, Alfa e
Verdi; lo studio come soggetto e intermediario Entratel; quattro deleghe
demo (Rossi quietanzata; Alfa con ritenute, INPS e compensazione del
credito IVA 2025 dell'archivio crediti; Verdi con contributi artigiani e un
rigo IMU con origine `Imu`; Rossi F24 ELIDE per l'imposta di registro di
una locazione); versamenti da versare (ritenute di novembre di Alfa,
secondo acconto IRPEF di Rossi, acconto IMU scaduto di Verdi da
ravvedere).

## Modello dei dati

| Entità | Contenuto |
|---|---|
| `Delega` | contribuente (`Soggetto`), modello (ordinario, semplificato, ELIDE, accise), data di versamento, stato, secondo codice fiscale con codice identificativo, conto di addebito (`ContoCorrente`), codice ufficio e atto, identificativo operazione, detrazione IMU, invio telematico, consegna al cliente (data e canale), quietanza (data, canale del pagamento del cliente, protocollo) |
| `Versamento` | versamento del contribuente con la sua data, da versare (senza delega) o in una delega, con l'eventuale secondo codice fiscale richiesto: è il rigo di una sezione del modello (codice tributo o causale, riferimenti dell'ente, rateazione, anno o periodo, flag IMU e detrazione dell'abitazione principale, tipo ed elementi identificativi ELIDE, provincia, codice identificativo e mese accise, numero di certificazione crediti PA, importo a debito o a credito), con descrizione, origine e credito utilizzato |
| `PianoRateazione` | pagamento rateale del saldo e del primo acconto: date delle rate; i versamenti originari sono collegati al piano, le rate sono versamenti generati con origine `Rateazione` |
| `Credito` | credito del contribuente da compensare: dati del rigo a credito, importo, data da cui è utilizzabile, origine; il residuo è l'importo meno gli utilizzi (versamenti collegati) |
| `Ravvedimento` | versamento omesso regolarizzato nella delega: tributo, importo, scadenza originale, termini, circostanza, codici di sanzione e interessi, calcolo, versamento omesso dell'archivio |
| `SanzioneCivile` | contributi INPS o premi INAIL versati in ritardo: importo, scadenza, regime, calcolo per periodi di tasso, causale facoltativa per il rigo |
| `Intermediario`, `InvioTelematico` | intermediari Entratel dello studio; file generati con le deleghe incluse |
| `CodiceTributo`, `CodiceTabellaF24`, `CausaleContributo` | tabelle dell'Agenzia delle Entrate, comuni a tutti gli studi |
| `TassoRiferimento` | tasso delle operazioni di rifinanziamento principali della BCE (ex TUR), dalla fonte BCE |
| `TassoInteresseLegale`, `RegolaRavvedimento`, `RateazioneSecondoAcconto` | dati di riferimento curati nel modulo (`Database/sorgenti`) |

Le sezioni sono l'enum `SezioneF24` (Erario, INPS, Regioni, IMU e altri
tributi locali, INAIL, altri enti previdenziali, ELIDE, accise), con i
campi del rigo (`getCampi`) e i righi del modello (`getRigheModello`); i
modelli l'enum `ModelloF24` (sezioni ammesse, 10 righi complessivi del
semplificato, tipo del record telematico). `Versamento` ha colonne
generiche il cui significato dipende dalla sezione: `codiceEnte` è il
codice regione, il codice del comune o dell'ente; `posizione` la matricola
INPS, il codice ditta INAIL o il codice posizione.

### Enum o entità

Come in Anagrafica: i codici tributo (oltre 2.500), le causali (oltre 600)
e le altre tabelle di decodifica sono **entità** importate dalla fonte;
sezioni, modelli, stati e codici identificativi del secondo codice fiscale
sono **enum** (tabella breve, con comportamento, pubblicata solo in PDF).

Le cifre nei nomi di proprietà e colonne sono ammesse solo come parte di
una parola: nella conversione da camelCase a snake_case sono trattate come
lettere minuscole (`CodiceTabellaF24` → `codice_tabella_f24`), quindi una
colonna non può avere una cifra subito dopo un underscore (`codice_24`).

## Stati della delega

`bozza → confermata → trasmessa → quietanzata` per le deleghe inviate dallo
studio con Entratel, `bozza → confermata → consegnata → quietanzata` per
quelle consegnate al cliente, che le paga da sé; passaggi indietro per
correggere. Solo la bozza è modificabile e aggiornata dai moduli che
generano versamenti; cambiando la data di versamento cambia anche quella
dei suoi versamenti; la conferma richiede una delega senza errori; la
generazione del file telematico porta le deleghe a "trasmessa" e
l'annullamento dell'invio le riporta a "confermata"; la quietanza registra
data di addebito e protocollo.

"Consegna al cliente" (da "confermata") registra data e canale della
consegna (a mano, email/PEC, area clienti, altro): la delega non entra più
nelle forniture telematiche dello studio. Quando il cliente porta la
ricevuta, "Registra quietanza" chiede anche il canale del pagamento (home
banking, banca/sportello, posta, altro) e, facoltativo, il riferimento
(es. CRO). Il percorso è lineare: una delega consegnata si quietanza solo
passando dalla consegna, e la quietanza annullata torna allo stato da cui
viene (consegnata o trasmessa). "Annulla consegna" la riporta a
"confermata" e cancella i dati della consegna.

I passaggi sono in `Services\CambioStatoDelega`, usato dalla scheda della
delega, dall'elenco delle deleghe e dalla stampa con la consegna.

## Elenco delle deleghe dello studio

"Deleghe" (`/delega/elenco`) elenca le deleghe di tutti i contribuenti
dello studio, filtrate per stato (di default le confermate) e periodo di
scadenza, fino a 500. Le deleghe selezionate si possono:

- **stampare insieme**: "Stampa" apre in un'altra scheda un'unica pagina
  con i modelli di tutte le deleghe, una dopo l'altra nell'ordine
  dell'elenco (`stampaMassiva`, al massimo 100 per volta: oltre,
  l'anteprima di stampa del browser diventa troppo lenta). Copie, conferma
  delle bozze e consegna funzionano come nello ZIP qui sotto; intestazione,
  errori e avvisi di ogni delega si vedono solo a schermo;
- **scaricare in un archivio ZIP** con il PDF di ogni delega
  (`F24_<data>_<codice fiscale>.pdf`, con `_2`, `_3`, ... se due deleghe
  hanno lo stesso nome), con tutte le copie o solo quella per il
  contribuente (il semplificato ha sempre una pagina). Con "Conferma le
  bozze", spuntata di default, le bozze senza errori sono confermate prima
  di generare i PDF; con "Segna come consegnate al cliente" le confermate
  (anche quelle appena confermate) diventano consegnate con la data di oggi
  e il canale scelto; le bozze rimaste hanno la filigrana;
- **far avanzare di stato** insieme: conferma (solo le bozze senza
  errori), trasmissione o consegna (data e canale) delle confermate,
  quietanza delle trasmesse e consegnate (data, vuota = la scadenza di
  ogni delega, e per le consegnate il canale del pagamento). Il passaggio
  vale solo per le deleghe per cui è il passo successivo; le altre restano
  come sono e sono elencate nel messaggio. I passaggi all'indietro e il
  protocollo della quietanza si registrano dalla scheda della delega;
- **inviare ai clienti** per e-mail o PEC (vedi "Invio al cliente").

## Copia e ripetizione dei versamenti

Per i versamenti che si ripetono nel tempo (IMU caricata a mano, ritenute,
contributi fissi, rate), `Services\CopiaVersamenti` crea copie inserite a
mano, da versare e indipendenti dall'originale:

- **Copia** (su ogni versamento, anche di deleghe trasmesse o quietanzate):
  apre il form già compilato al mese successivo, da correggere e salvare;
- **Ripeti**: cadenza (mensile, trimestrale, semestrale, annuale) e numero
  di copie, con anteprima; per la rateazione NNRR si ferma all'ultima rata;
- **Duplica** (della delega): riporta a una data scelta i versamenti
  inseriti a mano, esclusi compensazioni (si rifanno sui crediti) e
  versamenti generati dagli altri moduli (li ricalcola il modulo), e a
  richiesta genera subito la delega di quella data.

Spostando la data si aggiornano i riferimenti secondo il formato della
rateazione del codice tributo: mese di riferimento `00MM` (e anno a fine
anno), rata `NNRR`, periodi MM/AAAA, mese delle accise; negli altri casi
l'anno di riferimento avanza degli anni interi (IMU da un anno all'altro).
La data parte dalla scadenza nominale (un 17-19 preceduto solo da giorni
non lavorativi dal 16 è il 16 slittato) ed è spostata al primo giorno
lavorativo. Importi e altri dati restano quelli dell'originale.

## Pagamento rateale del saldo e del primo acconto

Il saldo e il primo acconto di imposte e contributi si possono versare in
rate mensili di pari importo (art. 20, c. 1, D.Lgs. 241/1997, nel testo
modificato dall'art. 8 del D.Lgs. 1/2024; circolare n. 9/E del 2024): la
prima alla scadenza ordinaria, le altre entro il 16 di ciascun mese, non
oltre il 16 dicembre. È utile anche quando la dichiarazione è fatta fuori
dalla suite e nell'archivio si caricano solo i tributi da versare.

Nella scheda del contribuente, "Rateizza" su una data dei versamenti da
versare apre il piano (`RateazioneController`):

- si scelgono i versamenti rateizzabili (`CalcoloRateazione::isRateizzabile`):
  codici tributo con rateazione `NNRR` (saldo e primo acconto di IRPEF,
  IRES, IRAP, addizionali, IVA, cedolare...; non il secondo acconto, che ha
  `0000`, né l'IMU) e contributi INPS con causali AP, CP, P10, PXX;
- si sceglie il numero di rate (al massimo una al mese fino a dicembre); le
  date proposte (il 16) sono modificabili; il versamento slitta al primo
  giorno lavorativo e dal 1° al 20 agosto al 20 agosto
  (`Calendario::termineFiscale`);
- l'anteprima mostra per rata quota, percentuale e interessi.

**Secondo acconto differito da una norma straordinaria.** Il secondo
acconto (codici con rateazione `0000`) non rientra nell'art. 20, ma per i
periodi d'imposta 2023 (art. 4, c. 2, D.L. 145/2023; circolare n. 31/E del
2023) e 2024 (art. 7-quater D.L. 155/2024, conv. L. 189/2024) le persone
fisiche titolari di partita IVA con ricavi o compensi fino a 170.000 euro
hanno potuto versarlo entro il 16 gennaio dell'anno successivo, o in rate
mensili di pari importo il 16 di ogni mese fino a maggio, con gli interessi
dell'art. 20, c. 2 (4% annuo) dalla seconda rata. Le norme sono in
`Database/sorgenti/rateazione-secondo-acconto.csv`
(`Entities\RateazioneSecondoAcconto`: periodo, termine differito, numero
massimo di rate, codici del secondo acconto: IRPEF 4034, forfetario 1791,
regime di vantaggio 1794, cedolare 1841, IVIE 4045, IVAFE 4048): se il
legislatore ripropone la misura basta aggiungere una riga. Per un secondo
acconto di una persona fisica di quei periodi "Rateizza" compare anche dopo
la scadenza ordinaria (per registrare i versamenti fatti) e propone da una
rata (unica soluzione al 16 gennaio) al massimo della norma; il secondo
acconto si rateizza separatamente dagli altri versamenti della data. Il
campo rateazione delle quote e degli interessi (1668) resta vuoto, come
richiede il formato `0000` dei codici. La soglia di ricavi o compensi non è
verificabile dai dati del modulo e resta a carico dell'utente.

Fuori da queste norme, un secondo acconto versato dopo la scadenza in più
versamenti (es. a gennaio e febbraio, senza rateazione) è un ravvedimento
frazionato: "Ravvedi" sul versamento scaduto per la parte versata a ogni
data, con sanzione e interessi (per il forfetario 8944 e 1944).

`Services\CalcoloRateazione` divide ogni versamento in quote di pari importo
(i centesimi residui sulla prima) con la rateazione `NNRR` (per l'INPS
tutte le rate con la causale del pagamento rateale APR, CPR, P10R o PXXR) e
calcola gli interessi
del 4% annuo sulle rate successive alla prima con il metodo delle tabelle
delle istruzioni: la frazione dalla prima alla seconda rata in giorni
commerciali (30/360), arrotondata al centesimo, più 0,33% per ogni mese
(prima rata 30/06: 0,18 - 0,51 - 0,84 - 1,17 - 1,50%). Gli interessi vanno
su righi separati: 1668 per l'Erario (uno per anno di riferimento), 3805 per
le Regioni (per codice regione), 3857 per l'addizionale comunale (per
comune, con la rata), API, CPI e DPPI per l'INPS (per posizione; circolare
INPS n. 105 del 2025).

`Services\RateazioneService` registra le rate con `ArchivioVersamenti`
(origine `Rateazione`, riferimento `rateazione-<id>`) e collega i versamenti
originari al piano: non sono più da versare. Il piano si modifica (le rate
vengono ricalcolate) o si elimina (i versamenti originari tornano da
versare) finché nessuna rata è in una delega confermata, trasmessa o
quietanzata, è regolarizzata con un ravvedimento o è versata in ritardo con
le sanzioni civili.

Una rata non pagata si regolarizza come ogni versamento scaduto: "Ravvedi"
per i tributi, "Versa in ritardo" (sanzioni civili) per i contributi INPS.
Con la quota passa nella stessa delega il rigo degli interessi di dilazione
della rata a cui appartiene (stessa sezione, ente e anno; per l'INPS stessa
posizione), che non è soggetto a sanzione; torna alla data della rata se il
calcolo viene eliminato, o segue un altro ravvedimento della stessa rata (es.
un'altra frazione).

## Crediti e compensazioni

I crediti si registrano nella scheda del contribuente con i dati del rigo a
credito (es. 6099, rateazione 0101, anno 2025) e la data da cui sono
utilizzabili (es. per il credito IVA annuale oltre 5.000 euro il decimo
giorno successivo alla presentazione della dichiarazione, art. 17 D.Lgs.
241/1997). `Services\Compensazioni` crea il rigo a credito nella delega
collegato al credito:

- dalla delega, per ogni credito disponibile, con l'importo proposto pari
  al minimo tra residuo e capienza;
- automaticamente, alla generazione o con "Compensa con i crediti
  disponibili", nell'ordine in cui i crediti sono diventati utilizzabili.

La capienza è il saldo che il credito può ridurre: debiti IMU dello stesso
comune per i crediti IMU, debiti dell'elenco del D.M. 14/1/2014 per i
crediti verso la PA, altrimenti il saldo delle sezioni che ammettono
compensazioni. `ControlloDelega` verifica che gli utilizzi non superino il
credito, che il credito sia del contribuente e utilizzabile alla data della
delega.

## Controlli di compilazione

`Services\ControlloDelega`, usato dai form e dai moduli che generano righe,
applica i formalismi delle tabelle dell'Agenzia per codice tributo e
causale:

- **codice tributo**: sezione giusta, in uso, utilizzo a debito o a credito
  ("modalità di utilizzo"), anno di riferimento richiesto o da non indicare
  e anno massimo rispetto al versamento, rateazione secondo il formalismo
  (`0000` da non compilare, `00MM` mese, `NNRR` rata, `FFFF` rata
  facoltativa, `00T0`/`00T1`/`00T2` codice della regione, dell'ente o della
  provincia, `00T4` codice del comune), codice ufficio e atto richiesti o
  ammessi, identificativo operazione;
- **IMU e tributi locali**: codice ente sulle tabelle indicate dal codice
  (T4 comuni dell'archivio di Anagrafica, T1, T2, T6; T5 solo nel formato);
  un credito IMU richiede debiti IMU dello stesso comune almeno pari;
- **INPS**: sede nella tabella delle sedi, causale nella tabella delle
  causali, matricola nel formato ammesso per la causale (tabella dei
  formati, es. 10 cifre per la DM10, 17 per AF), periodo obbligatorio,
  facoltativo o da non indicare secondo la causale;
- **INAIL**: sede nella tabella, codice ditta, cifra di controllo, numero
  di riferimento, causale di una lettera;
- **altri enti**: ente nella tabella, sede ENPALS nella tabella, causale
  nella tabella dell'ente (se pubblicata), codice posizione numerico;
- **ELIDE**: tipo nella tabella, elementi identificativi obbligatori, da
  non compilare o facoltativi secondo il codice, nessun credito;
- **accise** (modello F24 Accise): ente, provincia (tabella T2), codice
  identificativo, rateazione e mese/anno secondo i formalismi della tabella
  delle accise, nessun credito; codice ufficio e atto nella sezione accise
  se richiesti da un codice accise, altrimenti nella sezione Erario (una
  sola coppia per modello);
- **crediti verso la PA** (codice PPAA, art. 28-quinquies D.P.R.
  602/1973): numero di certificazione della piattaforma obbligatorio (vietato
  negli altri righi); il credito compensa solo i debiti dell'elenco del D.M.
  14/1/2014 (file "Elenco codici tributo pagabili 28 quinquies" dell'archivio,
  colonna `compensabile_crediti_pa`), e la ripartizione lo colloca solo nei
  modelli con quei debiti;
- **delega**: sezioni ammesse dal modello, saldo non negativo, crediti
  collocabili nei modelli, conto di addebito intestato al contribuente (o
  al secondo soggetto per i codici identificativi che lo richiedono).

Avvisi: canale di presentazione con compensazioni (servizi telematici
dell'Agenzia per i crediti erariali, regionali, INPS e INAIL, art. 37,
c. 49-bis, D.L. 223/2006; a saldo zero sempre), più modelli necessari,
IMU senza acconto/saldo, scadenza superata.

## Ripartizione sui modelli

`Services\RipartizioneModelli` divide i righi sui modelli necessari (usati
dalla stampa e dal file telematico):

- righi per sezione nell'ordinario e nell'accise (7 righi accise), 10
  complessivi nel semplificato, 28 nell'ELIDE;
- un solo codice ente per la sezione altri enti in ogni modello;
- saldo non negativo per ogni modello: i crediti si collocano dopo i debiti
  e si dividono tra i modelli se serve; collocando i debiti si lasciano
  liberi tanti righi quanti sono i crediti della sezione;
- un credito IMU solo nei modelli con debiti IMU dello stesso comune, un
  credito PPAA solo nei modelli con debiti compensabili con esso;
- la detrazione per l'abitazione principale una sola volta;
- i righi di un gruppo nello stesso modello, il primo con spazio per tutti:
  tributo, sanzione e interessi di un ravvedimento (stessa origine e
  riferimento), sanzioni civili e contributi versati in ritardo a cui si
  riferiscono (collegati da `ControlloDelega`). Il ravvedimento si
  perfeziona solo con il versamento di tributo, interessi e sanzione
  (circolare 42/E del 12/10/2016, § 4.2): in modelli diversi, pagati e
  addebitati ciascuno per conto suo, uno scartato lascerebbe il
  ravvedimento a metà. Solo un gruppo più grande di un modello si divide;
- i versamenti a debito con gli stessi dati identificativi (sezione, codice
  tributo, ente, rateazione, anno e gli altri campi del rigo) in un solo
  rigo con la somma degli importi (`ModelloCompilato::aggiungi`), come gli
  interessi (es. 1989) e le sanzioni (es. 8901) di più ravvedimenti dello
  stesso anno: lo stesso codice e anno ripetuti nella sezione fanno
  rifiutare la delega allo sportello. I versamenti restano distinti, ognuno
  con la sua origine, e si accorpano solo nel modello stampato e nel file
  telematico; non si accorpano i righi a credito.

## Ravvedimento operoso

Dalla delega in bozza, "Ravvedimento" per le sezioni Erario, Regioni e IMU:
si indicano tributo, importo non versato e scadenza originale; la data di
versamento è quella della delega. Per un versamento dell'archivio con data
superata, "Ravvedi" nella scheda del contribuente apre lo stesso calcolo
nella delega in bozza della data scelta (creata se manca) con i dati del
versamento, collegato al ravvedimento (`versamentoOmesso`): non risulta più
da versare, e torna tale se il ravvedimento (o la sua delega) viene
eliminato, pronto per un nuovo ravvedimento a un'altra data.

**Ravvedimento frazionato** (circolari n. 27/E del 2013 e n. 42/E del
2016): l'importo del ravvedimento può essere una parte del versamento
omesso; sanzione e interessi si calcolano su quella parte alla sua data. Il
versamento resta da versare con il residuo (la scheda del contribuente
mostra la parte ravveduta e il residuo) per un ravvedimento successivo, che
propone il residuo e non lo può superare; non entra nelle deleghe generate
dall'archivio, solo nei ravvedimenti. Cambiando la
data della delega, ravvedimenti e sanzioni civili si ricalcolano alla nuova
data (se un calcolo non è possibile la data non cambia). `Services\CalcoloRavvedimento` applica
(testi vigenti su Normattiva):

- sanzione dell'art. 13, c. 1, D.Lgs. 471/1997: 30%, o 25% per le
  violazioni dal 1/9/2024 (D.Lgs. 87/2024); dimezzata fino a 90 giorni di
  ritardo, ridotta a 1/15 per giorno fino a 15 giorni;
- riduzione dell'art. 13, c. 1, D.Lgs. 472/1997: 1/10 entro 30 giorni, 1/9
  entro 90, 1/8 entro il termine della dichiarazione dell'anno della
  violazione (o un anno), poi 1/7; per le violazioni fino al 31/08/2024 1/7
  entro il termine della dichiarazione dell'anno successivo (o due anni) e
  1/6 oltre;
- circostanza (`CircostanzaRavvedimento`, lett. b-ter e seguenti): dopo il
  verbale di constatazione 1/5; dopo lo schema d'atto (art. 6-bis L.
  212/2000) 1/6, o 1/4 se seguito al verbale. Lo schema d'atto vale solo per
  le violazioni dal 1/9/2024; la riduzione per circostanza sostituisce
  quella per tempo;
- interessi al tasso legale giorno per giorno, base 365, per i periodi di
  vigenza dei tassi.

Il termine della dichiarazione è proposto da `DichiarazioneRiferimento`
(redditi, IRAP e 770: 31 ottobre; IVA: 30 aprile; IMU: 30 giugno dell'anno
successivo; spostato al primo giorno lavorativo da `Telonio\HelperClasses\Calendario`)
ed è modificabile per i termini prorogati.

`Services\RavvedimentoService` genera i versamenti nella delega con origine
`Ravvedimento` tramite `ArchivioVersamenti`: tributo, sanzione e interessi con i codici
della regola (es. IRPEF 4001 + 8901 + 1989); senza codice degli interessi
questi si sommano al tributo (ritenute, Ris. 109/E/2007); senza codice della
sanzione si somma anche la sanzione e il rigo IMU riporta il flag "Ravv."
(Ris. 35/E/2012). Per i tributi senza regola i codici si indicano nel form.
Modificando il ravvedimento le righe vengono ricalcolate.

## Sanzioni civili INPS e INAIL

Dalla delega in bozza, menu "Ravvedimento" → "Sanzioni civili INPS/INAIL":
si indicano contributi, scadenza originale, regime ed eventuale pagamento
spontaneo. `Services\CalcoloSanzioniCivili` applica l'art. 116, c. 8 e
seguenti, L. 388/2000 (regimi in `RegimeSanzioneCivile`):

- omissione: tasso di riferimento BCE + 5,5 punti annui, tetto 40%; con
  pagamento spontaneo entro 120 giorni il solo tasso di riferimento;
- evasione denunciata spontaneamente: tasso + 5,5 punti con pagamento entro
  30 giorni dalla denuncia, + 7,5 entro 90 giorni, tetto 40%;
- evasione: 30% annuo, tetto 60%.

Il calcolo è giornaliero (base 365) per i periodi di vigenza del tasso; il
dettaglio per periodo resta nella sanzione. Di norma l'INPS richiede le
sanzioni con un avviso, quindi il calcolo è un **prospetto**: solo
indicando la causale (es. quella delle sanzioni per artigiani e
commercianti) con sede, matricola e periodo `Services\SanzioniCiviliService`
genera il rigo INPS con origine `SanzioniCivili` tramite
`ArchivioVersamenti`. Per l'INAIL le sanzioni sono richieste dall'istituto e
non si versano con una causale: solo prospetto. Le casse professionali
(sezione altri enti) hanno regolamenti propri e non sono gestite.

Per i contributi INPS e i premi INAIL scaduti dell'archivio (es. una rata
INPS non pagata), "Versa in ritardo" nella scheda del contribuente apre la
delega in bozza della data scelta (creata se manca) e il calcolo con
contributi e scadenza del versamento, che resta collegato
(`versamentoTardivo`): al salvataggio il versamento passa nella delega, ed
eliminando il calcolo torna alla sua scadenza.

## Stampa

"Stampa" compila i modelli F24 ufficiali dell'Agenzia delle Entrate
(ordinario, semplificato, elementi identificativi, accise), uno per ogni
modello della ripartizione: lo sfondo è la pagina del PDF ufficiale
convertita in SVG, i dati sono posizionati sulle caselle con le coordinate
in punti rilevate dal PDF (`Services\Stampa\ModuloUfficialeF24`). Di
default si stampa la copia per il soggetto che effettua il versamento;
"Tutte le copie" aggiunge la 1ª e la 2ª copia per la banca, con l'IBAN del
conto di addebito (il semplificato ha le due copie sulla stessa pagina).
Stampare in A4, senza margini e in scala 100%.

"Scarica PDF" produce le stesse pagine in PDF (`Services\Stampa\PdfF24`,
librerie FPDF e FPDI): lo sfondo è il PDF ufficiale importato come
modello vettoriale da `Assets/pdf`, i campi sono scritti con i caratteri
standard del PDF (Courier e Helvetica in grassetto) negli stessi punti
della stampa. Il file si chiama `F24_<data>_<codice fiscale>.pdf`.

**Bozze.** La bozza non è definitiva: gli altri moduli ne aggiornano i
versamenti. Stampa e PDF della bozza hanno quindi la filigrana "BOZZA – NON
VALIDA PER IL PAGAMENTO" lungo la diagonale di ogni pagina, in rosso e solo
contorno (`PdfF24::FILIGRANA_BOZZA`), e la stampa mostra un avviso: un F24
senza filigrana corrisponde sempre a una delega confermata, con gli importi
fissati. L'anteprima della bozza resta possibile, per esempio per un
controllo o per farla approvare al cliente.

Per la bozza e la delega confermata, accanto a "Stampa" e "Scarica PDF" ci
sono "conferma" (solo per la bozza, spuntata di default; disattivata se la
delega ha errori) e "e segna come consegnata" con il canale (di default a
mano): stampando o scaricando il PDF la bozza diventa confermata e, se
richiesto, la delega consegnata al cliente con la data di oggi. La
scheda resta aperta durante il download o la stampa in un'altra scheda e
si ricarica quando il server risponde (cookie `segnaleDownload`, gestito da
`suite.js` del modulo `Telonio` per i form con
`data-ricarica-dopo-download`), così mostra il nuovo stato.

## Invio al cliente

"Invia al cliente" (delega confermata o già consegnata) manda il PDF della
delega da una casella dello studio (Studio > Posta in uscita, modulo
`Telonio`), scelta a ogni invio: **e-mail ordinaria** o **PEC**. Il
destinatario proposto è l'indirizzo del cliente in anagrafica dello stesso
tipo (il principale per primo, gli altri nell'elenco del campo); oggetto e
testo, con scadenza e saldo, sono proposti e modificabili. Si allegano
tutte le copie (per il pagamento allo sportello) o solo quella per il
contribuente.

Riuscito l'invio la delega diventa **consegnata** con la data di oggi, il
canale (`CanaleConsegna::email` o `pec`) e l'indirizzo
(`destinatarioConsegna`); se il server rifiuta il messaggio resta
confermata e si vede l'errore. La delega già consegnata si può inviare di
nuovo, e la consegna registra l'ultimo invio; annullando la consegna si
tolgono data, canale e indirizzo. Le ricevute di accettazione e consegna
della PEC arrivano nella casella PEC dello studio.

Oggetto e testo proposti vengono dai modelli di `Services\MessaggioDelega`,
con i segnaposto `{nome}` (nome e cognome della persona fisica, altrimenti
la denominazione), `{nominativo}`, `{scadenza}`, `{importo}` (saldo) e
`{studio}`.

**Invio massivo.** Dall'elenco delle deleghe, "Invia ai clienti" manda a
ogni delega selezionata il suo PDF, con oggetto e testo scritti una volta
con i segnaposto e compilati per ogni delega (un segnaposto sconosciuto
blocca l'invio). La casella segue la regola scelta: PEC se il cliente ce
l'ha, altrimenti e-mail (se lo studio le ha tutte e due), solo PEC o solo
e-mail; l'indirizzo è il principale del cliente di quel tipo. Con "Conferma
le bozze", spuntata di default, le bozze senza errori sono confermate
prima; si inviano solo le deleghe confermate (non le già consegnate, per
non mandarle due volte), che diventano consegnate. Il riepilogo elenca le
deleghe inviate, quelle senza recapito del tipo scelto, quelle escluse
perché non confermate e quelle il cui invio non è riuscito, che restano
confermate. Le deleghe si inviano una per volta, al massimo 50 e per 25
secondi per richiesta (sotto i 60 secondi di risposta di nginx e di
`MAX_EXECUTION_TIME`): il riepilogo dice quante ne restano da inviare.

```bash
# aggiorna gli sfondi dai modelli pubblicati dall'Agenzia
docker exec telonio_php sh -c 'cd /var/www/html && sisma modelli-f24'
```

Il comando trova il PDF nella scheda "Modello e istruzioni" di ogni
modello, verifica che alcune parole siano nella posizione attesa e
converte ogni pagina con `pdftocairo -svg`; riscrive inoltre il PDF in
`Assets/pdf` con `qpdf --object-streams=disable`, perché il lettore
gratuito di FPDI non legge i PDF con object stream (quelli dell'Agenzia
sono PDF 1.6 compressi); se l'Agenzia cambia
l'impaginazione si ferma, perché le coordinate dei campi vanno rilevate di
nuovo. `--pdf=CARTELLA` usa PDF già scaricati.

## File telematico (Entratel)

"Invii telematici" genera il file con le deleghe confermate secondo le
"Specifiche tecniche per la trasmissione telematica dei modelli F24 da
parte degli intermediari" (Allegato 2 al provvedimento del 9 marzo 2015,
`Services\Telematico\TracciatoF24`): record A (intermediario), per ogni
delega un record M (contribuente, versante o coobbligato, conto, saldo,
data) e un record V per ogni modello della ripartizione (tipo "A" con
sezione IMU, tipo "B" per l'accise con la sezione accise da posizione 1385,
tipo "8" per l'ELIDE; il semplificato si trasmette come ordinario), record
Z. Il numero di certificazione dei crediti PA è nei righi della sezione
Erario. Record di 1.900 caratteri, campi numerici a zeri e
alfanumerici a spazi, importi in centesimi.

- Addebito sul conto di ciascun contribuente (flag "E", conto della delega)
  o, con addebito unico, sul conto dell'intermediario (flag "Y",
  provvedimento del 21 giugno 2007 prot. 2007/101553).
- Codici identificativi 02, 03 e 07: il secondo soggetto è indicato come
  versante con i dati anagrafici, quindi deve essere in anagrafica; gli
  altri codici come coobbligato.
- Prima della generazione ogni delega è verificata (stato, errori, dati
  anagrafici obbligatori, conto); quelle con problemi non sono
  selezionabili.

Il file va controllato e autenticato con il software dell'Agenzia
(Desktop Telematico) e trasmesso con Entratel; resta salvato nell'invio per
essere scaricato di nuovo. Se viene scartato, "Annulla invio" riporta le
deleghe a confermate.

**CBI (home banking)**: il file F24 per l'home banking segue gli standard
del Consorzio CBI, la cui documentazione è riservata alle banche e alle
aziende aderenti e non è pubblica; il flusso non è implementato. Con la
specifica (dalla banca dello studio o dal Consorzio CBI) si aggiunge un
generatore accanto a `GeneratoreFileF24`, riusando ripartizione e
controlli.

## Versamenti generati dagli altri moduli

Un modulo che calcola versamenti (es. IMU) li registra nell'archivio del
contribuente con `Services\ArchivioVersamenti::registra`, indicando
origine (il modulo) e riferimento (es. id del calcolo); ogni versamento ha
la sua data di versamento:

```php
$acconto = new Versamento($dataMapper);
$acconto->scadenza = new SismaDate('2026-06-16');
$acconto->descrizione = 'IMU acconto 2026';
$acconto->sezione = SezioneF24::tributiLocali;
$acconto->codiceTributo = (new CodiceTributoModel($dataMapper))->getByCodice(SezioneCodiceTributo::tributiLocali, '3918');
$acconto->codiceEnte = 'H501';
$acconto->acconto = true;
$acconto->numeroImmobili = 1;
$acconto->annoRiferimento = 2026;
$acconto->importoDebito = 412.00;
$saldo = ...; // scadenza 16/12
$esito = (new ArchivioVersamenti($dataMapper))->registra($soggetto, 'Imu', 'calcolo-15', [$acconto, $saldo]);
```

- i versamenti restano da versare finché non si genera la delega della loro
  data; con `$destinazione` vanno direttamente in una delega in bozza
  (usato da ravvedimento e sanzioni civili);
- una nuova registrazione con gli stessi origine e riferimento
  **sostituisce** i versamenti precedenti: quelli da versare e quelli in una
  delega in bozza (i nuovi vanno nella stessa delega); un elenco vuoto li
  rimuove;
- i versamenti già in una delega confermata, trasmessa o quietanzata, o
  regolarizzati con un ravvedimento, non si toccano, insieme a quelli della
  stessa data: l'esito (`EsitoRegistrazione::$differenze`) riporta per ogni
  data l'importo registrato e quello ricalcolato, da gestire a mano
  (riportando la delega in bozza, ricalcolando il ravvedimento o con un
  versamento integrativo);
- i versamenti non validi sollevano `InvalidArgumentException` (stesse
  regole dei form, compresi i formalismi dei codici);
- un rigo IMU dell'abitazione principale (3912) può riportare in
  `Versamento::$detrazioneImu` la detrazione già sottratta dall'importo: la
  delega ne indica la somma nel campo "detrazione" della sezione
  (`GenerazioneDeleghe::aggiornaDetrazioneImu`, ricalcolata quando un rigo
  con detrazione entra o esce dalla delega).
- un versamento che la norma vuole con un secondo codice fiscale (es.
  l'imposta di successione versata dall'erede con il codice fiscale del
  defunto e il codice identificativo 08, modulo Successioni) lo indica in
  `Versamento::$codiceFiscaleCoobbligato` e `$codiceIdentificativo`: la
  generazione delle deleghe lo mette solo in una delega con lo stesso
  secondo soggetto (creata con quei dati se manca) e non vi aggiunge i
  versamenti senza secondo soggetto (`GenerazioneDeleghe::isCompatibile`);
  il controllo della delega segnala se il secondo codice fiscale viene
  cambiato.

Nell'interfaccia i versamenti generati mostrano l'origine e non si
modificano; si possono eliminare (un nuovo calcolo li ripropone).

## Tabelle di riferimento

```bash
# aggiorna il database dalle fonti
docker exec telonio_php sh -c 'cd /var/www/html && sisma tabelle-f24'

# rigenera lo script SQL versionato nel modulo
docker exec telonio_php sh -c 'cd /var/www/html && sisma tabelle-f24 --sql=Deleghe/Database/dati-riferimento.sql'
```

Fonti:

- **archivio delle tabelle F24** dell'Agenzia delle Entrate ("Tabelle
  zippate" della pagina
  [Riepilogo tabelle](https://www.agenziaentrate.gov.it/portale/strumenti/codici-attivita-e-tributo/f24-codici-tributo-per-i-versamenti/tabelle-dei-codici-tributo-e-altri-codici-per-il-modello-f24/riepilogo-tabelle)):
  il comando trova nella pagina il link al RAR più recente, lo estrae e
  legge i file xls/xlsx (`LettoreXls` per il formato binario BIFF5/BIFF8,
  `LettoreXlsx` di Anagrafica): codici erariali, regionali e locali,
  IMU e tributi locali, F24 ELIDE, accise con i formalismi, elenco dei
  codici pagabili con i crediti PA, causali INPS e degli altri enti, sedi
  INPS, INAIL ed ENPALS, altri enti, T0, T1, T2, T6, tipi ELIDE, formati
  della matricola INPS (da cui si ricava l'espressione regolare di
  controllo);
- **tasso di riferimento BCE** (operazioni di rifinanziamento principali,
  per le sanzioni civili): serie `FM.B.U2.EUR.4F.KR.MRR_FR.LEV` dalla
  [API dati della BCE](https://data.ecb.europa.eu/data/datasets/FM/FM.B.U2.EUR.4F.KR.MRR_FR.LEV),
  in CSV; `--bce=FILE|URL` per usare una copia;
- **uffici**: tabella del servizio "Ricerca codici tributo" (pagina HTML,
  `--copia=CARTELLA` per riusarla);
- **Database/sorgenti** (nessuna fonte leggibile da programma):
  `tassi-interesse-legale.csv` (decreti annuali del MEF, art. 1284 c.c.) e
  `regole-ravvedimento.csv` (codici di sanzione e interessi per tributo,
  con la risoluzione di riferimento) e `rateazione-secondo-acconto.csv`
  (norme straordinarie sul secondo acconto differito o rateale); il comando
  verifica che i codici esistano nelle tabelle dell'Agenzia. Vanno
  aggiornati a ogni nuovo decreto, norma o risoluzione.

`--archivio=CARTELLA|FILE|URL` usa un archivio già scaricato. Il comando si
ferma senza modificare nulla se nomi dei file, intestazioni o formalismi
cambiano o se una tabella risulta incompleta. Le righe non più presenti
nelle fonti restano con `in_uso = 0`; lo script SQL è idempotente.

Alcune descrizioni delle tabelle dell'Agenzia sono corrotte da conversioni
di codifica (es. "dï¿‚ï¾’imposta"): `LettoreFoglio` ricostruisce il testo
originale; dove la fonte ha perso dei byte resta un carattere errato (es.
"ANNUALITÎ").

## Scadenzario dello studio

`Services\ScadenzeModulo` espone allo scadenzario del modulo
`GestioneStudio` (contratto `Telonio\Interfaces\FonteScadenze`) i
versamenti dell'archivio del contribuente raggruppati per data di
scadenza, compresi quelli registrati dagli altri moduli: una scadenza per
contribuente e data, con il saldo e lo stato delle deleghe. È completata
quando tutti i versamenti sono in deleghe trasmesse, consegnate al cliente o quietanzate, o se
omessi regolarizzati con un ravvedimento. `VersamentoModel::getPerPeriodo`
legge i versamenti dello studio (o del contribuente) con scadenza nel
periodo.

## Testi unici dal 2027

Dal 1° gennaio 2027 si applicano il testo unico versamenti e riscossione
(D.Lgs. 33/2025) e il testo unico delle sanzioni tributarie (D.Lgs.
173/2024), con la decorrenza rinviata dal D.L. 200/2025 (art. 4). Sono
compilativi: rateazione e ravvedimento non cambiano, cambia la
numerazione. L'art. 20 D.Lgs. 241/1997 (pagamenti rateali) diventa l'art.
10 D.Lgs. 33/2025 e l'art. 18 (termini di versamento) l'art. 8. L'art. 13
D.Lgs. 472/1997 (ravvedimento) diventa l'art. 14 D.Lgs. 173/2024, con le
lettere del comma 1 rinumerate (b-ter, b-quater e b-quinquies diventano e,
f e g). L'art. 13 D.Lgs. 471/1997 (omessi versamenti) diventa l'art. 38.
Il messaggio di rateazione non ammessa cita la norma della scadenza del
versamento e gli aiuti citano entrambe. Le corrispondenze sono indicate
sotto la rubrica di ciascun articolo dei testi unici in Gazzetta Ufficiale.
I commenti del codice citano le norme previgenti.

## Multi-studio

Deleghe, versamenti, crediti, intermediari e invii appartengono a uno
studio; i controller verificano l'accesso (`DelegaPermission`,
`SoggettoPermission` di Anagrafica per versamenti e crediti, controllo
dello studio per intermediari e invii).

## Da completare

- pagamento rateale: tasso degli interessi sulle rate dei contributi INPS
  (la circolare INPS indica le causali ma non il tasso; si applica il 4%
  dell'art. 20) da verificare; secondo acconto differito (norme del 2023
  e 2024): la compilazione del campo rateazione delle rate non è indicata
  da una risoluzione dell'Agenzia (si lascia vuoto come richiede il formato
  dei codici) e la soglia dei ricavi non è verificata;

- limiti alle compensazioni (tetto annuo, visto di conformità oltre le
  soglie): oggi non verificati, solo la data da cui il credito è
  utilizzabile;
- standard CBI per l'home banking (specifica non pubblica);
- sanzioni delle casse professionali (regolamenti delle singole casse);
- F24 EP (riservato agli enti pubblici, non ai clienti di uno studio);
- tabella T3 (enti territoriali per prestiti obbligazionari) e T5 (enti
  convenzionati), oggi controllati solo nel formato.
