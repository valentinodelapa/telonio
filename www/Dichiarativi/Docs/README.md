# Modulo Dichiarativi

Dichiarazioni fiscali dei contribuenti dello studio. La versione 0.1 gestisce
la **dichiarazione IVA annuale** (modello IVA 2026 per l'anno 2025),
proposta dai registri e dalle liquidazioni della Contabilità, con i
controlli delle specifiche tecniche, il file telematico, il saldo da
versare e il credito da compensare registrati in Deleghe F24, e il **modello
IVA TR** per il credito trimestrale. Dalla 0.5 gestisce anche il
modello **Redditi Persone fisiche 2026** (anno 2025): redditi fondiari
dagli immobili e dai contratti di locazione dell'Anagrafica, lavoro
dipendente e pensione dall'archivio delle Certificazioni Uniche, redditi
d'impresa e di lavoro autonomo dalla Contabilità, IRPEF, addizionali e
cedolare secca, versamenti e crediti in Deleghe e file telematico. Dalla
0.12 gestisce anche i modelli delle società: **Redditi Società di
persone** e **Redditi Società di capitali 2026**, con il consolidato
nazionale e la trasparenza fiscale, il modello **Consolidato nazionale e
mondiale (CNM)** della consolidante e il modello **IRAP 2026** (fornitura
XML). Dalla 0.18 gestisce anche la **Certificazione Unica 2026** e il
**modello 770/2026** dei sostituti d'imposta per i compensi di lavoro
autonomo, le provvigioni e i redditi diversi, dalle ritenute operate
registrate in Contabilità e dai versamenti in Deleghe. Dalla 0.19 gestisce
anche il modello **Redditi Enti non commerciali 2026** e l'IRAP degli
enti (quadro IE), con l'attività commerciale separata dai conti della
contabilità dell'ente. Dalla 0.23 gestisce anche il **modello 730/2026**
presentato al professionista abilitato, calcolato con il motore del
modello Redditi PF, con il prospetto di liquidazione 730-3, il 730-4 per il
sostituto e il file XML.

Il contribuente è il soggetto dell'Anagrafica; partita IVA, natura
giuridica, codice ATECO, regime e periodicità IVA si leggono dai dati
fiscali storicizzati, il firmatario dai legami (rappresentante legale) e
l'intermediario da Deleghe.

## Flusso di lavoro

"Dichiarazioni fiscali" apre l'elenco dei contribuenti (di default i soli
clienti) con le dichiarazioni dell'anno d'imposta scelto (di default
l'anno precedente). La scheda del contribuente elenca i modelli con il
motivo per cui un modello non è dovuto (ad esempio un regime senza
liquidazioni IVA) e i versamenti registrati dalle dichiarazioni.

"Proponi la dichiarazione" crea la dichiarazione dell'anno con il
frontespizio proposto (natura giuridica, rappresentante legale con il
codice di carica, intermediario predefinito dello studio con l'impegno a
trasmettere) e i quadri compilati dai dati della suite. Nella
dichiarazione:

- i **quadri** si consultano per scheda (solo i campi compilati, con la
  descrizione delle specifiche tecniche) e si modificano con "Modifica il
  quadro", che elenca tutti i campi del quadro: i valori cambiati
  diventano **manuali** e la proposta successiva non li sovrascrive (li
  segnala tra gli avvisi se diversi dal proposto); "Ripristina" li riporta
  al valore proposto; dopo il salvataggio i totali sono ricalcolati;
- **Riproponi i quadri** rilegge i dati della suite mantenendo i valori
  manuali;
- **attività separate**: se l'azienda ha attività con contabilità
  separata in Contabilità, la proposta crea un modulo per attività (la
  prima è il modulo 1) e li rinumera con i valori; questi moduli seguono
  le attività e non si eliminano dalla dichiarazione;
- **più moduli**: "Aggiungi modulo" crea il modulo di un'attività con
  contabilità separata non tenuta nella suite (compilato a mano), di un soggetto partecipante a
  un'operazione straordinaria (proposto dalla contabilità del soggetto
  scelto nell'Anagrafica, con la partita IVA nel VA1 e, se indicata, la
  data dell'operazione che limita operazioni e liquidazioni proposte a
  quelle precedenti) o della prima
  frazione d'anno della procedura concorsuale (VA3); i moduli si scelgono
  sopra le schede dei quadri e si eliminano con i loro valori (i
  successivi sono rinumerati);
- **altri quadri** (VC, VD, VO, VQ, ...) si aprono dal menu "Altro quadro"
  delle schede e si compilano a mano;
- l'**organo di controllo** che sottoscrive in alternativa al visto si
  propone dai legami dell'Anagrafica (revisore, sindaci in carica) o si
  indica componente per componente; il **visto di conformità** (del
  professionista o del CAF imprese con il responsabile dell'assistenza
  fiscale) e l'esonero (premialità ISA) sono nel frontespizio;
- **errori** (dati obbligatori mancanti) e **segnalazioni** (controlli di
  rispondenza delle specifiche non superati, di solito per correzioni a
  mano) sono mostrati in testa: con segnalazioni il file si genera solo
  con il flag di conferma nel frontespizio;
- **Registra saldo e credito in Deleghe** porta il risultato nell'archivio
  dei versamenti e dei crediti, con la modalità del saldo scelta (unica
  soluzione, rate, differimento con la maggiorazione) e, con il pro-rata,
  la percentuale provvisoria dell'anno successivo in Contabilità;
- **File telematico** scarica la fornitura (`IVA26_<codice fiscale>.txt`)
  da controllare e autenticare con il software dell'Agenzia delle Entrate;
- **Segna presentata** annota data e protocollo e registra il credito
  oltre 5.000 euro; "Riporta in bozza" lo annulla se non ancora usato. La
  correttiva nei termini e l'integrativa si predispongono riportando in
  bozza la dichiarazione e cambiandone il tipo nel frontespizio;
- **Stampa** è la stampa di controllo dei campi compilati, da far firmare
  al contribuente;
- **Modello ufficiale (PDF)** stampa la dichiarazione sul modello
  approvato dall'Agenzia delle Entrate (Redditi PF 2026, IVA 2026, IVA
  TR), per la copia da consegnare al contribuente (art. 3, comma 9, D.P.R.
  322/1998).

## Installazione

Il modulo è registrato in `MODULE_FOLDERS` e in `ModuloSuite`; richiede
Telonio (>= 0.6.2), Anagrafica (>= 0.6.0), Deleghe (>= 0.5.0),
Contabilita (>= 0.7.0, per i righi della dichiarazione dei conti e i
componenti del reddito per cassa) e Oneri (>= 0.1.0, per le spese dei
quadri RP ed E). `sisma aggiorna-database` esegue
`Dichiarativi/Database/schema.sql` e
`Dichiarativi/Database/dati-riferimento.sql` (catalogo dei campi e dei
quadri e aliquote delle addizionali all'IRPEF, generato da `sisma
tabelle-dichiarativi --sql`). Con il modulo IMU installato il quadro RB
usa anche le caratteristiche IMU degli immobili.

Le aliquote dell'addizionale comunale si aggiornano dall'elenco
pubblicato ogni anno dall'Agenzia delle Entrate: `sisma
addizionali-comunali` scarica il PDF indicato in
`Database/sorgenti/addizionali.csv` e riscrive
`addizionali-comunali-<anno>.csv`; la tabella regionale
(`addizionali-regionali-<anno>.csv`) si trascrive dalle istruzioni del
modello. Poi `sisma tabelle-dichiarativi` importa le tabelle.

## Stampa sul modello ufficiale

`PdfDichiarazione` sovrappone i valori alle pagine dei modelli in PDF
pubblicati dall'Agenzia delle Entrate (FPDI): le pagine del frontespizio
(e, nel Redditi PF, la copertina e la scheda delle scelte dell'otto,
cinque e due per mille) sempre, le pagine dei quadri con almeno un valore,
una copia per modulo con il codice fiscale e il numero del modulo in
testa. Gli importi sono allineati a destra prima del ",00" stampato e
sulla sua linea; nel modello IVA TR, che ha i centesimi, la parte intera
finisce alla virgola stampata e i centesimi vanno nelle due celle dopo.
Le caselle si barrano con una X; nelle caselle divise in celle (codici
fiscali, partite IVA, codici attività, percentuali, numero dei moduli) va
un carattere per cella. Ogni pagina ha le dimensioni del modello, senza
riduzioni: le pagine del modello IVA TR sono più larghe di un A4. I campi compilati che non hanno una casella
nel modello (strutture particolari non riconosciute) vanno in un elenco in
fondo, con codice, descrizione e valore: nessun dato resta fuori dalla
stampa.

Fascicoli e posizioni sono nel modulo (`Application/Assets/modelli`:
`<modello>-<anno>-<fascicolo>.pdf` e `<modello>-<anno>.csv`, con codice
del campo, pagina, riquadro della casella, bordi delle celle,
allineamento e posizione della virgola dei centesimi); `sisma modelli-dichiarativi` serve solo ad aggiornarli:

```bash
docker exec telonio_php sh -c 'cd /var/www/html && sisma modelli-dichiarativi --modello=RPF --anno=2026 --dettaglio'
```

Il comando scarica i fascicoli elencati in `Database/sorgenti/modelli.csv`
(con il numero di pagine atteso: un modello impaginato diversamente si
ferma), li riscrive senza object stream (`qpdf`, il lettore libero di
FPDI non legge i PDF compressi) e ne legge le posizioni dei campi del
catalogo (`LettoreModelloPdf`, con `pdftocairo -svg` e `pdftotext -bbox`
di poppler-utils): i righi sono le fasce tra le linee che attraversano la
colonna delle sigle ("RN1", "RA12", anche su due colonne come VM1-VM12),
ogni casella ha in alto a sinistra il numero della colonna e il ",00"
degli importi ne segna la fine; le tabelle con i numeri nella sola prima
riga (quadro RX, righi RP42-RP47, quadri TA-TE del modello IVA TR) prendono
le colonne dalla griglia dell'intestazione, i righi senza caselle proprie
quelle del rigo sopra; le cifre stampate dopo il ",00" sulla stessa linea
sono aliquote, non numeri di colonna (righi VE1-VE23 e VF1-VF13). Le
colonne con la lettera ("1A", "12B") hanno nei cataloghi più forme del
codice (RD01006A, RF0640A1, RH001A12, NF001A01): si usa quella presente
nel catalogo. Le
posizioni del frontespizio, che riporta i dati del record B
(`DatiFrontespizioStampa`), quelle dei quadri TC e TD del modello IVA TR,
della colonna laterale e delle sezioni III e V del quadro FC dei modelli
Redditi, dei righi del prospetto VD senza numeri di colonna e le
correzioni sono rilevate a mano in
`Database/sorgenti/posizioni-<modello>-<anno>.csv` (la colonna `celle`
vi indica il numero di celle uguali della casella). Tutte le posizioni,
lette o corrette, passano poi dalla rifinitura sulla pagina
(`LettoreModelloPdf::rifinisci`): gli importi prendono la fine e la linea
del ",00" stampato o, nei modelli con i centesimi, la virgola e le due
celle dei centesimi; le caselle divise da tacche verticali regolari
prendono i bordi delle celle. Campi collocati: Redditi PF 2026 4.288 su
4.605, IVA 2026 1.093 su 1.144, IVA TR 356 su 413, Redditi SP 2026
3.575 su 3.984, Redditi SC 2026 5.440 su 5.973, Redditi ENC 2026 4.298
su 4.655, CNM 2026 1.533 su 1.731, IRAP 2026 858 su 888; gli altri (tra
cui il quadro VO, che si stampa con il modello IVA) vanno nell'elenco
finale. I frontespizi delle società e degli enti (Redditi SP, SC ed ENC,
CNM, IRAP) hanno i dati del
record B o del frontespizio XML (`DatiFrontespizioStampa`: periodo,
stato e situazione, rappresentante, canone RAI, caselle ISA, CPB,
consolidato e trasparenza, organo di controllo, regione dell'IRAP). Il
telefono va nelle caselle del prefisso e del numero
(`Frontespizio::getTelefoniStampa`): il prefisso è la parte prima di uno
spazio, una barra, un trattino o un punto del recapito dell'anagrafica
(dei cellulari scritti senza separatori le prime tre cifre; un telefono
fisso scritto senza separatori va tutto nel numero); nel 730 e nel
Redditi PF il telefono fisso e il cellulare hanno caselle separate,
negli altri modelli c'è il recapito principale. Il modello si sceglie
dall'anno della dichiarazione (`getAnnoModello`): per gli anni senza
fascicoli il pulsante non compare.

## Modelli ISA

Il modello ISA allegato a una dichiarazione Redditi è a sua volta una
dichiarazione, del modello `ISA` (`ModelloDichiarativo::isa`), con il
codice dell'ISA applicato (`dichiarazione.isa`, es. EM01A) e il
collegamento alla dichiarazione Redditi (`dichiarazione_redditi_id`): ne
riusa stati, valori dei campi (proposti o inseriti a mano), maschere dei
quadri e stampe. Non ha una fornitura propria: i suoi record P, Q ed R si
allegano a quelli della dichiarazione Redditi.

Dalla scheda della dichiarazione Redditi (sezione "Modelli ISA",
`Services\Isa\ModelliIsa`) si crea un modello per categoria di reddito il
cui quadro contabile è compilato (RG o RF per l'impresa, RE per il lavoro
autonomo), con l'ISA dell'attività del quadro (`IndiceIsaModel`); la causa
di esclusione del quadro è riportata (con una causa di esclusione il
modello non si presenta, salvo i casi delle istruzioni). La proposta
(`Services\Isa\PropostaIsa`, anche con "Riproponi") compila:

- il frontespizio: codice attività e comune del domicilio fiscale al 31
  dicembre dell'anno;
- il quadro F dal quadro RG (o RF), con le corrispondenze dei controlli di
  coerenza tra modelli ISA e Redditi (allegato 2 al provvedimento del 27
  febbraio 2026): F01 = RG2 col. 2, F03 = RG5 col. 1 (RF12 col. 1), F06 e
  F08 = RG13, F07 e F09 = RG38, F17 campo 4 = maggiorazioni dei righi RG22
  (codici 27, 28, 29, 36, 37, 38, 42, 43, 44, 47, 53, 54) o RF55, F20 = RG28
  col. 2 (RF60 col. 2), F29 il regime contabile; e i righi con lo stesso
  contenuto del quadro RG (F02, F10, F13 campo 4, F14, F15); dalla
  contabilità, con lo stesso criterio di cassa (RG) o di competenza (RF) e
  la parte deducibile (`ComponentiReddito::getPerRigoIsa`), i righi dei
  costi per natura secondo il rigo ISA dei conti o, senza, la voce del
  conto economico CEE: altri proventi (F05, A5), servizi (F12, B7),
  godimento di beni di terzi (F13, B8), accantonamenti (F16, B12 e B13),
  oneri diversi (F17, B14 più le maggiorazioni), gestione finanziaria
  (F18, C15 e C16; F19, C17), e i campi "di cui" indicati sui conti (F12
  campo 2, F13 campi 2-4, F14 campi 2-4, F17 campi 2 e 8); con la
  contabilità ordinaria anche ricavi (F01, A1), acquisti (F10, B6),
  personale (F14, B9) e ammortamenti (F15, B10); con la semplificata
  questi righi vengono dal quadro RG, più o meno i componenti dei conti
  che il rigo ISA sposta rispetto alla voce (es. consulenze da F12 a F14);
  volume d'affari (F23 =
  VE50) e IVA sulle operazioni imponibili (F25 = VE26) dalla dichiarazione
  IVA dello stesso anno, se è nella suite;
- il quadro H dal quadro RE, rigo per rigo come nei controlli di coerenza
  (H02-H20);
- il numero dei collaboratori dell'impresa familiare (A06, colonna 1) dai
  legami "Collaboratore familiare" vigenti nell'anno;
- le unità locali: numero (B00) e comune di ciascuna (i campi "Comune" del
  quadro B, in ordine) dalle sedi operative dell'anagrafica vigenti
  nell'anno; gli altri dati delle unità (superfici, tipologie), diversi da
  un ISA all'altro, restano a mano.

Dal registro dei cespiti (`Contabilita`, `BeniStrumentali`) si
propongono il valore dei beni strumentali (F21, campo 1; H01 per i
professionisti: costo storico ragguagliato ai giorni di possesso su 365,
senza immobili, avviamento e immobilizzazioni in corso, i beni mobili ad
uso promiscuo al 50%, per le imprese i beni del 1994 e del 1995 ridotti
del 10 e del 20 per cento, per i professionisti i mezzi di trasporto nel
limite del costo fiscale) e le quote di ammortamento dei beni mobili
strumentali (F15, campo 2); i beni in locazione finanziaria e in comodato
restano a mano.

Concordato preventivo biennale (quadro P, `Services\Isa\ConcordatoIsa`):
con i requisiti (P01) e l'assenza di cause di esclusione (P02) indicati nel
quadro P il software calcola la proposta dell'Agenzia (redditi e valori
della produzione IRAP proposti per il 2026 e il 2027, P06-P09, nella
scheda); "Aderisci" la copia nel quadro con l'accettazione (P10) e
ricalcola il modello (il software in modalità batch toglie l'accettazione
dal file restituito, `rimuoviAccettazioneProposta`: `CalcoloIsa` la
riaggiunge ai record Q, dopo gli altri campi del quadro P), "Non aderire" o "Revoca l'adesione" svuota il
quadro. Il quadro P compilato senza l'accettazione è un errore (allegato
2 al provvedimento del 27 febbraio 2026, controllo 4.1.1). Con l'adesione,
per il primo periodo (`ConcordatoIsa::getMaggiorazioneAcconto`, art. 20,
commi 2 e 3, del D.Lgs. 13/2024 nel testo in vigore per il 2026) è dovuta
la maggiorazione dell'acconto delle imposte sui redditi determinato con il
metodo storico: il 10 per cento della differenza, se positiva, tra il
reddito concordato del 2026 (P06) e il reddito del periodo precedente
rettificato (il reddito rilevante ai fini del concordato, P04, o, se il
software non lo indica, il reddito del quadro F o H, con un avviso sulle
rettifiche degli artt. 15 e 16); "Registra versamenti" la scrive in Deleghe
con il codice tributo 4068 alla scadenza del secondo acconto. Non è dovuta
per il rinnovo del concordato (comma 3-bis: quadro CP compilato nella
dichiarazione Redditi); l'IRAP non riguarda le persone fisiche.

La comunicazione del concordato (provvedimento del 27 febbraio 2026, punti
4 e 5; specifiche Redditi PF, par. 43) usa la casella "Comunicazione CPB"
del frontespizio Redditi (campo 11 del record B):

- con la dichiarazione, l'adesione è il quadro P del modello ISA allegato;
  la spunta "Revoca delle adesioni al concordato preventivo biennale con
  la dichiarazione" del frontespizio dà il codice 3, che revoca le adesioni
  già comunicate (con l'eventuale nuova adesione nel modello allegato);
- con invio autonomo, entro gli stessi termini, la scheda del modello ISA
  dà due file (`GeneratoreRedditi::generaComunicazioneCpb`) con il solo
  frontespizio della dichiarazione Redditi collegata: dati anagrafici,
  residenza, rappresentante, impegno dell'intermediario e firme, senza le
  sezioni escluse dalle specifiche (domicilio fiscale, scelte dell'otto,
  cinque e due per mille, caselle dei quadri, visto), e il modello CPB nei
  record del modello ISA. Il "file dell'adesione" (codice 1, nome
  `..._CPB_adesione.txt`) contiene esclusivamente il quadro P (lo richiede
  il controllo del software dell'Agenzia): campi chiave, requisiti, redditi
  rilevanti e proposti e accettazione, con il calcolo aggiornato; gli altri
  quadri e le note non si inviano. Il "file della revoca"
  (codice 2, `..._CPB_revoca.txt`) contiene solo i campi chiave del quadro
  P: codice dell'ISA, codice attività e tipologia di reddito
  (`ConcordatoIsa::getChiavi`). L'invio autonomo non è una dichiarazione.

Le note aggiuntive per l'Agenzia (record R, fino a 1.768 caratteri) si
scrivono nella scheda del modello ISA (`annotazioni` della dichiarazione
del modello): entrano nel calcolo e cambiandole il calcolo va rifatto.

Si propongono solo i campi presenti nel modello dell'ISA. Personale,
unità locali ed elementi specifici dell'attività (quadri A, B, C, D, E), la
percentuale dell'apporto di lavoro e i campi F che la contabilità non
distingue (dettagli "di cui" dei righi, valore dei beni strumentali F21,
altre operazioni F24, IVA F26-F28; con la contabilità ordinaria le
rimanenze F06-F09) si compilano a mano: gli avvisi lo ricordano. La scheda del modello ISA (`ControlliIsa`) mostra l'ISA e la
dichiarazione Redditi a cui è allegato; frontespizio, moduli, versamenti
e file telematico propri non sono previsti.

"Calcola" genera i record d'ingresso (`Services\Telematico\GeneratoreIsa`:
record P con i dati del contribuente, record Q con le coppie codice e
valore in ordine di codice, record R con le annotazioni; nella testa il
modello di dichiarazione 1, 2 o 3 per i quadri RE, RF o RG) e li fa
calcolare al software ufficiale (`Services\Isa\CalcoloIsa`, opzione
"esito" di `MotoreIsa`): nella dichiarazione restano i record restituiti
(`calcolo_isa`, con i risultati nei campi "I"), l'esito in XML
(`esito_isa`: punteggio, indicatori elementari di affidabilità e di
anomalia, probabilità dei modelli di business, mostrati nella scheda), i
messaggi del software (`report_isa`: i bloccanti "***" e "***C" tra gli
errori, le segnalazioni "*" tra le avvertenze) e l'impronta dei record
d'ingresso (`impronta_isa`): se i quadri cambiano il calcolo va rifatto.
Il modello compilato e l'esito si stampano con le stampe del software
(PDF). Il campo IFU00101 (tipologia di precalcolo) è obbligatorio per il
software: senza variabili precalcolate la proposta lo imposta a 3 ("non
disponibile") e una segnalazione da confermare ricorda che le precalcolate
sono obbligatorie; "Importa" (`Services\Isa\PrecalcolateIsa`) carica il
file XML dell'Agenzia (Cassetto fiscale o richiesta degli intermediari:
schema IsaPrecompilato e fornituraPIS dell'allegato 2.1 al provvedimento
del 13 aprile 2026), sceglie l'ISA del contribuente (codice fiscale,
codice dell'ISA, tipologia di reddito) e ne sostituisce le variabili
(campi IDF e IFU; IFU00101 = 1 se il file non la indica).

Nel file Redditi PF (`GeneratoreRedditi`) i record P, Q ed R calcolati
seguono i record C, con la casella ISA del record B (campo 15) e i
conteggi dei record P, Q ed R nel record Z; il file non si genera se un
modello allegato non è calcolato, è da ricalcolare o ha errori del
software (`ControlliRedditi`), o se nel frontespizio è scelta l'omessa
presentazione del modello ISA. Le segnalazioni confermabili del modello
(precalcolate non importate, errori "***C" del software dopo un calcolo
riuscito) sono segnalazioni della dichiarazione Redditi, da confermare nel
frontespizio: il controllo telematico le tratta come errori confermabili
della dichiarazione, che va trasmessa con il flag di conferma.

Il catalogo dei campi è in `campo_modello` come quello degli altri
modelli, ma anche per codice dell'ISA (colonna `isa`), perché i quadri
degli elementi specifici cambiano da un ISA all'altro. I codici sono
strutturati in modo diverso: quadro di tre caratteri, rigo di tre cifre,
colonna di due (F0102001 è il rigo F20, colonna 1); il quadro del catalogo
è la lettera iniziale (Y frontespizio, A personale, B unità locali, C, D
ed E elementi specifici, F e H dati contabili d'impresa e di lavoro
autonomo, P concordato preventivo biennale, I variabili precalcolate).
`sisma specifiche-dichiarativi --modello=ISA` scarica l'archivio delle
specifiche tecniche (allegato 1 al provvedimento del 27 febbraio 2026: un
file Excel per ISA, letto con `xls2csv` del pacchetto catdoc) e le
istruzioni "Parte generale" e riscrive `campi-ISA-2026.csv` (38.539 campi
di 173 ISA: quelli da compilare e le variabili precalcolate, non i
risultati del calcolo) e `isa-2026.csv` (ISA con le attività ATECO 2025
della tabella 1, nella tabella `indice_isa`: `IndiceIsaModel::getPerAttivita`
trova l'ISA dal codice attività). I formati ISA sono in `FormatoCampo`
(VAL11, VALS11, NU11, PC3 per la percentuale intera "PC", PCD2, CAT, CA,
NUC18...): campi-valore di 18 caratteri (`formatta($valore,
FormatoCampo::LUNGHEZZA_ISA)`) con gli zeri iniziali fino alla lunghezza
prevista, come negli esempi del "Documento esplicativo dei controlli del
formato dei campi" delle specifiche.

Il calcolo degli indici sintetici di affidabilità fiscale lo fa il
software ufficiale dell'Agenzia delle Entrate, "Il tuo ISA 2026 CPB",
installato nell'immagine PHP (stage `iltuoisa` del `Dockerfile`, in
`/opt/iltuoisa/2026`): l'installer per Linux si scarica dal sito
dell'Agenzia e se ne verifica l'impronta SHA-256 pubblicata. Così il
punteggio, gli indicatori e le probabilità dei modelli di business sono
quelli del software ufficiale.

`Services\Isa\MotoreIsa` usa il software in modalità batch
(`it.mef.sogei.isa.a2026.invisibile.MainInvisibileIsa`, qualche secondo per
chiamata):

- `elabora`: dal file d'ingresso (record P, Q ed eventuale R di ogni
  posizione, come nelle specifiche tecniche ISA 2026 del provvedimento del
  27 febbraio 2026) al file con i risultati nei campi "I" del record Q
  (es. `IIISAAFF`, punteggio di affidabilità), da allegare a Redditi;
- `esito`: lo stesso calcolo con l'esito in XML (nomi, valori e punteggi
  degli indicatori);
- `stampaModello` e `stampaEsito`: i PDF del modello compilato e
  dell'esito.

I controlli del software (campi obbligatori, somme delle percentuali,
coerenze) finiscono nel report restituito, con il codice dell'errore e il
messaggio (es. "B04 deve essere compilato"): una posizione con errori
bloccanti non viene elaborata ("Isa non elaborato").

## Modello dei dati

| Tabella | Contenuto |
|---|---|
| `campo_modello` | Catalogo dei campi non posizionali per modello (`IVA`, `RPF`) e anno del modello: codice di otto caratteri (quadro, rigo, colonna), descrizione e formato |
| `quadro_modello` | Denominazioni dei quadri per modello e anno |
| `dichiarazione` | Una per contribuente, modello e anno d'imposta: tipo (ordinaria, correttiva, integrativa), stato, frontespizio, flag di conferma, presentazione, avvisi dell'ultima proposta |
| `valore_dichiarazione` | Valore di un campo per modulo e codice, in forma canonica, con il segno di valore manuale |
| `modulo_dichiarazione` | Moduli oltre al primo: tipo (attività separata, soggetto trasformato, prima frazione d'anno), soggetto da cui proporli, data dell'operazione straordinaria e attività separata della Contabilità |
| `attivita_estera` | Investimento o attività finanziaria all'estero del contribuente per anno (quadro RW) con proventi e imposte estere |
| `certificazione_autonomo` | Certificazione Unica del lavoro autonomo e dei redditi diversi (quadro RL) |
| `cessione_finanziaria` | Cessione di titoli, partecipazioni non qualificate o cripto-attività per anno (quadro RT) |
| `sottoscrizione_controllo` | Componenti dell'organo di controllo che sottoscrivono la dichiarazione (codici 1-4) |

La dichiarazione conserva anche chi appone il visto di conformità (il
professionista, o il CAF e il suo responsabile), l'esonero dal visto e la modalità del saldo (unica soluzione, rate con il
numero, differimento con la data e l'eventuale ulteriore maggiorazione).

### Valori per codice del campo

I dati dei quadri non sono colonne di tabelle per quadro, ma valori per
codice del campo del modello (es. `VE023001`, imponibile al 22%), come nel
record a struttura variabile delle forniture telematiche (record "D"
dell'IVA, "C" dei Redditi, 75 coppie campo-codice e campo-valore per
record). La scelta (decisa all'avvio del modulo) permette un solo motore
per i modelli (IVA, Redditi, poi IRAP e 770, che usano la stessa
struttura) e rende un nuovo anno un aggiornamento del catalogo, non dello
schema; calcoli e controlli restano in servizi PHP per quadro.

I valori sono in forma canonica (`FormatoCampo`): importi interi in unità
di euro (arrotondati per eccesso da 50 centesimi), decimali con il punto,
date `AAAA-MM-GG`, caselle `1`; la formattazione del campo-valore di 16
caratteri (allineamenti, zeri, segno, continuazione dei testi lunghi con
"+") segue il prospetto delle configurazioni delle specifiche. I campi
senza formato nelle specifiche (il quadro VP della dichiarazione IVA)
non si possono compilare.

### Enum o entità

`ModelloDichiarativo`, `FormatoCampo`, `TipologiaDichiarazione` e
`StatoDichiarazione` sono enum (vocabolari chiusi con comportamento); il
catalogo dei campi è un'entità perché è ampio, versionato per anno e
ricavato da una fonte esterna. I codici di carica e l'impegno alla
presentazione sono quelli di Contabilità (`CodiceCaricaIva`,
`ImpegnoPresentazione`), comuni ai modelli dell'Agenzia; la tabella della
natura giuridica è in `Frontespizio`, con il raccordo dalla natura
giuridica dell'Anagrafica (proposta modificabile dove la tabella distingue
casi che l'Anagrafica non distingue).

## Catalogo dei campi

Il catalogo si ricava dalle specifiche tecniche ufficiali, elencate in
`Database/sorgenti/specifiche.csv` con l'indirizzo del PDF e il
provvedimento. `sisma specifiche-dichiarativi` scarica i PDF, ne estrae
le parole con le coordinate (`pdftotext -tsv`, poppler-utils) e legge le
tabelle dei campi non posizionali (`LettoreSpecifiche`): le colonne si
ricavano dalle intestazioni "Descrizione", "Formato" e "Valori" di ogni
pagina, la descrizione su più righe è attribuita al codice più vicino in
verticale (nel PDF è centrata sul codice), i titoli "Quadro XX - ..." danno
le denominazioni dei quadri e le note a tutta pagina sono escluse. Il
comando riscrive `campi-<modello>-<anno>.csv` e
`quadri-<modello>-<anno>.csv`; `sisma tabelle-dichiarativi` li importa
(con `--sql` riscrive `dati-riferimento.sql`).

| Modello | Campi | Quadri | Fonte |
|---|---|---|---|
| IVA 2026 | 1.144 | 22 | Allegato A al provvedimento n. 50925 dell'11 febbraio 2026 |
| Redditi PF 2026 | 4.605 | 30 | Provvedimento n. 72078 del 27 febbraio 2026, specifiche aggiornate al 10 giugno 2026 |

Le descrizioni sono un ausilio per l'interfaccia; codici e formati sono
i dati vincolanti. Il PDF dell'IVA 2026 non indica il formato dei 14
campi del quadro VP e quello dei Redditi PF dei campi `FC000002` e
`FC000004`: il comando li segnala.

Le incoerenze di formato delle specifiche ufficiali sono corrette alla
lettura (`SpecificheDichiarativi::CORREZIONI_FORMATO`): il codice del rigo
CR31 del modello Redditi PF 2026 è indicato N1 ma ammette i valori da 12
a 21 (N2).

## Dichiarazione IVA

### Proposta dei quadri

`Services\Iva\PropostaIva` compila i quadri per modulo: il modulo 1 dalla
contabilità del contribuente, i moduli dei soggetti partecipanti a
operazioni straordinarie dalla loro contabilità, quelli delle attività
separate e della prima frazione d'anno dai valori inseriti a mano (con i
totali ricalcolati). Dalle righe IVA dei registri con data di competenza
nell'anno:

- **VA**: codice dell'attività dai dati fiscali vigenti a fine anno
  (codici ATECO 2025 dal 1° aprile 2025); VA1 con la partita IVA del
  soggetto trasformato, VA3 per la prima frazione d'anno;
- **VE**: imponibili per aliquota nella sezione 2 (VE20-VE23), con
  l'imposta calcolata sull'imponibile arrotondato e la differenza con
  l'imposta dei registri nel VE25; corrispettivi da ventilare ripartiti
  con la ventilazione annuale; operazioni non imponibili, esenti, non
  soggette e in inversione contabile per natura (VE30-VE35, con il VE30
  campo 1 come totale che concorre al plafond); scissione dei pagamenti nel
  VE38; esigibilità differita e IVA per cassa (Contabilità,
  `IvaSospesa`): nelle sezioni 1 e 2 la quota divenuta esigibile entro la
  fine dell'anno, il resto nel VE37 (campo 2 per l'IVA per cassa), e la
  quota divenuta esigibile nell'anno dei documenti degli anni precedenti
  nella sezione 2 e nel VE39;
  cessioni di beni ammortizzabili (qualifica della riga, o conto delle
  immobilizzazioni) nel VE40; volume d'affari VE50;
- **VF**: acquisti per aliquota (VF1-VF13) con la sola quota detraibile;
  per gli acquisti per cassa la quota divenuta detraibile entro la fine
  dell'anno, il resto nel VF23 (campi 1 e 2), e quella dei documenti
  degli anni precedenti divenuta detraibile nell'anno nei VF1-VF13 e nel
  VF24; opzione e revoca dell'IVA per cassa nel rigo VO15 (dai dati
  fiscali dell'anno e del precedente);
  per la detrazione parziale la quota di imponibile corrispondente
  all'imposta indetraibile va nel VF21, al netto dell'IVA (istruzioni del
  rigo VF21); acquisti senza imposta per natura (VF17 con dichiarazione
  d'intento, VF18, VF19 per i forfetari); acquisti intracomunitari e
  importazioni (VF28 campi 1-2 e 3-4, dalla casella "importazione" della
  registrazione di acquisto);
  ripartizione del VF29 con i beni ammortizzabili dalle righe contabili in
  dare sui conti delle immobilizzazioni (voci CEE B.I e B.II) e i beni per
  la rivendita dalle righe IVA;
- **pro-rata** (art. 19, c. 5, e 19-bis D.P.R. 633/1972), con operazioni
  esenti nel VE33: casella 3 del VF30, percentuale del VF34 campo 9 con la
  formula delle istruzioni (arrotondata sulle prime tre cifre decimali,
  tra 0 e 100), VF37 = [(VF27 + VF35 - VF36) x percentuale] - VF35 + VF36,
  VF71 = VF37 + VF70; i campi 1-4, 7 e 8 del VF34 dalla qualifica delle
  righe IVA delle vendite (oro da investimento, esenti occasionali nn. 1-9,
  n. 27-quinquies, beni ammortizzabili esenti, esenti equiparate, non
  soggette senza detrazione), i campi 5 e 6 (operazioni fuori dai registri)
  a mano; VF35 con l'IVA teorica degli acquisti con dichiarazione d'intento
  all'aliquota teorica della riga (22% se non indicata, con l'avviso); con
  sole operazioni esenti la casella del VF32 e nessuna detrazione;
- **VJ**: imposta delle integrazioni degli acquisti in inversione
  contabile: intracomunitari (codici `UE`) nel VJ9, da non residenti
  (`ES`) nel VJ3, interni (`RC`) nel rigo della tipologia N6 della riga IVA
  (N6.1 VJ6, N6.2 VJ7, N6.3 VJ12, N6.4 VJ13, N6.5 VJ14, N6.6 VJ15, N6.7
  VJ16, N6.8 VJ17); senza tipologia (o N6.9) nel VJ12 con l'avviso;
- **VH**: solo per i periodi la cui comunicazione delle liquidazioni
  periodiche non risulta inviata in Contabilità, con gli importi del rigo
  VP14 ricalcolati dalla liquidazione (e l'acconto nel VH17); il quarto
  trimestre dei trimestrali per opzione si liquida nella dichiarazione,
  quello dei trimestrali per natura dell'attività (art. 74, c. 4, D.P.R.
  633/1972) va nel VH16;
- **VL**: IVA dovuta o a credito; credito dell'anno precedente (VL8) e sua
  parte compensata in F24 (VL9) dall'archivio dei crediti di Deleghe
  (codice 6099 dell'anno precedente), VL25 = VL8 - VL9; interessi dei
  trimestrali (VL23), crediti d'imposta (VL27) e versamenti auto UE (VL29)
  dalle liquidazioni; IVA periodica dovuta (VL30 campo 2: importi del VP14
  versati e acconto dovuto) e versata (campo 3: importi a debito dei
  codici 6001-6012, 6031-6033, 6013 e 6035 dell'anno nelle deleghe
  trasmesse o quietanzate, anche se compensati); VL32 e VL33 con le
  formule del paragrafo 2.6 delle specifiche per gruppi di moduli: un solo
  gruppo per il modulo unico e le contabilità separate (somma dei VL3 e
  VL4, sezioni 2 e 3 nel modulo 1), un gruppo per soggetto nelle
  operazioni straordinarie (VA1), due gruppi con la prima frazione d'anno
  (VA3), con il risultato nel primo modulo del gruppo; interessi annuali
  dell'1% dei trimestrali per opzione (VL36; non per i trimestrali per
  natura, che versano il quarto trimestre entro il 16 febbraio e lo
  comprendono nel VL30); VL38, VL39 e VL41;
- **VT** (modulo 1): operazioni imponibili di tutti i moduli (VE24 e VE26)
  ripartite tra consumatori finali (corrispettivi e fatture a clienti senza
  partita IVA) e soggetti IVA in proporzione alle righe dei registri, e
  quelle verso consumatori finali nella regione dell'unità locale
  collegata al registro o sezionale IVA in Contabilità, per gli altri
  registri nel luogo di esercizio dell'attività (sede operativa non
  collegata a un registro, sede legale, domicilio fiscale o residenza
  dell'Anagrafica; raccordo provincia-regione in `RegioniVt`);
- **VC** (modulo 1, esportatori abituali con acquisti nel VF17): plafond
  utilizzato per mese dalla data dei documenti di acquisto con
  dichiarazione d'intento (momento di effettuazione, non registrazione),
  volume d'affari (senza le operazioni dell'art. 21, c. 6-bis) ed
  esportazioni e operazioni assimilate per mese dell'anno e del
  precedente, totali, importazioni con dichiarazione d'intento in colonna
  2; metodo solare (casella 2 del VC14) di default, con il plafond
  disponibile al 1° gennaio dalle operazioni dell'anno precedente; metodo
  mensile scelto sull'esercizio contabile (proposta la casella 3 del VC14)
  o barrando la casella e riproponendo: colonne 5 e 6
  dell'anno precedente e plafond di gennaio dai dodici mesi precedenti al
  netto degli acquisti con plafond; in entrambi i casi la verifica mese per
  mese avvisa del primo superamento del plafond disponibile e dello status
  di esportatore abituale (operazioni dell'anno precedente oltre il 10% del
  volume d'affari);
- **VX** (modulo 1): IVA da versare (VX1) o a credito (VX2) con la somma
  dei VL38, VL39 e VL40 dei moduli (paragrafo 2.9; nelle procedure
  concorsuali senza il VL38 del primo modulo); credito interamente da
  riportare (VX5), salvo la richiesta di rimborso inserita a mano nel VX4;
- **visto**: per il credito da compensare oltre 5.000 euro senza
  sottoscrizione dell'organo di controllo, visto né esonero, proposto il
  visto del professionista dell'intermediario se persona fisica.

### Attività con contabilità separata

Con le attività separate della Contabilità (paragrafo 3.2 delle
istruzioni) ogni modulo riepiloga una attività (`ModuliAttivita`,
`PropostaIva`): VA2 con il codice ATECO dell'attività, VE, VF, VJ e la
sezione 1 del VL dalle righe dei suoi registri e dalle quote degli
acquisti promiscui, pro-rata dell'attività (registrato come provvisorio
dell'anno successivo per attività); VH, sezioni 2 e 3 del VL, VT, VC e VX
nel solo modulo 1, sul complesso delle attività. Con attività trimestrali
liquidate nel mese di fine trimestre il VH ha la casella "Liquidazione
anticipata" del trimestre, il VL23 gli interessi dei trimestri anticipati
e il VL36 l'1% sull'IVA del quarto trimestre delle attività trimestrali.

### IVA di gruppo

Per le società che partecipano alla liquidazione IVA di gruppo della
Contabilità (`PropostaGruppoIva`, paragrafi 3.4, 4.2.9, 4.2.14, 4.2.16 e
4.3 delle istruzioni):

- **VL21 e VL31**: crediti e debiti trasferiti nelle liquidazioni
  periodiche (senza il quarto trimestre dei trimestrali); il VL30 campo 2
  solo per i periodi dopo l'uscita dal gruppo;
- **VX7 e VX8**: conguaglio annuale trasferito al gruppo, con IMPOSTA e
  IMPOSTA GRUPPO del paragrafo 2.9.1 delle specifiche (restano della
  società i crediti non trasferibili VL10, VL11 e VL12 campo 2, VL40 e i
  moduli dei soggetti esterni al gruppo); con la cessazione del controllo
  in corso d'anno VX1 e VX2;
- **VK** (modulo 1): controllante, ultimo mese di controllo, crediti e
  debiti trasferiti (più VX8 e VX7 con il controllo per tutto l'anno),
  eccedenza di credito o di debito, eccedenza compensata con i debiti
  delle altre società (ripartita in proporzione tra le società a credito,
  da confrontare con l'attestazione della controllante), crediti
  d'imposta, interessi trasferiti, acconto, sezione 3 con la cessazione;
- **VG** (controllante): nella dichiarazione dell'anno precedente il
  primo dell'opzione (società partecipanti e della sola catena di
  controllo, possesso e detentore), degli ingressi e delle uscite dal 1°
  gennaio successivo (caselle 3 e 4) o della revoca (VG8);
- **prospetto IVA 26 PR** (controllante): VS con le società, l'ultimo mese,
  le eccedenze trasferite e compensate; VV per i periodi senza
  comunicazione del gruppo inviata; VW dalle dichiarazioni delle società
  partecipanti presenti nella suite (VL1, VL2, VL11, VL27, VL29, VL36 o i
  righi della sezione 3 del VK), dagli interessi e dai versamenti del
  gruppo (VW30 campo 3 con i versamenti di riferimento `iva-gruppo`) e
  dal credito di gruppo dell'anno precedente (VY5 della dichiarazione
  precedente), con le formule delle istruzioni; VY da versare o a credito.
  I crediti trimestrali vengono dai
  modelli IVA TR presentati (VS campo 5, VW20) e dalle deleghe (VW22); la
  quota di rimborso per società (VS campo 10) si indica a mano, causale,
  erogazione prioritaria ed esonero (campi 8, 9, 11, 12), VS20, VS22, VY4 e il
  VK25 delle controllate sono proposti, con VW24 da Deleghe, VS30 dalle
  eccedenze di debito delle società (VK22) e il quadro VZ dai prospetti dei
  due anni precedenti se il VY4 supera le quote; le
  dichiarazioni delle controllate vanno predisposte prima di quella della
  controllante.

Il saldo e il credito registrati in Deleghe dalla controllante comprendono
quelli del gruppo (VY1, VY5); le controllate non versano il conguaglio
trasferito. Nel file telematico i quadri del prospetto sono nel modulo 1
con il campo V1000002 dei quadri compilati.

### Controlli

`Services\Iva\ControlliIva` distingue gli errori (partita IVA, dati di
nascita delle persone fisiche, natura giuridica e firmatario dei soggetti
diversi, impegno dell'intermediario, professionista del visto o CAF con
il codice fiscale numerico e il responsabile persona fisica, non entrambi,
codice
attività di ogni modulo, causale del rimborso nel VX4, quadri vuoti) dalle
segnalazioni dei controlli di rispondenza, per modulo (imposte per
aliquota, totali dei quadri VE, VF e VJ, VF29, pro-rata e VF37, VF71, righi
del VL), per gruppo (VL32, VL33, VL38, VL39) e nel modulo 1 (VX, anche
VX7 e VX8 con il quadro VK, VK22-VK24, VW, VG8, VT con la ripartizione
regionale, totali del VC), con la tolleranza di 1 euro.
Avverte del visto di conformità o dell'organo di controllo per il credito
da compensare oltre 5.000 euro e per il rimborso oltre 30.000 euro senza
garanzia.

### File telematico

`Services\Telematico\GeneratoreIva` scrive la fornitura "IVA26": record
A (fornitore: l'intermediario, altrimenti il contribuente o il
sottoscrittore), B (frontespizio: dati del contribuente, natura
giuridica, numero dei moduli, firma, esonero dal visto, sottoscrizione
dell'organo di controllo fino a cinque componenti, sottoscrittore con
codice di carica e dati di nascita, incaricato con impegno e data, visto
di conformità del professionista o del CAF con il codice fiscale del
responsabile), D (un record o più per modulo, con il campo `V1000001` dei
quadri compilati nell'ordine delle specifiche) e Z. I record a struttura
variabile sono in `RecordQuadri`, comune ai modelli.

### Versamenti e crediti

`Services\Iva\VersamentiIva`:

- **saldo** (VX1) con il codice 6099, non dovuto fino a 10,33 euro,
  registrato con `ArchivioVersamenti` (origine `Dichiarativi`, riferimento
  `iva-<anno>`) nella modalità scelta: entro il 16 marzo (art. 6, c. 1,
  D.P.R. 542/1999); a rate mensili dal 16 marzo con il piano di
  rateazione di Deleghe (art. 20 D.Lgs. 241/1997, interessi 1668); differito
  al termine del saldo delle imposte sui redditi (di default il 30 giugno,
  o la data indicata, ad esempio con una proroga) con la maggiorazione
  dello 0,40% per mese o frazione dal 16 marzo, non oltre il 30 giugno, e
  nei 30 giorni successivi un ulteriore 0,40% sull'importo maggiorato (art.
  17, c. 1 e 2, D.P.R. 435/2001), anche a rate. Per i trimestrali comprende
  l'IVA del quarto trimestre: il versamento 6099 registrato dalla
  liquidazione del quarto trimestre in Contabilità è sostituito o, se già
  in una delega confermata, scalato dal saldo. Un piano di rateazione
  precedente si ricalcola finché nessuna rata è in una delega confermata;
- **credito** (VX5) nell'archivio dei crediti di Deleghe con il codice
  6099 e l'anno d'imposta, compensabile dal 1° gennaio fino a 5.000 euro,
  oltre dal decimo giorno successivo alla presentazione (art. 17, c. 1,
  D.Lgs. 241/1997): fino a 5.000 euro si registra subito, oltre alla
  presentazione. Un credito 6099 dell'anno inserito a mano in Deleghe è
  adottato invece di essere duplicato; il credito già utilizzato non si
  modifica né si elimina;
- **pro-rata**: la percentuale di detrazione dell'anno diventa quella
  provvisoria dell'anno successivo in Contabilità (`ProrataIva`, origine
  `Dichiarativi`), senza sostituire quella inserita a mano.

### Rimborso annuale

`Services\Iva\RimborsoIva` lavora quando nel rigo VX4 è indicato l'importo
da chiedere (la scelta tra rimborso e riporto resta del contribuente;
senza importo un avviso segnala che il credito sarebbe rimborsabile):

- **causale** (campo 3) calcolata dalle righe IVA dell'intero anno con le
  stesse regole dei presupposti del modello IVA TR, oltre 2.582,28 euro di
  credito: 2 aliquota media, 4 beni ammortizzabili nei limiti della relativa
  imposta, 3 operazioni non imponibili oltre il 25% (VE30 e VE31 sulla somma
  in valore assoluto dei righi VE40 e VE50), 5 operazioni non soggette
  prevalenti (VE34 più VE30 e VE31, come dicono le istruzioni), 6 non residenti
  dai dati fiscali, 7 produttori agricoli entro l'IVA teorica (VF54), che
  prevale sulla 3. Senza soglia: 1 cessazione nell'anno, 11 persona fisica
  che passa al regime forfetario dall'anno successivo, 13 ingresso in un Gruppo
  IVA dall'anno successivo (il resto del credito nel VX2 campo 2, da trasferire
  al gruppo), 8 minore eccedenza del triennio dalle dichiarazioni dei due anni
  precedenti, 10 se è il credito non trasferibile di chi partecipa all'IVA di
  gruppo (per l'ex controllante dal VY5 del prospetto), 9 se ricorrono la 8 e
  la 4;
- **erogazione prioritaria** (campi 4 e 5): 6 per le operazioni in
  scissione dei pagamenti con la relativa imposta, 1 e 8 per il reverse
  charge del subappalto e dei servizi agli edifici, 2, 3, 4, 5 e 7 dal codice
  ATECO con il raccordo ufficiale ISTAT tra ATECOFIN 2004 e ATECO 2007 (dove il
  raccordo è parziale, come per le demolizioni 38.31.10, solo un avviso);
- oltre 30.000 euro **esonero dalle garanzie** (campo 7, codici 1 e 4) e
  **attestazione patrimoniale** (campo 10) dai flag del frontespizio:
  attestazione patrimoniale, adempimento collaborativo, concordato
  biennale. Nel quadro VS il campo 8 ha codici propri (1 visto e
  attestazione, 2 adempimento collaborativo, 3 ISA, 4 concordato). Il visto
  non esonera nelle **situazioni di rischio** dell'art. 38-bis, c. 4:
  impresa attiva da meno di due anni alla richiesta (dalla data di inizio
  attività dei dati fiscali, salvo le start-up innovative), cessazione e
  atti dell'**archivio degli accertamenti** della scheda del contribuente
  notificati nei due anni precedenti con la differenza oltre il 10%, il 5% o
  l'1% del dichiarato (`AttoAccertamento`). La casella del frontespizio
  attesta la verifica degli atti: con l'archivio vuoto e senza la casella resta
  un avviso, perché un archivio vuoto può essere solo non aggiornato;
- le **garanzie** prestate si registrano nella scheda del contribuente (tipo,
  garante, importo, rilascio, esecuzione del rimborso e svincolo): con la data
  del rimborso la scadenza è proposta in tre anni o, se inferiore, nel periodo
  mancante alla decadenza dell'accertamento, e compare nello scadenzario dello
  studio finché la garanzia non è svincolata. Per le eccedenze compensate nella
  liquidazione di gruppo (art. 6, c. 3, D.M. 13 dicembre 1979) la garanzia si presta
  entro la presentazione della dichiarazione (risposta 330/2022) per tre anni: con la
  spunta dedicata la durata decorre da quella data, che la norma non indica in
  modo espresso. Con la notifica della richiesta di documenti e la consegna oltre i
  quindici giorni la decadenza si sposta dal sedicesimo giorno alla consegna (art. 57,
  c. 3; dal 2027 art. 293, c. 5, D.Lgs. 141/2026; circolare 32/E/2014, par. 4.1): conta
  solo se la decadenza è più vicina dei tre anni. Una scadenza già salvata si
  ricalcola svuotandola;
- **procedura semplificata** (campo 2, a scelta del contribuente):
  un'avvertenza se con le compensazioni dell'anno in Deleghe supera i
  2.000.000 di euro.

I controlli bloccano una causale dell'art. 30, c. 2 con il credito sotto
soglia, un rimborso oltre il credito, il campo 5 senza il codice 6, un VY4
diverso dal VS20 senza il quadro VZ e un VK25 oltre l'eccedenza non
compensata.

### Regimi speciali agricoli

Il regime è nei dati fiscali o sull'attività separata (`RegimeDetrazioneIva`):
ogni regime ha il suo modulo, con la casella del rigo VF30, perché le istruzioni
non ammettono più di una casella per modulo.

- **Art. 34** (casella 8): sezione 3-B del quadro VF dalle righe IVA.
  Cessioni con la percentuale di compensazione scelta sulla riga nei righi
  VF39-VF49; conferimenti a cooperative e consorzi (qualifica dedicata, codici
  IVA `C2`-`C12.3`) anche nella sezione 1 del VE; senza percentuale sono
  operazioni diverse delle imprese miste (VF38), con la detrazione degli
  acquisti segnati come destinati (VF53, vedi sotto); non imponibili con la percentuale
  nell'IVA teorica (VF54); connesse occasionali nel VF62, con il 50% nel VF71.
- **Art. 34-bis, agriturismo, enoturismo, oleoturismo** (caselle 7, 4, 9, 10):
  VF71 pari al 50% del VE26; **associazioni** in agricoltura (casella 5): un
  terzo.
- **Esonerati** (art. 34, c. 6): niente liquidazioni né modello TR; la
  dichiarazione è dovuta solo se dalle righe IVA le operazioni diverse superano
  un terzo o il volume dell'anno precedente supera 7.000 euro: agricole nella
  sezione 1 del VE, diverse nella sezione 2, sezione 3-B, senza il quadro VH.

La **detrazione delle imprese miste** (art. 34, c. 5) è analitica: spetta per i
beni non ammortizzabili e i servizi "esattamente individuati ed utilizzati in via
esclusiva" per le operazioni diverse, e non per i "costi indivisibili (ad esempio
spese generali)" che non siano specificamente imputabili (circolare 328/E/1997,
par. 6.4). Non c'è quindi una ripartizione automatica degli acquisti promiscui,
né in proporzione al volume d'affari: di una fattura si segna, su una riga IVA a
parte, la sola quota specificamente imputabile, e il resto non si detrae. La
circolare 44/E/2002, par. 3.1, ha superato il par. 6.4 solo per i prodotti
acquistati da terzi e trasformati nel rispetto della prevalenza: quelle cessioni
stanno interamente nel regime speciale e si registrano con la percentuale di
compensazione. La semplice rivendita di prodotti altrui resta operazione diversa
(par. 3.2).

Gli **acquisti per le connesse occasionali** vanno nel rigo VF18, campo 1, dalla
destinazione indicata in prima nota. Gli acquisti destinati alle operazioni
diverse entrano nel VF53 solo se non sono beni ammortizzabili (art. 34, c. 5).
Chi applica l'IVA nei modi ordinari per opzione ha un solo modulo: le connesse
occasionali vanno nel rigo VF62, gli acquisti nel VF18 e il 50% si aggiunge al
VF71. Il rigo è indicato in alternativa al pro-rata: con la casella 3 del VF30 c'è
un avviso.

Il **prospetto D** (pulsante nella dichiarazione, `Services\Iva\ProspettoRettifiche`)
raccoglie per modulo i cinque righi delle rettifiche: il totale va nel VF70. Il
passaggio tra il regime ordinario e un regime speciale comporta la rettifica
dell'art. 19-bis2, c. 3, abrogato dal 1° gennaio 2027 (D.Lgs. 186/2025, art. 9, e
art. 4, c. 12-octies, D.L. 200/2025, convertito dalla L. 26/2026, salve le
rettifiche in corso e i comportamenti precedenti al 1° marzo 2026). Nel 2025 e nel
2026 si propongono nel rigo 3 i beni ammortizzabili dei registri, per i quinti
mancanti (decimi per terreni e fabbricati), in più se si recupera la detrazione e
in meno se si restituisce. Sono esclusi i beni di costo unitario fino a 516,46 euro
(c. 5); quelli con coefficiente di ammortamento oltre il 25%, che la suite non
conosce, si segnano sulla proposta: restano in elenco fuori dal totale e il rigo 3
si aggiorna se è uguale alla proposta.

Nel rigo 3 si propongono anche le **rimanenze**, cioè i beni non ancora ceduti o
utilizzati al cambio di regime. Il valore è il saldo dei conti delle rimanenze
(voci C.I.1-4 dell'attivo) a fine anno precedente, senza la scrittura di chiusura.
L'imposta è una stima: la contabilità non lega le rimanenze alle fatture d'acquisto,
quindi si usa l'aliquota media degli acquisti di beni (voce B.6 del conto economico)
dello stesso anno, cioè l'imposta detratta (o detraibile, se l'anno era in regime
speciale) sull'imponibile. Valore e aliquota si correggono nel prospetto e restano
salvati sul rigo 3 (`valore_rimanenze`, `aliquota_rimanenze`); vuoti, torna la
proposta. Senza acquisti di beni l'aliquota va indicata a mano. Con le attività
separate contano solo le righe dell'attività del modulo. I servizi non utilizzati
si aggiungono a mano. Il rigo 3 è quello delle istruzioni fino al modello 2025, che vi indicano
l'adozione o l'abbandono di un regime speciale in agricoltura: il modello 2026 lo
riserva al forfetario perché è precedente alla proroga.

Il **quadro VO** è proposto dal confronto dei dati fiscali con quelli dell'anno
precedente (`Services\Iva\OpzioniAgricole`): rinuncia all'esonero nei limiti di
volume (VO3, casella 1), opzioni per i modi ordinari e revoche per art. 34 e
34-bis (VO3, caselle 3-6), associazioni (VO31), agriturismo (VO32), enoturismo
(VO35) e oleoturismo (VO36). Una revoca entro il triennio minimo è segnalata. La
rinuncia all'esonero indicata nei dati fiscali dà le caselle 1 e, alla sua fine,
2 del VO3. Le attività separate hanno la propria opzione con il primo e l'ultimo
anno: l'anno dell'inizio dà la casella dell'opzione, quello dopo la fine la revoca.
Gli altri righi del quadro si compilano a mano.

Il modello IVA TR riporta l'IVA teorica nel TC5.

## Modello IVA TR

Modello trimestrale per chiedere a rimborso o usare in compensazione il
credito dei primi tre trimestri (art. 38-bis, c. 2; specifiche IVT25, una
riga per trimestre nella scheda del contribuente). Il catalogo dei campi
usa i formati VP e VN: importi in unità e centesimi separati dalla virgola.

- `Services\Iva\PropostaTr` propone i quadri TA, TB, TC e TD dalle righe IVA
  del trimestre: presupposti TD1 (aliquota media), TD2 (non imponibili oltre
  il 25%, percentuale arrotondata all'unità superiore), TD3 (beni
  ammortizzabili oltre i 2/3) e TD5 (prestazioni dell'art. 30, c. 2, lett.
  d) verso soggetti non stabiliti oltre il 50%, dalla qualifica delle righe
  IVA) e TD4 (non residenti, dai dati fiscali). Il rigo TA30 esclude le altre
  non imponibili (N3.6), che vanno nel TA31. In mancanza di indicazioni il credito è
  proposto in compensazione (TD7);
- per la controllante del gruppo IVA il modello ha il prospetto TE con il
  saldo trasferito da ogni società e un modulo per ogni società con i
  requisiti (TD9); le controllate non presentano il modello;
- `Services\Iva\ControlliTr`: trimestre, credito oltre 2.582,28 euro,
  presupposto, importi entro il credito (con il solo TD3 entro l'imposta del
  TB33), visto o organo di controllo oltre 5.000 euro annui di compensazioni;
- `Services\Telematico\GeneratoreTr`: file `IVT25_<cf>_<anno>_T<n>.txt`,
  record A, B, C, Z;
- `Services\Iva\VersamentiTr`: alla presentazione la compensazione entra
  nell'archivio dei crediti di Deleghe con il codice 6036, 6037 o 6038,
  usabile da quel giorno o, oltre 5.000 euro, dal decimo giorno successivo;
  tutto il credito chiesto **non si riporta** al periodo successivo (LIPE,
  rigo VP8): Contabilità lo registra e rielabora le liquidazioni successive
  (`Services\CreditoTrimestrale`).

Nella dichiarazione annuale `Services\Iva\CreditiTrimestrali` propone VL20
dai modelli presentati e VL22 dagli utilizzi dei crediti 6036-6038 nelle
deleghe trasmesse o quietanzate fino alla presentazione della dichiarazione
(alla sua scadenza finché non è presentata), con un avviso per quelli esclusi;
per il gruppo VW20, VW22 e VS campo 5. Con lo stesso criterio si propongono
VL9 e VW24.

## Modello Redditi PF

La dichiarazione si crea dalla scheda del contribuente persona fisica e si
propone (e ripropone) con i dati della suite; i valori corretti a mano
restano tali alle riproposte, come per l'IVA. I quadri non proposti si
compilano a mano dal catalogo (ad esempio i crediti d'imposta), e la
proposta ne usa i valori nei calcoli. Le spese del quadro RP vengono
dall'archivio del modulo `Oneri` (vedi "Archivi"); i righi si possono
comunque correggere o completare a mano.
Nel frontespizio si indicano anche le scelte dell'otto per mille
(istituzione e, per lo Stato, la finalità), del cinque per mille (finalità
e codice fiscale del beneficiario) e del due per mille (partito della
tabella del modello, `Services\Redditi\PartitiDuePerMille`).

### Archivi

- **Perdite pregresse** (scheda del contribuente, sezione delle
  dichiarazioni): perdite non compensate residue alla fine di un anno, in
  misura limitata (art. 84, c. 1) e piena (c. 2), d'impresa o del
  consolidato nazionale per la consolidante. Servono solo il primo anno,
  quando la dichiarazione dell'anno prima non è nella suite: poi
  `RiportoPerdite` prende i residui dalla dichiarazione dell'anno prima
  (Redditi PF righi RS12 e RS13, Redditi SC righi RS44 e RS45 col. 6,
  CNM rigo CS1 col. 2 e 4). Valgono anche per Redditi SC e CNM;
- **Contratti di locazione** (Anagrafica, scheda dell'immobile): tipo
  (canone libero, equo canone, concordato, Abruzzo, locazione breve,
  affitto di terreni), date, canone annuo e variazioni (ISTAT,
  rinegoziazione), cedolare secca con revoca, pertinenze locate insieme,
  estremi di registrazione o codice identificativo e CIN;
- **Spese del contribuente** (modulo `Oneri`): spese detraibili e
  deducibili per tipo e familiare, documento per documento o con un
  totale riepilogativo; `PropostaOneri` porta nei righi delle sezioni I e
  II del quadro RP (nel 730 negli stessi righi del quadro E) i totali
  già ricondotti ai limiti per familiare e senza le spese pagate in
  contanti dei tipi con obbligo di tracciabilità, con gli avvisi
  ("Oneri: ..."); i righi con codice (RP7, RP8-RP13, RP26) occupano il
  primo rigo libero dei moduli, aggiungendo quelli necessari; i
  contributi alla previdenza complementare versati direttamente al fondo
  si sommano nella colonna 2 dei righi da RP27 a RP30 ai contributi non
  dedotti dal sostituto delle Certificazioni Uniche
  (`CertificazioniLavoro::aggiungiPrevidenzaDiretta`). La classe
  `DichiarazionePrecedente` fornisce a `Oneri` reddito complessivo e rigo
  differenza della dichiarazione dell'anno precedente (730, altrimenti
  Redditi PF) per la richiesta delle precompilate;
- **Interventi edilizi** (Anagrafica, scheda del fabbricato): dati del
  rigo del quadro RP nell'anno della spesa, spesa del contribuente,
  percentuale e numero delle rate (dalle tabelle delle specifiche);
- **Certificazioni Uniche** (scheda del contribuente): sostituto
  d'imposta e punti della certificazione usati dal quadro RC (redditi,
  giorni, ritenute, addizionali, trattamento integrativo, somma esente e
  ulteriore detrazione); le CU comprese nel conguaglio di un altro
  sostituto si segnano e non si dichiarano. Le date di inizio e di
  cessazione del rapporto (punti 8 e 9; senza cessazione il lavoratore è
  in forza al 31 dicembre) servono per il rigo RC6: con più CU i giorni
  dei periodi contemporanei si contano una volta sola, togliendo dalla
  somma dei punti 6 i giorni comuni (`PuntiCertificazioneUnica::
  getGiorniSovrapposti`); il codice del punto 11 (giorni diversi dalla
  durata del rapporto) e le CU senza date sono segnalati per la verifica.
  Gli altri punti usati dal modello Redditi PF sono raggruppati per
  sezione (aperte nel form solo se compilate): assistenza fiscale 730
  dell'anno precedente (crediti non rimborsati e acconti trattenuti, punti
  64, 74, 84, 94, 121, 122, 124, 126 e 127), addizionale comunale sospesa
  (33 e 34), comparto sicurezza (384, 385 e 516), detrazioni rimborsate
  agli incapienti (370), previdenza complementare (da 411 a 423),
  frontalieri, orfani, somme escluse di docenti e impatriati, compensi
  ippici, lavori socialmente utili, attività intramuraria (455-457,
  462-463, 480, 496-499, 751-755), erogazioni in natura e canoni dei
  neoassunti (474-476), premi di risultato (571-579 e 591-599), mance
  (651-655), redditi prodotti a Campione d'Italia (761-775) e lavoro
  sportivo (781-787);
- **Certificazioni Uniche del lavoro autonomo** (scheda del contribuente):
  sostituto, causale (punto 1), ammontare lordo, somme non soggette,
  ritenute d'acconto, d'imposta e sospese, addizionali trattenute e spese
  inerenti indicate dal contribuente;
- **Attività estere** (scheda del contribuente, per anno): conti correnti,
  titoli, partecipazioni, polizze, immobili, beni e cripto-attività
  detenuti all'estero con codice del bene, Stato (codici della tabella 10
  delle istruzioni, non i codici catastali: sorgente
  `stati-esteri-redditi.csv` con i Paesi a fiscalità privilegiata delle
  specifiche), possesso, quota, valori, date di detenzione, imposta
  patrimoniale estera, titolare effettivo e cointestatari; proventi lordi
  (interessi, dividendi, altri) e imposte pagate all'estero per i redditi
  di fonte estera. Copia nell'anno successivo con il valore finale come
  iniziale;
- **Cessioni** (scheda del contribuente, per anno): cessioni di titoli,
  partecipazioni non qualificate e cripto-attività in regime dichiarativo
  con corrispettivo, costo (anche rideterminato), Paese a regime
  privilegiato e, per le cripto-attività, detenzione dal 2024 o prima;
- **addizionali all'IRPEF**: tabelle per anno d'imposta delle aliquote
  regionali (scaglioni, esenzioni e detrazioni strutturate; le
  agevolazioni per figli e disabilità restano avvisi) e comunali (7.896
  comuni: aliquota unica o scaglioni, soglia di esenzione, casi
  particolari come avvisi). La tabella dell'anno vale per il saldo e per
  l'acconto dell'anno successivo.

### Proposta dei quadri

- **prospetto dei familiari a carico** dai legami familiari
  dell'Anagrafica (`PropostaFamiliari`): un rigo per ogni legame vigente
  nell'anno con i mesi dal mese di inizio a quello di fine (art. 12,
  comma 3, Tuir); a carico se il reddito del familiare (rigo RN1 della sua
  dichiarazione nella suite o, senza, le sue Certificazioni Uniche) non
  supera 2.840,51 euro, o 4.000 per i figli che nell'anno compiono al
  massimo 24 anni (circolare 14/E del 2023), altrimenti il rigo del
  coniuge resta con il solo codice fiscale e gli altri non si riportano;
  coniuge nel rigo 1 (anche dal legame registrato dall'altro coniuge),
  figli dal più anziano con la casella D per la disabilità, la percentuale
  del legame o, senza, 100 se il coniuge è a carico e 50 altrimenti, la
  colonna 8 per l'affidamento e la colonna 10 con i mesi da 21 a 29 anni;
  ascendenti (G) e altri familiari (P) solo se conviventi; i righi oltre
  il quinto nei moduli successivi;
- **RA e RB**: un rigo per ogni situazione dell'anno (possesso, quota,
  rendita, contratto, cedolare, esenzione IMU), con i calcoli dei
  paragrafi 6.2-6.3 e 7.2 delle specifiche: rivalutazioni dei terreni e
  regime dei coltivatori diretti e IAP (casella nei dati fiscali),
  utilizzo dal possesso e dal contratto (abitazione principale anche
  parzialmente locata, a disposizione, comodato a un familiare),
  casi particolari IMU (abitazioni di lusso, esenti, stesso comune
  dell'abitazione principale), canone per i giorni e ripartito tra le
  pertinenze per rendita, cedolare al 21, 10 o 26 per cento, sezioni II
  (Abruzzo) e III (CIN); moduli aggiuntivi oltre i righi del quadro;
- **LC**: imposta della cedolare secca, acconti (100 per cento, in due rate
  oltre 103 euro alla prima);
- **RC**: righi dalle Certificazioni Uniche (`CertificazioniLavoro`) per
  tempo indeterminato, determinato e pensione, frontalieri e orfani al
  lordo della quota esente (il resto dei punti 1, 2 e 3 nei righi
  ordinari), lavori socialmente utili (codice 3), redditi di Campione
  d'Italia (punti da 761 a 775 al posto dei punti da 1 a 5, codice 5) e
  lavoro sportivo (punti da 781 a 786 al posto dei punti 1 e 2, codici 8
  e 9); assimilati e assegni del coniuge con i compensi ippici (codice 3)
  e l'attività intramuraria (codice 1); un modulo per premio di risultato
  (RC4), per certificazione con mance (RC16) e con erogazioni in natura
  (RC17), con le caselle delle opzioni come applicate dal sostituto;
  giorni (RC6, senza i giorni del lavoro sportivo entro 15.000 euro),
  ritenute e addizionali (RC10 con l'eccedenza delle imposte sostitutive,
  RC11 e RC12 dei lavori socialmente utili), righi RC14 (con le somme
  escluse di docenti e impatriati), RC15 e RC18. Le colonne calcolate
  (`CalcoloQuadroRc`, anche sui righi inseriti a mano) seguono le
  specifiche: premi di risultato (par. 8.1) e mance (par. 8.2) con
  l'imposta sostitutiva del 5 per cento (righi RX5 e RX6, codici tributo
  1816 e 1838), erogazioni in natura (par. 8.3), quote esenti del rigo RC5
  (frontalieri 10.000 euro, orfani 1.000 euro come da istruzioni,
  lavoro sportivo con la franchigia di 15.000 euro ripartita con i quadri
  LM e RE, par. 34.3 e 34.4), RC9 (compensi ippici esenti fino a 15.000
  euro). Dalle stesse certificazioni: righi da RP27 a RP30 (codice del
  punto 411; con più righi la colonna 2 riporta i contributi non esclusi),
  RN17 (comparto sicurezza fino a 459 euro), RN36 col. 2, RN38 col. 6,
  RV4, RV11 (col. 2 e 5), RV12, LC1 (col. 6 e 8) dal 730 dell'anno
  precedente e RN41 (somma esente non spettante, detrazioni rimborsate).
  Campione d'Italia (`CalcoloCampione`, specifiche par. 16.1): abbattimento
  del 30 per cento, almeno 26.000 euro ripartiti, dei righi con il codice
  5, dei righi RL21 e RL con il codice 5 o 7 e del rigo RP90 (a mano), nel
  rigo RC5 o nel reddito complessivo, e riduzione della metà dell'imposta
  netta in proporzione (rigo RN26, con il rigo RP91); gli abbattimenti
  dei quadri RF, RG, RD e del rigo RL22 sono segnalati da applicare a
  mano. Lavori socialmente utili esenti con il reddito complessivo fino a
  9.296 euro (e senza detrazione per lavoro, come i soli frontalieri o
  sportivi entro la quota esente);
- **RE, RG, RF e LM** secondo il regime dei dati fiscali: arti e
  professioni (RE) e impresa in contabilità semplificata (RG) **per cassa**
  dalle registrazioni della Contabilità (fatture incassate o pagate
  nell'anno, con gli incassi della controparte assegnati alle fatture dalla
  più vecchia), rappresentanza fino all'1 per cento dei compensi e alberghi
  al 75 per cento fino al 2 per cento, solo la parte deducibile dei costi
  dei conti con la percentuale deducibile; contabilità ordinaria (RF) con
  l'utile del conto economico, la parte indeducibile di quei costi nei
  righi RF16, RF18 o RF31 (codice 99) e il totale RF32, la parte non
  imponibile dei ricavi dei conti con la percentuale nel rigo RF55 (codice
  99) e il totale RF56 dai righi da RF34 a RF55 anche inseriti a mano, le
  altre variazioni a mano; perdite pregresse di lavoro autonomo del 2006 e
  2007 (rigo RS10 dell'anno prima) nel rigo RE24, reddito complessivo non
  negativo con le perdite di lavoro autonomo; regime
  forfetario (LM) con i ricavi incassati, il coefficiente di redditività
  del codice ATECO 2007, i contributi della sezione INPS dei versamenti
  F24 dell'anno, le perdite d'impresa dei periodi prima del regime (righi
  RS12 e RS13 dell'anno prima) nel rigo LM37, entro l'80 per cento del
  reddito quelle in misura limitata, e l'imposta sostitutiva del 15 o del
  5 per cento;
- **impresa familiare**: prospetto di imputazione dei righi RS6 e RS7 dai
  legami "Collaboratore familiare" con la quota, quote del solo reddito
  positivo nei righi RG33 o RF98 (avviso oltre il 49 per cento); nel
  regime forfetario le quote del reddito del rigo LM36 (netto dei
  contributi, prima delle perdite), che non riducono l'imposta
  sostitutiva dovuta dal titolare sull'intero reddito (comma 64,
  circolare 10/E del 2016);
- **perdite d'impresa** (righi RG35 e RF100, prospetto RS12-RS13): dai
  residui della dichiarazione dell'anno prima nella suite, prima quelle in
  misura limitata fino all'80 per cento del reddito e poi quelle in misura
  piena; la perdita dell'anno va nel rigo RS13 nei primi tre periodi
  d'imposta dall'inizio dell'attività, altrimenti nel rigo RS12;
- **RP** (`CalcoloOneri`): totali del rigo RP15 dai righi da RP1 a RP14 di
  tutti i moduli (franchigia di 129 euro sulle spese sanitarie, anche
  rateizzate, e veterinarie; codici 11, 47, 56, 15, 24, 27 e 28 commisurati
  al reddito o ai redditi dei terreni), rigo RN23 per le patologie esenti
  dei familiari non a carico, deducibili dei righi RP32, RP33, RP34 e RP36,
  totale RP39 (codici 7, 8 e 12 del rigo RP26 entro il 2, 10 e 20 per
  cento del reddito); gli importi oltre i limiti delle specifiche sono
  segnalati, non corretti;
- **bonus edilizi** (`PropostaBonusEdilizi`): dagli interventi del
  contribuente con una rata nell'anno i righi da RP41 a RP47 (numero
  della rata, importo e numero d'ordine dell'immobile), RP51 e RP52 con i
  dati catastali o la casella "Condominio", RP53 con gli estremi del
  contratto se il contribuente è il conduttore, RP56, RP57 e da RP61 a
  RP64, nei righi non compilati a mano e nei moduli successivi; totali dei
  righi RP48, RP49, RP60, RP65 e RP66 per percentuale dai righi di tutti i
  moduli (anche inseriti a mano, con la percentuale dalle tabelle) e righi
  RN14, RN15 e RN16;
- **RN**: reddito complessivo, deduzione dell'abitazione principale, oneri
  deducibili (RP39), imposta lorda con le esenzioni per redditi fondiari
  e pensioni minime, detrazioni per familiari (con il primo figlio senza
  l'altro genitore, percentuale C), per lavoro, pensione e altri redditi,
  ulteriore detrazione, oneri detraibili del rigo RN13 (oltre 75.000 euro
  il riordino delle detrazioni: limite di 14.000 o 8.000 euro per il
  coefficiente dei figli del prospetto, imputato nell'ordine della tabella
  di supporto delle specifiche dalle rate al 110 per cento dei bonus
  edilizi delle spese dell'anno fino agli oneri al 19, salvo la casella
  "riordino non automatizzato", e oltre 120.000 euro il coefficiente degli
  oneri commisurati al reddito; i righi RN14, RN15 e RN16 con le rate delle
  spese dell'anno ricondotte nel limite; le spese dei righi RP73 e RP83
  codice 2 consumano il limite, i righi RN12 e RN17 restano a mano),
  ritenute, trattamento
  integrativo e somma esente, acconti versati da Deleghe, saldo e acconti
  (40 e 60 per cento, 50 e 50 per i soggetti ISA);
- **RV**: addizionale regionale e comunale dal domicilio fiscale (o dalla
  residenza) al 1° gennaio, acconto comunale dal domicilio al 1° gennaio
  dell'anno dopo;
- **RW** dalle attività estere (`CalcoloQuadroRw`, `PropostaEsteri`):
  righi da RW1 a RW5 nei moduli necessari con giorni (IVAFE e
  cripto-attività) e mesi di almeno 15 giorni (IVIE); IVAFE dello 0,20
  per cento (0,40 nei Paesi a fiscalità privilegiata, colonna 21) e dei
  conti correnti di 34,20 euro se la giacenza media complessiva presso lo
  stesso intermediario supera 5.000 euro (valore complessivo in colonna
  8, come nell'esempio delle istruzioni); conti esclusi se il valore
  massimo complessivo non supera 15.000 euro e l'IVAFE non è dovuta; IVIE
  dell'1,06 per cento se supera 200 euro, abitazione principale di lusso
  (codice 19) allo 0,40 per cento con la detrazione di 200 euro, nessuna
  IVIE per il nudo proprietario; imposta sulle cripto-attività dello 0,20
  per cento; credito per l'imposta patrimoniale estera; solo monitoraggio
  per i beni da 16 a 18; codice dei quadri reddituali proposto (2 con i
  proventi, 5 per i prodotti finanziari infruttiferi). Righi RW6, RW7 e
  RW8 con il totale, l'eccedenza della colonna 5 del rigo RX dell'anno
  prima e gli acconti versati in Deleghe;
- **RH** dalle partecipazioni in società di persone dell'Anagrafica
  (legami di socio con la quota) che tengono la contabilità nella suite
  (`PropostaPartecipazioni`): reddito della società dalla Contabilità
  secondo il regime (ordinaria: utile con le variazioni proposte dai
  conti; semplificata e professionisti: ricavi meno costi per cassa) e
  ritenute subite dagli abbinamenti delle partite, imputati per la quota;
  tipo 2 per gli studi associati, 3 o 4 per le società semplici, 1 per le
  altre. Totali da RH7 a RH22 anche con i righi a mano e con il concordato
  preventivo biennale (quota di reddito, di perdita e soglia minima delle
  colonne del concordato, righi RH9, RH14, RH15 e RH18 non sotto la
  soglia) e redditi e ritenute nel quadro RN. Le
  partecipazioni in società fuori dalla suite si inseriscono a mano con
  il prospetto della società;
- **RM**, rigo RM31, dai proventi delle attività estere incassati senza
  intermediari residenti: tipo di reddito dell'appendice (G interessi dei
  conti, A interessi dei titoli, B OICR, H dividendi, I altri), Stato,
  reddito al lordo delle imposte estere e imposta sostitutiva del 26 per
  cento (art. 18 Tuir), un modulo per attività; totale nel rigo RX7 e
  versamento 1242. Sugli altri righi inseriti a mano
  (`CalcoloQuadroRm`) la proposta calcola le imposte: tassazione
  separata (RM21: aliquota media del biennio, reddito ridotto al 75 o 85
  per cento per i codici 8 e 9 del rigo RM5, imposta di successione;
  acconto del 20 per cento nel rigo RX12, versamento 4200) o ordinaria
  (RM22, nel quadro RN), imposte sostitutive dei righi RM32-RM36, RM38,
  RM39, RM61, RM62 e RM82, lezioni private (RM37, 15 per cento con
  saldo e acconti, versamenti 1854 e 1855) e righi da RX7 a RX19 con i
  versamenti dei codici tributo noti (avviso per gli altri). Righi RM51-
  RM54 e RM91 a mano;
- **CE**, sezione I (`CalcoloCreditoEstero`), sui righi da CE1 a CE3
  proposti dalle attività estere con l'opzione per la tassazione
  ordinaria dei proventi (rigo RM31, col. 7: i proventi entrano nel rigo
  RN1) o inseriti a mano: reddito complessivo, imposta lorda e netta
  dell'anno, quota di imposta lorda, credito entro l'imposta estera,
  righi CE4 e CE5 per anno con la capienza nell'imposta netta, righi
  CE23 e CE26 e credito del rigo RN29 (art. 165 Tuir; avviso per
  l'imposta estera oltre il 43 per cento del reddito estero); sezione II
  (imprese) sui righi CE9-CE11, CE16 e CE17 inseriti a mano, con le
  eccedenze dei righi CE14 e CE15 dell'anno prima riportate nei righi
  CE12 e CE13 e consumate dalla più vecchia, righi CE24 e CE25;
- **CR** (`PropostaCrediti`): residui della dichiarazione dell'anno prima
  dalle colonne del rigo RN47 nei righi CR7, CR9, CR10, CR12, CR13, CR14,
  CR15, CR17 e CR31 (un modulo per codice), come indicato dalle
  istruzioni; credito del rigo CR8 per i canoni non percepiti dei
  contratti con la convalida di sfratto nell'anno (cedolare secca
  sull'aliquota del contratto, altrimenti riliquidazione dell'IRPEF lorda
  della dichiarazione di quell'anno nella suite con gli scaglioni
  dell'anno e il reddito non inferiore alla rendita catastale
  rivalutata, entro l'imposta netta; avviso di verifica); righi RN24,
  RN25 e residui del rigo RN47 (colonne 11, 44, 12, 13, 14 e 15)
  nell'ordine di utilizzo del paragrafo 31 delle specifiche. Imposta
  netta RN26 = RN5 - RN22 - RN25. Crediti dell'anno inseriti a mano,
  utilizzati nell'ordine delle specifiche entro l'imposta che resta:
  rate del sisma Abruzzo (CR10 abitazione principale in venti rate, RN28;
  CR11 altri immobili, RN27), contributo unificato (CR31, RN24),
  cultura (CR14: 65 per cento entro il 15 per cento del reddito, in tre
  quote), scuola e videosorveglianza (RN30), altri crediti del rigo CR31
  (RN32), con i residui nelle colonne del rigo RN47. Rigo CR16 (zone
  montane) a mano, con un avviso;
- **RL** dalle Certificazioni Uniche del lavoro autonomo
  (`CalcoloQuadroRl`, `PropostaAltriRedditi`) secondo la tabella di
  raccordo delle istruzioni: righi RL14 (V1), RL15 (M, M2, O) e RL16 (M1,
  O1) con le spese non oltre i compensi, RL21-RL24 per i dilettanti (N:
  esenti fino a 10.000 euro, a titolo d'imposta fino a 30.658,28, ritenute
  d'acconto al netto del 23 per cento), RL25 (B), RL26 (E, F) e RL27 (C,
  D) con le deduzioni forfetarie del rigo RL31 (25 o, per i nati dopo il
  1990, 40 per cento; 15 per cento della levata dei protesti); totali
  RL3, RL18, RL19 e RL30-RL32 anche con i righi a mano, totali delle
  colonne 7 e 8 del rigo RL10 (cedolare del 21 e 26 per cento sui
  redditi dei contratti di locazione breve, nel rigo LC1); redditi nel rigo RN1,
  ritenute nel rigo RN33 e detrazione per gli altri redditi. Causali L e
  L1, Campione d'Italia e addizionali dovute dei dilettanti a mano;
- **RT**, sezioni II e V, dalle cessioni (`CalcoloQuadroRt`,
  `PropostaPlusvalenze`): totali dei righi RT11 e RT41, un rigo RT12 o
  RT42 per ogni cessione con il costo rideterminato (che conta solo in
  plusvalenza), franchigia di 2.000 euro sulle cripto-attività detenute
  prima del 2025 (paragrafo 37 delle specifiche), minusvalenze residue
  degli anni precedenti dai righi RT102 e RT105 della dichiarazione
  dell'anno prima (scalate di un anno, dalla più vecchia), eccedenze
  d'imposta dalla colonna 5 dei righi RX20 e RX21, imposta del 26 per
  cento, residui della sezione VII e righi RX20 e RX21. Sezioni I, III e
  IV e minusvalenze certificate dagli intermediari inserite a mano, con
  i totali proposti: righi RT51-RT57, RT61-RT64 e RT71-RT74, quote
  imponibili dei righi RT81 e RT82 (40, 49,72 o 58,14 per cento secondo
  la data, nel rigo RN1), righi RT86-RT90, RT101-RT105 e RT113;
- **RX**: debiti e crediti di IRPEF, addizionali, cedolare, IVIE, IVAFE,
  imposte sulle cripto-attività e sostitutive delle plusvalenze, crediti
  proposti in compensazione.

### Controlli, versamenti e file

I controlli delle specifiche (par. 6.1 e 7.1) segnalano gli errori dei
quadri RA e RB. "Registra versamenti" scrive in Deleghe saldi e acconti
(4001, 4033, 4034, 3801, 3844, 3843, 1840-1842, 1790-1792, IVIE 4041 e
acconti 4044-4045, IVAFE 4043 e acconti 4047-4048, cripto-attività 1727 e
acconti 1728-1729, con gli acconti calcolati come per l'IRPEF;
plusvalenze 1100 e cripto-attività 1715; redditi di capitale esteri del
rigo RM31 1242; quadro RM: 4200, 1245, 1863, 1684, 4040, 1856, 1854,
1855, 1899, con un avviso per i righi senza codice tributo) alle
scadenze del 30 giugno e del 30 novembre, senza gli importi fino a 12
euro; saldo e primo acconto si possono differire al 30 luglio
con la maggiorazione dello 0,40 per cento e versare a rate mensili fino a
dicembre (piano di rateazione di Deleghe con gli interessi), e i crediti da compensare (oltre 5.000 euro alla
presentazione). Il file "RPF26" ha il record B con i dati anagrafici, la
residenza se variata nell'anno, il domicilio fiscale, le caselle dei
quadri, le scelte dell'otto, cinque e due per mille, l'impegno e il
visto, e i record C dei quadri. I campi numerici non compilati dei
record A, B e Z valgono zero e i codici attività ATECO sono scritti senza
i punti. La suite non compila il modello ISA: per i soggetti ISA senza
causa di esclusione la proposta lo segnala e la spunta "Modello ISA non
presentato con la dichiarazione" del frontespizio barra nel file la
casella di omessa presentazione (campi 179 e 180 del record B), che va
usata solo nei casi ammessi dalle specifiche. I file delle tre
dichiarazioni demo di Rossi, Ferri e Gallo superano la procedura di
controllo dell'Agenzia (versione 1.7.0 del 22 ottobre 2026); quello di
Lucia Ferri con la sola segnalazione, non bloccante, del modello ISA non
allegato.

## Modelli Redditi SP e SC

Redditi SP per le società di persone e le associazioni professionali,
Redditi SC per le società di capitali (tipo del soggetto
nell'Anagrafica). Il catalogo dei campi viene dalle specifiche tecniche
(SP aggiornate al 13 maggio 2026, SC al 15 settembre 2026): le specifiche
SP hanno in sovrimpressione su ogni pagina il titolo del quadro AC, che la
lettura toglie (`LettoreSpecifiche::togliIntestazioniCorrenti`), e non
hanno i titoli dei quadri, che vengono dall'indice delle istruzioni.

### Frontespizio e file

Il frontespizio (`TracciatoRedditiSocieta`, record B diverso tra SP e SC,
ricavato dalle specifiche) ha denominazione, partita IVA e recapiti,
periodo d'imposta dall'esercizio contabile (altrimenti l'anno solare),
stato 1 e situazione 6 (tabelle A e C delle istruzioni generali), natura
giuridica (tabella B), rappresentante firmatario con il codice di carica,
impegno alla trasmissione, visto, organo di controllo (solo SC), caselle
dei quadri compilati, del modello ISA, del consolidato e della
trasparenza, comunicazione del concordato (codici 1-3), casella "Canone
RAI" (campo 69, obbligatoria: 1 apparecchi radio, 2 radiotelevisivi, 3
nessun apparecchio; si sceglie nel frontespizio, senza valore proposto).
Record A, C e Z come Redditi PF; i modelli ISA allegati hanno nella testa
il modello di dichiarazione 4-6 (SP, quadro RE, RF, RG) o 7 (SC).

Quadro RS proposto dalla contabilità:

- **Società di comodo** (`OperativitaSocieta`, art. 30 L. 724/1994; righi
  RS11-RS20 di SP, RS116-RS125 di SC), se non c'è a mano una causa di
  esclusione o di disapplicazione: valori dei beni dal registro dei
  cespiti (costo, ragguagliato ai giorni di possesso; fabbricati per
  categoria catastale dell'immobile collegato: A/10 tra gli uffici,
  abitazioni acquisite nel triennio tra gli abitativi, gli altri tra gli
  immobili; gli altri beni tra le altre immobilizzazioni, escluse quelle
  in corso e gli acconti) e dai contratti di leasing (costo della
  concedente per il periodo del contratto) con la media del triennio e, se la società non
  è operativa, il valore dell'esercizio; titoli e crediti non commerciali dai saldi delle voci
  B.III e C.III; ricavi effettivi come media delle voci A1, A2, A3 e A5
  degli esercizi in contabilità; ricavi e reddito presunti con le
  percentuali delle specifiche. "Casi particolari" 1 senza beni nel
  triennio, 2 senza beni nell'ultimo esercizio. Se la società non è
  operativa: reddito minimo, con le agevolazioni inserite a mano. Restano
  a mano gli immobili nei comuni sotto i 1.000 abitanti (la popolazione
  dei comuni non è in Anagrafica), gli impianti fotovoltaici e il
  confronto del reddito minimo con quello dichiarato.
- **Crediti d'imposta, quadro RU sezione I** (`CreditiImpostaRu`, anche
  per Redditi PF): un modulo per credito, con il codice della tabella
  ufficiale e i codici tributo F24 delle istruzioni
  (`Database/sorgenti/crediti-RU-2026.csv`, ricavata dalla tabella dei
  crediti del software di controllo e dalle istruzioni SC, SP e PF;
  da rifare con i modelli di ogni anno). Credito spettante (RU5) dai
  crediti in archivio in `Deleghe` dell'anno, utilizzi in compensazione
  (RU6) dalle righe a credito delle deleghe dell'anno, residuo
  precedente (RU2) dal rigo RU12 dell'anno prima o, il primo anno,
  dall'archivio al netto delle compensazioni, residuo (RU12) con la
  formula delle specifiche. A mano RU7, cessioni, sezioni II e III.
- **Ricavi** (RS107 di SC, art. 85, c. 1, lett. a e b): voce A1 del
  conto economico, o la casella dell'assenza di ricavi.
- **Conservazione dei documenti rilevanti** (RS40 di SP, RS104 di SC):
  codice 1 proposto per i soggetti IVA, come in Redditi PF.

Nel quadro TN la sezione di imputazione (righi da TN30 a TN33) ha i soci
dei legami con la quota agli utili e alle perdite e il reddito o la
perdita imputati; l'arrotondamento va all'ultimo socio, perché il totale
coincida con il rigo TN4 (oltre quattro soci, moduli successivi a mano).

Controlli prima della trasmissione (`ControlliRedditi`): casella "Canone
RAI" scelta, con il prospetto del canone del quadro RS per i codici 1 e 2
(rigo RS47 di SP, RS111 di SC); modello ISA allegato, o omessa
presentazione, se l'attività del quadro RE, RF o RG ha un ISA e non c'è
causa di esclusione o è la 7 o la 14 (che richiedono comunque il modello).

### Proposta dalla contabilità (`PropostaRedditiSocieta`)

- **Perdite pregresse** (`RiportoPerdite`): residui della dichiarazione
  Redditi SC dell'anno prima o dell'archivio delle perdite pregresse,
  usati come in Redditi PF (prima quelli in misura limitata fino all'80%
  del reddito, poi quelli in misura piena) nel rigo RN4, o GN4 e TN3 per le
  perdite anteriori al consolidato o alla trasparenza; prospetto RS44-RS45
  con la perdita dell'anno (col. 2, in misura piena nei primi tre periodi
  d'imposta; per consolidate e trasparenti va alla consolidante o ai soci)
  e i residui per l'anno dopo (col. 6). Nel modello CNM: rigo CN3 dai
  residui del rigo CS1 del CNM dell'anno prima o dell'archivio (tipo
  consolidato) e rigo CS1 con la perdita del gruppo dell'anno (in misura
  limitata, con un avviso) e i residui.

- **Quadro RF** (contabilità ordinaria, per competenza): utile o perdita,
  imposte sul reddito dell'esercizio (voce E.20) e costi deducibili in
  parte tra le variazioni in aumento (RF16, RF18, RF31 codice 99), parte
  non imponibile dei ricavi in diminuzione (RF55 codice 99), totali RF32 e
  RF56 con le formule dei controlli di ciascun modello (le specifiche SP
  citano il campo RF048002, che non è nel modello: si somma RF048001),
  RF57, RF60 e RF63; per SP anche RF64-RF66.
- **Quadro RG di Redditi SP** (contabilità semplificata, per cassa come
  Redditi PF): ricavi nella colonna 5 del rigo RG2 (in SP le colonne 1-4
  sono "di cui"), totali RG12 e RG24 con le formule delle specifiche,
  reddito RG31 e RG34.
- **Quadro RN di Redditi SC** (IRES): reddito o perdita, perdite pregresse
  inserite a mano (RN4, colonna 1 limitata all'80 per cento del reddito),
  reddito imponibile, IRES al 24 per cento, ritenute dalle partite
  aperte, eccedenza della dichiarazione dell'anno prima, acconti versati
  (2001 e 2002), IRES a debito o a credito (RN23, RN24, RX1). Versamenti:
  saldo 2003, acconti 2001 e 2002 con il metodo storico (100 per cento,
  40/60 o 50/50 per i soggetti ISA, nessun acconto fino a 20,66 euro,
  rata unica se la prima non supera 103 euro).
- **Quadri RN e RO di Redditi SP**: redditi da imputare ai soci (RN1
  ordinaria, RN2 semplificata) con le ritenute; amministratori (sezione I)
  e soci con la quota e la qualifica (sezione II) dai legami
  dell'Anagrafica. Il quadro RH della dichiarazione Redditi PF del socio
  prende quota di reddito e ritenute dal quadro RN della società, se la
  sua dichiarazione è nella suite.

### Consolidato e trasparenza

Le opzioni della società sono nell'Anagrafica (`OpzioneTassazione`, nei
dati fiscali): consolidato nazionale con la consolidante, trasparenza
(art. 115) e trasparenza delle s.r.l. con soci persone fisiche (art.
116), per tre periodi d'imposta.

- **Consolidato**: la società compila il quadro GN al posto del quadro RN
  (reddito complessivo netto da trasferire, perdite anteriori al
  consolidato inserite a mano) e non liquida l'IRES; la consolidante
  presenta il **modello CNM** (`PropostaConsolidato`): quadro NF con il
  reddito o la perdita di ciascuna società dai quadri GN (righi NF1-NF7,
  più moduli se servono), reddito complessivo globale (NF12) con le
  rettifiche inserite a mano, quadro CN con l'IRES del gruppo, le
  ritenute delle società, l'eccedenza del CNM dell'anno prima e gli
  acconti; versamenti 2003, 2001 e 2002 della consolidante. Il frontespizio
  del CNM ha posizioni proprie (`TracciatoRedditiSocieta::RECORD_B_CNM`);
  la situazione si indica solo per il consolidato mondiale.
- **Trasparenza**: la società compila il quadro TN (reddito imponibile del
  rigo TN4, colonna 6, o perdita da attribuire) e non liquida l'IRES; il reddito va ai soci per la
  quota del legame di socio: alle società socie (art. 115) nel rigo RF58
  o RF59, colonna 2, ai soci persone fisiche (art. 116) nei righi RH5 e
  RH6 di Redditi PF.

Restano a mano: quadri GC, NI, PN, le sezioni II-V del quadro NF e il
consolidato mondiale.

## Modello Redditi ENC

Modello Redditi Enti non commerciali ed equiparati 2026 (fornitura
"RNC26", catalogo `campi-ENC-2026.csv` dalle specifiche aggiornate al 25
giugno 2026) per i soggetti con la casella "ente non commerciale" nei dati
fiscali dell'Anagrafica. Il frontespizio è quello delle società
(`isRedditiSocieta`: natura giuridica, rappresentante, impegno, visto,
organo di controllo, casella "Canone RAI" con il prospetto del rigo RS81),
con i campi propri del record B di Redditi ENC in
`TracciatoRedditiSocieta::RECORD_B_ENC`, `CASELLE_QUADRI_ENC` e
`NUMERICI_B_ENC` (ente di tipo associativo, ONLUS, impresa sociale, trust,
IRES premiale; impegno nelle posizioni di Redditi SC). I modelli ISA
allegati hanno il codice modello 8, 9 o 10 (quadro RE, RF o RG, specifiche
ISA 2026).

L'attività commerciale si ricava dalla contabilità dell'ente con le
attività delle righe (`Contabilita`, `Attivita`: attività commerciale e
istituzionale): concorrono le righe commerciali e la parte commerciale
delle righe comuni, con le quote o con il rapporto tra i ricavi
commerciali e il totale dei ricavi e proventi (art. 144, c. 4, TUIR),
indicato tra gli avvisi della proposta. Per l'IVA degli acquisti comuni
contano le quote della riga IVA (art. 19-ter D.P.R. 633/1972): la parte
istituzionale è indetraibile nelle liquidazioni e nel modello IVA (rigo
VF21).

### Proposta (`Redditi\PropostaRedditiEnc`)

- **Quadri RA e RB**: terreni e fabbricati dai possessi, dai dati catastali
  e dai contratti di locazione dell'Anagrafica (`PropostaTerreni` e
  `PropostaFabbricati` in modalità ente), con i redditi calcolati secondo
  le istruzioni di Redditi ENC (`CalcoloTerreniEnc`, colonne 9 e 10 e rigo
  RA52; `CalcoloFabbricatiEnc`, colonna 10 e rigo RB35). A differenza del
  Redditi PF il reddito dominicale dei terreni non affittati concorre
  sempre (l'IMU sostituisce l'IRPEF, non l'IRES), non ci sono le colonne
  dei coltivatori diretti, l'abitazione principale, la cedolare secca e i
  casi IMU; il canone si indica per intero (65 per cento per gli immobili
  storici), ridotto delle spese di manutenzione ordinaria della colonna 7
  (indicate a mano, fino al 15 per cento del canone, non per gli immobili
  storici). I fabbricati strumentali (utilizzo "strumentale" del possesso)
  sono quelli dell'attività commerciale e non si dichiarano; quelli
  dell'attività istituzionale hanno l'utilizzo 9, con l'avviso delle
  esclusioni delle istruzioni (culto, musei aperti al pubblico, immobili
  delle organizzazioni di volontariato e delle associazioni di promozione
  sociale), da togliere a mano. Sezione II del quadro RB per i contratti
  con l'utilizzo 14.
- **Quadro RF** (contabilità ordinaria): come Redditi SC e SP
  (`PropostaRedditiSocieta::proponiRf` con i totali RF32 e RF56 delle
  specifiche ENC), perdite e reddito RF65 da riportare nel quadro RN (vuoto
  in caso di perdita, che va nel prospetto delle perdite).
- **Perdite d'impresa**: residui della dichiarazione Redditi ENC dell'anno
  prima (righi RS10 e RS11, colonna 2) o dell'archivio delle perdite
  pregresse (`RiportoPerdite`), utilizzati nel rigo RF64 o RG32 (colonne 1
  e 2: prima quelle in misura limitata fino all'80 per cento del reddito
  al netto delle perdite di periodo della colonna 1A, poi quelle in misura
  piena); prospetto delle perdite non compensate del quadro RS con il
  quadro di riferimento (RS1), la perdita dell'anno (colonna 1, nel rigo
  RS11 nei primi tre periodi d'imposta, art. 84, c. 2, TUIR) e i residui
  (colonna 2). Senza residui noti le perdite pregresse e i residui si
  indicano a mano.
- **Quadro RG** (contabilità semplificata, per cassa): ricavi nel rigo RG2
  colonna 7, componenti per rigo dei conti e totali con le formule dei
  controlli (RG12, RG24, RG25, RG28, RG31 con le erogazioni liberali e i
  proventi esenti, perdite del rigo RG32, RG33). Regimi forfetari: art. 145 TUIR
  (ricavi nel rigo RG4 con il codice 1 per le prestazioni di servizi o 2
  per le altre attività, proposto dalla divisione ATECO, e costi forfetari
  nel rigo RG21 colonna 2 per scaglioni: 85 e 75 per cento per i servizi,
  90 e 85 per le altre attività, con l'avviso oltre i limiti di 500.000 e
  800.000 euro) e legge 398/1991 (proventi nel rigo RG2 colonna 4, costi
  forfetari del 97 per cento nel rigo RG21 colonna 1).
- **Quadro RL**: righi dei redditi di capitale e diversi a mano; totali RL3
  (colonne 2 e 3), RL20 e reddito netto RL21 con le formule dei controlli
  delle specifiche.
- **Quadro RN** (istruzioni, par. 15.1): redditi dei quadri nei righi da RN1
  a RN11 (RH e RT compilati a mano), reddito complessivo RN13,
  oneri deducibili RN15 dal rigo RS31 (a mano) fino a concorrenza,
  imponibile RN16, IRES al 24 per cento RN17 (aliquote agevolate del rigo
  RN18 a mano), detrazioni RN20 a mano fino a concorrenza dell'imposta,
  imposta netta RN21, ritenute d'acconto subite dalle partite aperte e
  del quadro RL (RL3 colonna 3, RL4 colonna 5, RL22) nel rigo RN26,
  IRES dovuta RN28, eccedenza della dichiarazione dell'anno prima RN30,
  acconti versati in `Deleghe` (2001 e 2002) RN33, saldo RN34 o credito
  RN35 e RN38, rigo RX1. Versamenti come Redditi SC (saldo 2003, acconti
  sull'IRES dovuta del rigo RN28, credito IRES in compensazione).
- **Quadro RO**: amministratori e rappresentanti in carica alla fine
  dell'anno dai legami dell'Anagrafica con la qualifica B (amministratore
  non socio), sindaci e revisori con la qualifica C.
- Quadro RU dai crediti in `Deleghe`, come le società.

## Modello IRAP

Il modello IRAP 2026 (società di persone e di capitali; le persone fisiche
non sono soggetti passivi dal 2022, L. 234/2021) si trasmette in XML
("IRA26").

### Catalogo dei campi e schema

Le specifiche tecniche elencano, nella "rappresentazione tabellare", il
tag XML, il codice del campo del modello (es. `IC001001` per
RicaviVendite) e il tipo. `LettoreSpecificheIrap` allinea questo elenco
alle foglie dello schema XSD ufficiale sotto DatiContabili, nello stesso
ordine, e ricava il percorso XML di ogni codice (le righe con più
occorrenze hanno un codice per occorrenza; il nome del tag può andare a
capo sopra il codice o il codice sotto il tag). `sisma
specifiche-dichiarativi --modello=IRA` scarica le specifiche, le
istruzioni e l'archivio degli schemi (colonna `schema` di
`specifiche.csv`), estrae gli schemi in `Database/sorgenti/xsd-IRA-2026`
e riscrive `campi-`, `quadri-` e `xml-IRA-2026.csv` (codice e percorso).
Due campi delle specifiche (IS001001, IS220001) non sono nello schema
pubblicato: se compilati, il file non si genera.

### File XML

`GeneratoreIrap` scrive il messaggio (`tm:Messaggio` con l'intestazione
del fornitore e il contenuto "IRA26"), la fornitura e la dichiarazione con
`ScritturaXml`, che segue l'ordine e i namespace dello schema
(`SchemaXsd`): ogni elemento nel namespace dello schema in cui è
dichiarato. Il frontespizio ha regione del domicilio fiscale (sede legale),
partita IVA, denominazione, periodo, stato, natura giuridica e situazione,
modello Redditi (1 quadro IP, 2 IC, 3 IE, 4 IK), sottoscrittore, caselle
dei quadri, organo di controllo, impegno e visto; i dati contabili vengono
dai valori dei quadri con i percorsi del catalogo. Importi zero non si
scrivono (lo schema non li ammette). Il file è valido rispetto allo schema
XSD (verificato nei test).

### Proposta dalla contabilità (`PropostaIrap`)

- **Quadro IC** (società di capitali, art. 5 D.Lgs. 446/1997): componenti
  dal conto economico per competenza (voci A1-A5; B6, B7, B8, B10 a e b,
  B11, B14), variazioni dai conti con la variazione IRAP del piano dei
  conti (`Contabilita`, `RighiIrap`: righi IC43-IC49 e coppie dei righi
  IC51 e IC57) e quota interessi dei contratti di leasing nel rigo IC44
  (`Contabilita`, `Leasing`), le altre a mano, con i totali; valore della produzione
  lorda e netta.
- **Quadro IP** (società di persone, art. 5-bis): ricavi meno costi di
  materie e merci, servizi, ammortamenti e canoni, per cassa in
  contabilità semplificata.
- **Quadro IE** (enti non commerciali): sezione I, attività istituzionale
  con il metodo retributivo (art. 10, c. 1): retribuzioni della voce B9a e
  compensi di lavoro autonomo occasionale ai percipienti con la causale CU
  "M", delle righe dell'attività istituzionale e della parte non
  commerciale delle righe comuni (tutta la contabilità per gli enti senza
  partita IVA; redditi assimilati del rigo IE2 a mano); sezione II,
  attività commerciale (art. 5) dalle voci CEE delle righe commerciali e
  della parte commerciale delle comuni, con le variazioni dei conti del
  piano nei righi corrispondenti (IC43-IC48 nei righi IE20-IE25, altre
  variazioni nei righi IE26 e IE30); sezione III per i regimi forfetari
  (reddito forfetario dal rigo RG31 della dichiarazione Redditi ENC,
  retribuzioni e interessi passivi); sezione VI con la deduzione del
  personale a tempo indeterminato dell'attività commerciale (art. 11, c.
  4-octies) e l'ulteriore deduzione dell'art. 11, c. 4-bis.
- Deduzioni: costo del personale dipendente (voce B9) proposto con un
  avviso, perché spetta per il tempo indeterminato; ulteriore deduzione
  dell'art. 11, comma 4-bis (8.000 euro fino a 180.759,91 euro di base, a
  scalare; per le società di persone 13.000 euro).
- **Quadro IR**: regione del domicilio fiscale; valore della produzione,
  con quello negativo (IC64 meno IC65, o colonne 3 negative dei righi da
  IP60 a IP65) in un rigo a sé, come chiedono istruzioni e controlli;
  codice e aliquota dalla tabella delle aliquote regionali del
  Dipartimento delle Finanze (`AliquoteIrap`, sorgente
  `Database/sorgenti/aliquote-IRA-2026.csv`, la stessa con cui i controlli
  dell'Agenzia verificano codice e aliquota): proposto il codice 1,
  aliquota ordinaria della regione (art. 16 con le variazioni regionali);
  per le aliquote agevolate o maggiorate si indica a mano il codice nella
  colonna 6 e l'aliquota si ricalcola alla riproposta. Per banche, enti
  finanziari (ATECO 64.1, 64.3, 64.9, 66) e assicurazioni (65) il codice
  non è proposto: l'avviso elenca i codici della regione per la categoria
  (`AliquoteIrap::getCandidati`). La scheda della dichiarazione mostra
  l'elenco dei codici della regione. La tabella non si
  scarica con `sisma specifiche-dichiarativi` (il sito delle Finanze non ha
  un file stabile): si aggiorna a mano ogni anno con il nuovo modello.
  Poi imposta, eccedenza del modello dell'anno prima, acconti versati (3812 e 3813),
  IRAP a debito o a credito. Versamenti nella sezione Regioni: saldo 3800
  e acconti 3812 e 3813 (100 per cento, 40/60 o 50/50 per i soggetti ISA;
  nessun acconto fino a 20,66 euro, 51,65 per le società di persone).

## Modello 730

Il 730/2026 (redditi 2025) presentato al professionista abilitato che
presta l'assistenza fiscale e appone il visto di conformità. Si crea dalla
scheda del contribuente per le persone fisiche senza partita IVA (i
redditi d'impresa e di lavoro autonomo abituale vanno nel Redditi PF).

### Catalogo dei campi e schema (`TabelleRiferimento\LettoreSpecifiche730`)

Le specifiche tecniche del 730 (fornitura XML "73026", allegato A del
provvedimento del 27 febbraio 2026) non danno un codice ai campi né la
corrispondenza degli elementi con i righi del modello. Il catalogo si
ricava dallo schema XSD ufficiale (sorgente `xsd-730-2026`) con la
corrispondenza `Database/sorgenti/mappa-730-2026.csv`, costruita sul
modello in PDF: per ogni gruppo dello schema sotto `DatiContabili`
(`*` vale per `PrimoModulo` e per i moduli successivi) i righi del modello
(uno per occorrenza dei gruppi ripetuti; `E57+2` per la seconda occorrenza
sullo stesso rigo dalla colonna 3) e le colonne, in ordine o per nome
(`Reddito=3`); il gruppo più specifico vale per ogni dato.

I codici seguono il modello: `Q`, la lettera del quadro, il rigo e la
colonna (rigo C14 colonna 5 = `QC014005`; colonne con la lettera come
`08A`), `FA` per i familiari a carico come nel Redditi PF, `PL` e il numero
del rigo per il prospetto di liquidazione 730-3 (`PL060001` = rigo 60,
"Differenza"; la colonna 1 è sempre della persona della dichiarazione).
Le caselle senza rigo hanno il rigo 0 (`QC000001` casi particolari,
`QE000001` rateazione, `QE000002` riordino delle detrazioni).
`xml-730-2026.csv` ha per ogni codice il percorso XML nel primo modulo e
quello nei moduli successivi. `sisma specifiche-dichiarativi
--modello=730` scarica gli schemi e rigenera le sorgenti; il prospetto
rideterminato del 730 integrativo e le annotazioni non sono nel catalogo.

### Proposta con il motore del Redditi PF (`Modello730\Proposta730`)

Nei casi in cui si può usare il 730 i due modelli hanno le stesse regole e
righi quasi uguali (il quadro E ricalca il quadro RP, A e B i quadri RA e
RB, C il quadro RC). La proposta:

1. porta i valori inseriti a mano nel 730 in una dichiarazione Redditi PF
   dello stesso contribuente e anno, in memoria e mai salvata, come valori
   manuali (`Modello730\Corrispondenze730::versoRedditi`);
2. completa quella dichiarazione con la proposta del Redditi PF dagli
   archivi (immobili e contratti, Certificazioni Uniche, familiari,
   interventi edilizi...) e ne calcola imposte e risultato;
3. propone i campi del 730 da quelli del PF con la corrispondenza
   `Database/sorgenti/corrispondenze-730-2026.csv`: righi del 730, righi
   del PF e colonne (`#valore` per un valore fisso, come il tipo di reddito
   del rigo D4 che corrisponde al rigo RL5; `a+b` per una somma). I righi
   compilati del PF occupano in ordine quelli del 730 e passano ai moduli
   successivi (22 terreni per modulo nel PF, 6 nel 730). Più righe dello
   stesso rigo del 730 con colonne diverse lo compilano insieme (rigo F3
   dalle eccedenze di RN36, LC1, RV4 e RV12), con colonne in comune
   occupano righi nuovi (rigo D4 dai righi RL5, RL6...);
4. compila il rigo F1 con gli acconti per rata (deleghe con i codici
   tributo 4033, 4034, 3843, 1840, 1841 e acconti trattenuti con il 730
   dell'anno prima) e il prospetto di liquidazione.

Avvisa se il PF ha quadri che il 730 non accoglie (impresa, lavoro
autonomo abituale, partecipazioni).

### Prospetto di liquidazione 730-3 (`Modello730\Liquidazione730`)

Dai righi RN, RV, LC e RX del PF, con le regole della circolare per la
liquidazione e il controllo del mod. 730/2026 (allegato C, par. 19):

- righi da 1 a 83: redditi, imposta lorda, detrazioni e crediti (il rigo
  RN15 diviso tra arredo, giovani coppie, IVA e pace contributiva),
  imposta netta, rigo differenza, eccedenze e acconti, trattamento
  integrativo e somma che non concorre al reddito, addizionali, cedolare;
- righi da 91 a 101 (par. 19.26): per ogni imposta il saldo a debito o a
  credito; fino a 12 euro non si versa (colonna 6) e non si rimborsa
  (colonna 2); oltre si trattiene (colonna 7) o è a credito (colonna 3),
  in compensazione con l'F24 fino all'importo del quadro I (colonna 4,
  tutto con la casella del rigo I1) e il resto rimborsato (colonna 5);
  codice della regione e catastale del comune del domicilio fiscale;
  acconti IRPEF, di addizionale comunale e di cedolare 2026; imposta
  sostitutiva dei premi di risultato (rigo 98, trattenuta dal sostituto);
- righi da 301 a 323: imposte sostitutive da versare con l'F24 (mance,
  IVIE, IVAFE e cripto-attività con gli acconti 2026, redditi di capitale
  di fonte estera, plusvalenze e le altre dei quadri M e T) dai righi RW,
  RT, RM e RX del PF;
- righi da 501 a 545: crediti per l'F24;
- risultato (righi da 161 a 166, nella scheda): trattenuto in busta paga
  (saldo e primo acconto, secondo acconto a novembre) o rimborsato; senza
  sostituto, da versare con l'F24 o rimborsato dall'Agenzia; nella
  congiunta il credito dell'uno riduce il debito dell'altro.

Acconto IRPEF (par. 19.26.9) sul rigo differenza (rigo 60) se almeno 52
euro, ridotto o azzerato con il rigo F6; sotto 257,52 euro in un'unica
rata a novembre, altrimenti 40 e 60 per cento. Nella congiunta con i righi
differenza di segno opposto l'acconto si calcola sulla somma ed è a carico
del coniuge con il rigo positivo.

Saldo e primo acconto in rate (rigo F6, colonna 7, da 2 a 7): il numero
di rate va nel 730-4 per il sostituto e negli esiti contabili (o nei
versamenti con l'F24 senza sostituto); senza importi da trattenere o
versare non c'è rateazione.

Congiunta senza sostituto (par. 18.8.1-18.8.3): saldo contabile
complessivo dei due coniugi, il credito dell'uno riduce il debito
dell'altro, debito di ciascuno imputato alle sue imposte; righi dell'F24
sommati, salvo le addizionali del coniuge con il domicilio fiscale in
un'altra regione o un altro comune (righi da 241 a 243).

### Frontespizio, congiunta, controlli e file (`Telematico\Generatore730`)

Nel frontespizio: sostituto d'imposta che effettua il conguaglio
(dall'Anagrafica, con la sede) o casella dei dipendenti senza sostituto,
730 del coniuge nella dichiarazione congiunta (sulla dichiarazione del
dichiarante: ognuno ha i propri quadri e il proprio 730-3; con il
sostituto del dichiarante o senza sostituto), data di
consegna del 730, professionista del visto, scelte dell'otto, cinque e due
per mille. I controlli chiedono questi dati e le colonne obbligatorie dei
righi dei terreni e dei fabbricati.

Il file XML (`73026`, valido rispetto allo schema ufficiale) ha il
dichiarante e, nella congiunta, il coniuge (`DichiarazioneCon`), il
sostituto, il professionista come soggetto che presta l'assistenza (che è
anche il fornitore), il 730-4 per il sostituto con gli importi da
trattenere e da rimborsare dei righi da 91 a 101 (senza, con la casella
di assenza, se non ce ne sono o senza sostituto) e gli esiti contabili del
conguaglio. Il 730 del coniuge non si trasmette da solo.

Versamenti in `Deleghe` (`Redditi\VersamentiRedditi`, dal prospetto
730-3): senza sostituto saldo e acconti con l'F24 dai righi da 231 a 245
(codici 4001, 3801, 3844, 4033, 4200, 3843, 1816, 1842, 1840, 4034, 1841;
regione e comune dai righi 92, 93 e 97, del coniuge nei righi da 241 a
243), saldo e primo acconto a rate con il rigo F6; sempre le imposte
sostitutive a debito della colonna 6 dei righi da 507 a 529 (codici
stampati sul 730-3), ciascun coniuge dal proprio 730; crediti da
compensare della colonna 4 dei righi da 501 a 527, utilizzabili dalla
data di consegna del 730.

Valori inseriti a mano nel 730 che nel PF formano un totale
(`Proposta730::TOTALI_REDDITI`): acconti F1, altre ritenute F2, ritenute
D3-D5, rigo F11 e rigo F14 per codice; il totale del PF diventa manuale.
Previdenza complementare (E27-E30, RP27-RP30) entro i limiti della
circolare (`CalcoloOneri::previdenzaDeducibile`). Crediti delle imposte
sostitutive in compensazione fino ai loro debiti più il rigo I2, il resto
a rimborso oltre 12 euro (par. 19.50.1).

### Soggetto che presta l'assistenza fiscale (`Generatore730::getAssistenza`)

Il 730 si presenta al professionista del visto di conformità (tipologia 3),
al CAF (tipologia 2: il CAF e il responsabile dell'assistenza fiscale del
visto, con il numero di iscrizione all'albo e, se il 730 non è elaborato
presso la sede centrale, la società di servizi e il progressivo della sede
periferica) o a un'associazione professionale (tipologia 4: lo studio
associato dell'Anagrafica, con codice fiscale numerico, e il professionista
del visto che firma il 730-3) (circolare per la liquidazione, par.
19.1.2). Il suo codice fiscale è quello del fornitore; nel 730-4 ci sono i
suoi dati con il domicilio e l'email obbligatoria (recapiti
dell'Anagrafica o dell'intermediario); nella stampa del 730-3 il soggetto,
il numero di albo del CAF e il responsabile o il professionista che firma.

### 730 integrativo, rettificativo e comunicazione dei dati rettificati (`Modello730\Versioni730`)

Dalla scheda di un 730 presentato (del dichiarante, nella congiunta) si
crea una versione successiva: una copia del 730 con frontespizio, quadri e
moduli (nella congiunta anche del 730 del coniuge), collegata al 730
originario (`dichiarazione.dichiarazione_originale_id`), che resta com'è
per il confronto. I versamenti restano quelli del 730 originario (stesso
riferimento in `Deleghe`).

- **730 integrativo** (casella "730 integrativo", codice in
  `codice_integrativo`; istruzioni 730, parte II, cap. 5; circolare per la
  liquidazione, cap. 21): con il codice 1 (maggior credito, minor debito o
  imposta invariata) il 730-3 si ricalcola salvo gli acconti 2026 (righi
  94, 95, 97, 100 e 101 dal 730-3 originario); il rigo F9 è proposto dai
  crediti rimborsati con il 730 originario (colonna 5), il rigo F10
  (crediti già usati con l'F24) si inserisce a mano; il credito in
  compensazione segue il par. 19.26.19 e i crediti non pagano d'ufficio le
  imposte sostitutive. Invece dei righi da 161 a 164, il confronto per
  imposta con il 730-3 originario (tabella del par. 21.2.1:
  `Liquidazione730::getIntegrativo`) dà i rimborsi dei righi da 171 a 176,
  rimborsati dal sostituto (rigo 178, 730-4 integrativo) o, senza
  sostituto, dall'Agenzia (rigo 179; fino a 12 euro in compensazione nella
  colonna 5 dei righi da 501 a 506). Un minor credito o un maggior debito
  di un'imposta (anche sostitutiva, par. 21.2.2) è un errore: va
  presentato il Redditi PF. Con i codici 2 e 3 (dati del sostituto) la
  liquidazione è quella ordinaria e il 730-4 ha la casella "integrativo
  dati sostituto errati".
- **730 rettificativo** (casella "730 rettificativo", `codice_rettificativo`:
  1 errori senza visto infedele, 2 con visto infedele, 3 entrambi;
  circolare, par. 21.5): liquidazione ordinaria; con il sostituto il 730-4
  c'è sempre, anche senza importi; con un sostituto diverso da quello del
  730 originario (o dopo il 10 novembre: avvertenza) si presenta come 730
  senza sostituto.
- **Comunicazione dei dati rettificati** (`comunicazione_rettificati`,
  circolare cap. 23): fornitura "73C26" con la casella, il 730 completo e
  il 730-3 coerenti con i dati rettificati, la data di consegna del 730
  originario e i dati variati (`Modello730\DatiRettificati730`: quadro
  con "D" o "C" per dichiarante e coniuge, "PD"/"PC" per i familiari, "PL"
  per il prospetto, rigo, colonna, modulo e casella del dato rimosso),
  senza scelte, sostituto, firma e 730-4.

Stampa: caselle "730 integrativo" del frontespizio e "730 rettificativo",
"730 integrativo" e "Comunicazione dati rettificati" del 730-3; i righi da
171 a 179 sono nella scheda (riepilogo) e nel file, non ancora stampati.

Stampa: posizioni lette dal modello in PDF con le sigle di una lettera
(caselle subito dopo la sigla, casella bianca più in basso nel riquadro se
all'altezza del numero di colonna non ce n'è), righi numerati del 730-3
con i codici PL; correzioni in `Database/sorgenti/posizioni-730-2026.csv`
(intestazioni per pagina, frontespizio, righi senza numeri di colonna,
quadro W su tre linee, pagina "Altri dati" del 730-3) e caselle di un
valore del campo (`FA003001=G`: barrata se il campo vale G).

## Certificazione Unica e modello 770

Per le aziende sostituti d'imposta (ritenute d'acconto operate nell'anno,
registrate in Contabilità con il percipiente come controparte, o casella
"sostituto d'imposta" nei dati fiscali) la suite propone la Certificazione
Unica 2026 (fornitura "CUR26") e il modello 770/2026 ("77026") per i
compensi di lavoro autonomo, le provvigioni e i redditi diversi. Il
catalogo dei campi viene dalle specifiche tecniche ufficiali come per gli
altri modelli (`specifiche-dichiarativi --modello=CUR` e `--modello=770`).
Non sono gestiti il lavoro dipendente (quadri DB, DC, DF della CU),
l'assistenza fiscale (730-4) e i redditi di capitale del 770.

### Certificazione Unica (`Services\Sostituti\PropostaCu`)

Una certificazione (modulo della dichiarazione, con il numero come
progressivo) per percipiente, dalle ritenute dell'anno raggruppate per
codice fiscale della controparte (per cassa, nel mese del pagamento):

- DA1: dati del sostituto (domicilio fiscale, recapiti, codice attività ATECO 2025 dei dati fiscali di fine anno o, se ancora 2022, dal raccordo ISTAT);
- DA2: cognome e nome della controparte; sesso, data e luogo di nascita
  ricavati dal codice fiscale con le tabelle dei comuni e degli stati
  esteri dell'Anagrafica;
- DA3: data e firma;
- AU1: causale della controparte (campo "Causale CU" di Contabilità; in
  mancanza "A" con un avviso), imponibile (punto 8) uguale alle ritenute
  diviso l'aliquota della causale, compenso lordo (punto 4) uguale
  all'imponibile diviso la quota soggetta a ritenuta (50 per cento per le
  provvigioni, 78 per le vendite a domicilio, 75 per i diritti d'autore
  o 60 per i pagamenti agli autori con meno di 35 anni, età dal codice
  fiscale alla data della registrazione), la parte non soggetta nel punto
  7 con il codice del punto 6: 21 "altri redditi non soggetti a ritenuta"
  per la quota delle provvigioni, 22 "somme che non costituiscono reddito"
  per le deduzioni forfetarie delle spese (diritti d'autore, vendite a
  domicilio); ritenute a titolo d'acconto (punto 9).

I percipienti senza ritenute registrate (compensi dei forfetari, codici 24
e 25 del punto 6) si aggiungono con "Aggiungi certificazione" e il codice
fiscale; i valori inseriti a mano restano alle proposte successive, che
conservano il progressivo di ogni percipiente. Rimborsi spese (punto 20),
contributi previdenziali e la quota delle provvigioni quando l'agente si
avvale di dipendenti (ritenuta sul 20 per cento) si correggono a mano.

### Modello 770 (`Services\Sostituti\Proposta770`)

Prospetto ST, sezione I: un rigo per mese con ritenute (periodo di
riferimento `MMAAAA`, colonna 2), importo versato (colonna 7), codice
tributo 1040 e data del versamento (colonna 14) dai versamenti 1040
dell'anno in una delega F24 di Deleghe, con il mese nella rateazione
`00MM` (generati dalla Contabilità o inseriti a mano): data della
quietanza o, se la delega non è quietanzata, la sua scadenza con un
avviso. Mesi non versati, versati in parte o dopo la scadenza sono
segnalati: ravvedimento, interessi, note e crediti a scomputo si indicano
a mano, come i quadri SV, SX e SS.

### Controlli e file

`ControlliSostituti` blocca il file per i controlli delle specifiche sui
dati proposti: rappresentante dei soggetti diversi dalle persone fisiche,
impegno dell'intermediario, codice fiscale del percipiente (una sola
certificazione per percipiente), causale, imponibile uguale al lordo meno
le somme non soggette (tolleranza di 2 euro), codice del punto 6 con il
punto 7, ritenute entro l'imponibile; nel 770 periodo e codice tributo dei
righi, importo versato con la data, interessi entro il versato. Avvertenze
per i dati anagrafici del percipiente mancanti e i righi ST senza
versamento.

`GeneratoreSostituti` scrive la fornitura (`TracciatoSostituti`):

- CU: record A, B (frontespizio della comunicazione con il numero delle
  certificazioni), per ogni certificazione un record D (quadro DA) seguito dal
  record H (quadro AU) con codice fiscale del percipiente e progressivo
  della certificazione nella parte posizionale, Z con il conteggio dei
  record;
- 770: record A, B (tipologia di invio 1, un solo flusso; caselle dei
  quadri compilati e delle ritenute sul lavoro autonomo; codici statistici
  1 e 6 per le società), record D con i quadri, Z.

Le ritenute si versano mese per mese dalla Contabilità: le due
dichiarazioni non hanno versamenti né crediti propri.

## Fixture

- **modelli 730/2026** (`Modello730Demo2025Fixture`), con il visto e la
  trasmissione del dott. Marini (studio in sede operativa, domicilio del
  730-4): Luca Marino, due rapporti a tempo determinato consecutivi con
  due Certificazioni Uniche (rigo C14 con 8.773 euro di redditi, 265
  giorni, somma che non concorre al reddito di 493 euro), senza sostituto;
  Marco Ferrara, dipendente di Alfa Consulting (sostituto per il
  conguaglio), e la moglie Giulia Rizzo, pensionata, con la dichiarazione
  congiunta e le spese sanitarie di Marco inserite a mano nel rigo E1;
  Elena Bruno, dipendente di Alfa Consulting con metà di un terreno
  (quadro A), abitazione principale e appartamento locato con la cedolare
  secca (quadro B), relazione occasionale (rigo D5), figlio a carico, bonus
  edilizi, mobili e risparmio energetico, spese di istruzione e contributi
  inseriti a mano (quadro E), conto in Svizzera con gli interessi a
  tassazione ordinaria e il credito per l'imposta estera (righi M31 e G4),
  azioni statunitensi con i dividendi e una plusvalenza (righi M31, T11 e
  T12), IVAFE (quadro W), saldo e primo acconto in 5 rate (rigo F6);
  Andrea Colombo (Torino) e la moglie Sara Galli (Milano), due rapporti di
  lavoro nell'anno ciascuno, dichiarazione congiunta senza sostituto con
  le addizionali di Sara nei righi da 241 a 243;
  Davide Fontana, frontaliere in Svizzera con l'imposta sostitutiva (rigo
  M38), arretrati a tassazione separata (rigo M6 e acconto del rigo 96),
  terreno e partecipazione rivalutati (righi M76 e T116); Marta Keller,
  pensionata tedesca a Tropea con l'imposta sostitutiva dei pensionati
  esteri (righi da M51 a M54) e amministratrice di condominio (quadro K);
  Lucia Bernasconi, pensionata residente a Campione d'Italia con un
  reddito diverso agevolato (righi D4 e L1);

- **Alfa Consulting S.r.l.** (mensile): esercizio 2025 con prestazioni al
  22% e alla PA in scissione dei pagamenti, acquisto di macchine d'ufficio
  da un nuovo fornitore (VF29, campo 1), manutenzione, spese dell'auto al
  40%, subappalto in inversione contabile con la tipologia N6.3 (VJ12),
  libri al 4% e assicurazione esente; liquidazioni mensili 2025 (tutte a
  credito) e comunicazioni dei primi tre trimestri inviate (VH solo per il
  quarto trimestre); dichiarazione IVA 2026 presentata con il credito di
  8.000 euro e il visto di conformità del commercialista Paolo Marini, che
  adotta il credito IVA 2025 già presente in Deleghe;
- **modelli delle società 2026** (`RedditiBarCentrale2025Fixture`,
  `RedditiSocieta2025Fixture`): Bar Centrale s.n.c. (Redditi SP in
  contabilità semplificata, soci Mario Rossi e Paolo Neri al 50 per
  cento, modello ISA EG37U con i dati del locale e i prezzi, IRAP); Alfa
  Consulting S.r.l. (Redditi SC con l'IRES e IRAP, versamenti); gruppo
  Verde in consolidato nazionale (Holding consolidante con la perdita,
  Distribuzione e Servizi consolidate, quadri GN, modello CNM con l'IRES
  del gruppo e versamenti, IRAP di ciascuna); Lumen Grafica S.r.l. in
  trasparenza (art. 116) con i soci Laura Bianchi e Mario Rossi (quadro TN,
  IRAP); la dichiarazione di Rossi ha le quote del bar (RH1) e di Lumen
  (RH5);
- **sostituti d'imposta 2026** (`SostitutiAlfa2025Fixture`, dopo i
  modelli delle società): Alfa Consulting paga nel 2025 una prestazione
  occasionale (causale M, 7.500 euro, ritenuta di maggio versata con la
  delega di giugno insieme al credito Art-Bonus) e diritti d'autore
  (causale B: 2.000 euro a Giulia Ferrante con la quota non soggetta del
  25 per cento e 1.000 euro a Luca Marini, con meno di 35 anni, con la
  quota del 40 per cento; ritenute di ottobre versate dalla Contabilità con
  la delega di novembre); Certificazione Unica 2026 con le tre
  certificazioni e modello 770/2026
  con i righi ST di maggio e ottobre;
- **ente non commerciale 2026** (`RedditiEnc2025Fixture`): Associazione
  Culturale Orizzonti di Bologna in contabilità semplificata con le
  attività commerciale e istituzionale: fatture dei corsi (30.000 euro più
  IVA), materiale per i corsi (1.000 più IVA) e docente occasionale (8.000)
  dell'attività commerciale; quote associative (20.000), segretaria
  dipendente (18.000) e relatore occasionale (2.000) di quella
  istituzionale; energia elettrica comune (5.000 più IVA nel sezionale degli
  acquisti comuni, 60 per cento all'attività commerciale: IVA detraibile
  660 euro, 440 a costo); la sede di Bologna (A/10, attività istituzionale,
  utilizzo 9), un negozio locato a canone libero (12.000 euro) e un
  terreno affittato a libero mercato; liquidazioni trimestrali e modello
  IVA 2026, Redditi ENC con i quadri RA (351 euro), RB (13.260) e RG
  (17.736), l'IRES (7.523) e il quadro RO della presidente, IRAP con il
  quadro IE (sezioni I, II e VI);
- **modelli Redditi PF 2026**: Mario Rossi (dipendente con la CU, casa di
  Massimeno locata con il box pertinenza e la cedolare al 21 per cento,
  aggiornamento ISTAT, coniuge e due figli nei legami familiari con il
  prospetto dei familiari proposto, rate dei bonus edilizi della casa di
  Roma dall'archivio degli interventi: ristrutturazione 2021, facciata
  condominiale 2024, schermature solari 2023, bagno e mobili 2025;
  attività estere: conto in Svizzera, azioni statunitensi, metà di un
  appartamento a Nizza dal 10 luglio e bitcoin, con IVAFE, IVIE e i
  versamenti; relazione a un convegno con la CU del lavoro autonomo
  occasionale nel rigo RL15; socio al 50 per cento del Bar Centrale s.n.c.
  in contabilità semplificata (quadro RH dalla contabilità della società);
  interessi e dividendi esteri nel rigo RM31 (interessi svizzeri con
  l'opzione per la tassazione ordinaria e il credito del quadro CE);
  canoni del 2024 non percepiti con lo sfratto convalidato nel 2025
  (credito del rigo CR8); cessione di azioni in plusvalenza e di bitcoin nel quadro
  RT; righi inseriti a mano: emolumenti arretrati nel rigo RM6 con la
  tassazione separata e l'acconto del 20 per cento (RX12, versamento
  4200), ultima rata della cessione nel 2017 di una partecipazione
  qualificata (rigo RT24, quota imponibile del 49,72 per cento nel rigo
  RT82) e residuo del credito per le erogazioni alla scuola (rigo CR15,
  utilizzato nel rigo RN30); scelte dell'otto per mille allo Stato
  e del cinque per mille alla ricerca sanitaria), Lucia Ferri (negozio in
  contabilità semplificata, quadro RG per cassa, impresa familiare con il
  figlio Paolo collaboratore al 30 per cento, spese telefoniche deducibili
  all'80 per cento, soggetto ISA trasmesso senza il modello ISA,
  versamenti) e Sara Gallo
  (grafica web forfetaria dal 2022: compensi incassati, coefficiente del
  78 per cento, contributi della Gestione separata da Deleghe, imposta al
  5 per cento, saldo e primo acconto in tre rate; servizi da un fornitore
  UE con l'IVA versata dalla forfetaria, a maggio con il codice del mese e
  nel quarto trimestre con il versamento trimestrale) e Chiara Conti
  (cameriera con due Certificazioni Uniche del settore
  turistico-alberghiero: settembre contato una volta nel rigo RC6, premio
  tassato in via ordinaria e mance a tassazione ordinaria portati
  all'imposta sostitutiva, righi RX5 e RX6 con i codici tributo 1816 e
  1838, erogazioni in natura oltre 1.000 euro al reddito, acconti
  trattenuti con il 730 dell'anno prima, previdenza complementare nel
  rigo RP27, somma esente restituita nel rigo RN44);
- **Alimentari Ferri** (trimestrale, ventilazione, sede operativa a Roma):
  liquidazioni trimestrali 2025 e dichiarazione IVA 2026 in bozza con la
  ventilazione annuale, il quadro VH dei primi tre trimestri, il VT dei
  corrispettivi nel Lazio e il saldo 6099 registrato in Deleghe;
- **Poliambulatorio Sole S.r.l.** (trimestrale, Milano, collegio
  sindacale): prestazioni sanitarie esenti e certificati imponibili a
  privati e imprese, interessi attivi esenti occasionali (VF34 campo 2),
  cessione di un ecografo usato (VE40), ambulatorio di Piacenza con il suo
  sezionale, pro-rata provvisorio del 15% nelle liquidazioni, dichiarazione
  con il pro-rata definitivo del 15% (registrato come provvisorio del
  2026), VT con i privati in Lombardia ed Emilia-Romagna, saldo con gli
  interessi dei trimestrali in cinque rate e visto di conformità del CAF
  Imprese Lombardia (responsabile Anna Colombo); bollo virtuale sulle
  fatture esenti ai pazienti, versato in Deleghe con i differimenti sotto i
  5.000 euro (primo e secondo trimestre al 1° dicembre 2025), e una fattura
  esente all'assicurazione senza bollo, tra quelle da verificare;
- **Lumen Grafica S.r.l.** (trimestrale, Firenze, IVA per cassa dal
  2025): fatture emesse incassate in parte e in ritardo, acquisti pagati in
  parte, liquidazioni 2025 con l'imposta nei trimestri degli incassi e dei
  pagamenti, dichiarazione IVA 2025 con il VE37 e il VF23 (campi 2) e
  l'opzione nel VO15; fine dell'esercizio 2025 in Contabilità: computer e
  autovettura tra i cespiti (VF29 campo 1) con gli ammortamenti e la parte
  indeducibile dell'autovettura, risconto della polizza annuale esente,
  epilogo e chiusura dei conti, riapertura nel 2026 e destinazione
  dell'utile alla riserva legale e straordinaria;
- **Autotrasporti Emiliani S.r.l.** (trimestrale per natura
  dell'attività, Bologna): trasporti e acquisti di gasolio del 2025,
  quattro liquidazioni senza interessi (quarto trimestre al 16 febbraio
  2026, 6034), comunicazioni dei primi tre trimestri inviate e del quarto
  (trimestre "4") preparata e non inviata, dichiarazione IVA 2025 proposta
  con il VH16 e il VL30 dei quattro trimestri, senza il VL36;
- **Omega Export S.r.l.** (mensile, Torino, collegio sindacale):
  esportazioni del 2024 e del 2025, cessioni intracomunitarie, acquisti con
  dichiarazione d'intento e importazioni (una in dogana con la
  dichiarazione d'intento, una con l'IVA: VF28 e VC colonna 2), quadro VC
  con il metodo mensile, comunicazioni periodiche non inviate (VH di tutti
  i mesi); incorporazione dal 1° luglio 2025 di **Omega Logistica S.r.l.**
  (trimestrale, Genova) nel modulo 2 proposto dalla sua contabilità fino al
  30 giugno (VA1); credito complessivo oltre 5.000
  euro con la sottoscrizione del collegio sindacale;
- **Biomedica Nord S.r.l.** (mensile, Bologna): produttore di apparecchi
  elettromedicali esportatore abituale (plafond solare di 150.000 euro
  dalle esportazioni del 2024) con un laboratorio di analisi esente;
  componenti acquistati con dichiarazione d'intento all'aliquota teorica
  del 22%, pro-rata provvisorio del 75% nelle liquidazioni e definitivo
  del 76% nella dichiarazione, con il VF35 (17.600 euro di IVA non
  assolta) che riduce la detrazione del VF37 a 2.464 euro;
- **Gialli Edilforniture S.r.l.** (Bergamo): contabilità separate per
  opzione tra l'ingrosso di macchine per l'edilizia (mensile) e il negozio
  di ferramenta (trimestrale, liquidato con il mese di fine trimestre e
  gli interessi dell'1%), affitto del capannone promiscuo ripartito 70/30;
  dichiarazione con un modulo per attività, VH con la liquidazione
  anticipata, VL36 sul quarto trimestre del negozio;
- **gruppo IVA Verde** dal 2025: Verde Holding S.p.A. (controllante,
  mensile, a credito), Verde Distribuzione S.r.l. (mensile, a debito) e
  Verde Servizi S.r.l. (trimestrale), possedute al 100% dal 2020, più
  Verde Logistica S.r.l. che entra dal 2026; liquidazioni trasferite,
  liquidazioni, acconto e comunicazioni del gruppo (primi tre trimestri
  inviate), dichiarazioni delle controllate con VK e VX7 e della
  controllante con VG (ingresso dal 2026) e prospetto IVA 26 PR. Modello
  IVA TR di gruppo del primo trimestre con il visto (TE51 di 6.600 euro,
  compensato in F24: VW22) e credito annuale di gruppo con la quota di
  rimborso di Verde Servizi, esonerata dalla garanzia per il concordato
  biennale (VS campi 8-10, VK25, VY4 di 10.000 euro).
- **Omega Export**: modello IVA TR del terzo trimestre (TD2, 1.300 euro a
  rimborso e 2.000 in compensazione, utilizzati in F24: VL20 e VL22),
  presentato con le liquidazioni dell'anno già elaborate: i 3.300 euro escono
  dal riporto di ottobre con la rielaborazione automatica. Rimborso annuale di
  4.000 euro con la causale 3 proposta.
- **Adria Logistica S.r.l.**: prestazioni verso committenti non stabiliti con
  la qualifica della riga IVA (TD5, modello TR del secondo trimestre
  compensato in F24) e causale 5.
- **Cinema Odeon S.r.l.**: proiettore nel primo trimestre (TD3, rimborso con
  il modello TR, VL20), causale 4 ed erogazione prioritaria 7 dal codice
  ATECO.
- **Alberto Conti**: professionista che passa al regime forfetario dal 2026,
  causale 11.
- **Garanzie**: Nordic Trade S.r.l. ha una polizza in corso e una fideiussione
  svincolata; Delta Holding S.r.l. una fideiussione per le eccedenze compensate
  nel gruppo.
- **Nordic Trade S.r.l.**: non residente con il rappresentante fiscale (TD4,
  causale 6), attività iniziata nel settembre 2024: rimborso di 35.000 euro
  con la garanzia dovuta nonostante visto e attestazione.
- **Beta Partecipata S.r.l.**: entra in un Gruppo IVA dal 2026 (causale 13,
  resto del credito nel VX2 campo 2).
- **Gruppo Delta**, dal 2023. Delta Servizi S.r.l., entrata nel 2024, ha il
  credito precedente non trasferibile compensato in parte in F24 (VL9, VL10,
  VX2) e la causale 10; Delta Commerciale S.r.l. è a debito; Delta Holding S.r.l.
  ha il credito di gruppo del 2024 (VW25), in parte compensato in F24 (VW24) e
  in parte con i debiti delle società (VS30), e chiede la minore eccedenza del
  triennio (VY4, quadro VZ). Le dichiarazioni 2023 e 2024 hanno solo gli importi
  che servono al calcolo (VX5, VY5), senza catalogo di quegli anni: non generano
  il file.
- **Mario Campi**: esonerato fino al 2024, rinuncia e opzione per i modi
  ordinari dal 2025 (VO3, caselle 1 e 3), connessa occasionale (VF62, VF18) e
  prospetto D con il trattore del 2024 e le rimanenze di concimi proposte dalla
  contabilità, 600 euro al 10% (VF70).
- **Le Querce Agricola S.r.l.**: agriturismo nei modi ordinari per opzione su
  un'attività separata (VO32, casella 1).
- **Tenuta Colli Berici S.r.l.**: revoca dal 2025 dell'opzione dell'agriturismo
  (VO32, casella 2), acquisto per le connesse occasionali (VF18), autofattura
  delle uve da un agricoltore esonerato, cinque moduli
  per regime (art. 34 con
  compensazione, conferimento, esportazione, operazioni diverse e connessa
  occasionale; agriturismo, connesse, enoturismo, oleoturismo); il VF71 dei
  moduli coincide con la detrazione delle liquidazioni, comunicazione del terzo
  trimestre in bozza con l'imposta dei regimi nei righi VP4 e VP5.
- **Cantina Export S.r.l.**: IVA teorica delle esportazioni (TC5, VF54), modello
  TR con il rimborso e causale 7.
- **Rosa Fiore** ed **Gino Orti**: esonerati, nei limiti (dichiarazione non
  dovuta) e oltre il limite di un terzo (dichiarazione senza il VH).
- Accertamenti: su **Nordic Trade** un atto oltre le soglie e uno sotto.



## Scadenzario dello studio

`Services\ScadenzeModulo` porta nello scadenzario le dichiarazioni
predisposte con il termine ordinario di presentazione (30 aprile per
l'IVA, 31 ottobre per i Redditi), completate quando presentate; saldi e
crediti compaiono da Deleghe.

## Multi-studio

Le dichiarazioni sono legate allo studio e si raggiungono solo dai
soggetti autorizzati (`SoggettoPermission`); firmatario, intermediario,
professionista o CAF del visto, componenti dell'organo di controllo e soggetti
dei moduli devono essere dello stesso studio.

## Fonti

- modello 730/2026 e istruzioni (aggiornate al 28 maggio 2026), specifiche
  tecniche e schemi XSD (allegato A, versione 1.1) e circolare per la
  liquidazione e il controllo (allegato C, aggiornata al 12 maggio 2026)
  del provvedimento del 27 febbraio 2026:
  <https://www.agenziaentrate.gov.it/portale/730-2026/modello-e-istruzioni-professionisti>,
  <https://www.agenziaentrate.gov.it/portale/specifiche-tecniche-2026-professionisti>;

- circolari 328/E del 24 dicembre 1997, par. 6.4, e 44/E del 14 maggio 2002,
  par. 3, sulle imprese agricole miste; FAQ 62 dell'Agenzia delle Entrate del 19
  luglio 2019 sulle autofatture degli acquisti dagli esonerati;
- D.P.R. 633/1972 (artt. 17, 17-ter, 19, 19-bis, 19-bis1, 24, 36),
  D.P.R. 322/1998 (artt. 3 e 8), D.P.R. 542/1999 (art. 6), D.P.R. 435/2001
  (art. 17), D.Lgs. 241/1997 (artt. 17 e 20), D.L. 78/2009 (art. 10), D.L.
  50/2017 (art. 9-bis), L. 28/1997 (art. 2, c. 2): testi su Normattiva;
- modello IVA 2026 e istruzioni (provvedimento dell'Agenzia delle Entrate
  n. 51732 del 15 gennaio 2026) e specifiche tecniche (allegato A al
  provvedimento n. 50925 dell'11 febbraio 2026):
  <https://www.agenziaentrate.gov.it/portale/it/iva_2026specifichetecniche>;
- modello Redditi PF 2026, istruzioni dei fascicoli 1, 2 e 3 (aggiornate al
  13 e al 28 maggio 2026), tabella delle addizionali regionali (fascicolo
  1) e dei coefficienti di redditività (fascicolo 3), elenco delle aliquote
  dell'addizionale comunale per il saldo 2025 e l'acconto 2026:
  <https://www.agenziaentrate.gov.it/portale/modello-redditi-persone-fisiche-2026/modello-e-istruzioni>;
- specifiche tecniche del modello Redditi PF 2026 (provvedimento n. 72078
  del 27 febbraio 2026, aggiornate al 10 giugno 2026):
  <https://www.agenziaentrate.gov.it/portale/modello-redditi-persone-fisiche-2026/software-di-compilazione>;
- modello IVA TR (provvedimento n. 144055 del 26 marzo 2020) e specifiche
  tecniche IVT25 aggiornate al 13 marzo 2026:
  <https://www.agenziaentrate.gov.it/portale/documents/d/guest/specifiche_ivt25_2026>;
- istruzioni alla compilazione della comunicazione delle liquidazioni
  periodiche IVA (rigo VP8, crediti chiesti con il modello IVA TR);
- tabella di raccordo ISTAT tra ATECOFIN 2004 e ATECO 2007:
  <https://www.istat.it/wp-content/uploads/2022/03/Tavola-di-raccordo-ATECOFIN-2004-ATECO-2007.pdf>;
- elenco delle province e delle città metropolitane (ISTAT) per il
  raccordo con i righi regionali del quadro VT;
- modelli Redditi SP 2026 e Redditi SC 2026, istruzioni (con la parte
  generale comune) e specifiche tecniche (SP aggiornate al 13 maggio 2026,
  SC al 15 settembre 2026); modello Consolidato nazionale e mondiale 2026,
  istruzioni e specifiche (aggiornate al 25 giugno 2026); modello IRAP
  2026, istruzioni, specifiche tecniche e schemi XSD (provvedimenti del 27
  febbraio 2026), dalle pagine dell'Agenzia delle Entrate "Redditi
  società di persone 2026", "Redditi società di capitali 2026",
  "Consolidato nazionale e mondiale 2026" e "Dichiarazione Irap 2026";
- modello Redditi ENC 2026, istruzioni (aggiornate al 27 maggio 2026) e
  specifiche tecniche (aggiornate al 25 giugno 2026), dalla pagina
  dell'Agenzia delle Entrate "Redditi Enti non commerciali Enc 2026";
  specifiche ISA 2026 (campo "Codice modello" della testa dei record ISA,
  valori 8-10 per Redditi ENC);
- controlli di coerenza tra modelli ISA e Redditi SP e SC (allegato 2 al
  provvedimento del 27 febbraio 2026, par. 6.2 e 6.3);
- modelli in PDF per la stampa: Redditi PF 2026, fascicoli 1, 2 e 3
  aggiornati al 13 maggio 2026; IVA 2026; IVA TR aggiornato a marzo 2025
  (indirizzi in `Database/sorgenti/modelli.csv`).

## Da completare

- **modello 730**: nella stampa del 730-3 della congiunta i valori del
  coniuge nella sua colonna e i righi 161-245; assistenza
  fiscale del CAF (numero di iscrizione all'albo), 730 integrativo e
  rettificativo, dati del rappresentante oltre a quelli anagrafici;
  verifica con la procedura di controllo dell'Agenzia dei righi rari;

- **stampa sul modello ufficiale**: posizioni dei campi oggi nell'elenco
  finale (righi con strutture particolari, soprattutto nei quadri RS, RU e
  CE dei modelli Redditi e nei quadri NE, NX e ME del modello CNM), da
  aggiungere alle correzioni;
- **modelli ISA**: l'importazione delle variabili precalcolate è provata
  sullo schema XSD dell'Agenzia, non ancora con un file reale del Cassetto
  fiscale;
- **Redditi PF**: righi da inserire a mano senza proposta dagli archivi
  (RM51-RM54, RM91, RL17, CR16);
- **società**: quadri RV, RQ, GC, NI, PN, sezioni II e III del quadro RU e
  consolidato mondiale a mano; codice delle aliquote IRAP agevolate o di
  settore e variazioni IRAP non legate a un conto a mano;
- **enti non commerciali**: righi del quadro RL, terreni e fabbricati
  all'estero, spese di manutenzione ordinaria del quadro RB ed esclusioni
  dei fabbricati istituzionali a mano;
- servizi non utilizzati nella rettifica per il cambio di regime, a mano (le
  rimanenze sono proposte con un'aliquota media stimata);
- verifica dei file con il software di controllo dell'Agenzia delle
  Entrate;
- modelli 2027: nuovo catalogo dalle specifiche quando pubblicate e
  riferimenti al Testo unico IVA (D.Lgs. 10/2026, in vigore dal 1° gennaio
  2027, testo della G.U. del 30 gennaio 2026): l'art. 19-ter diventa l'art.
  60 (detrazione degli enti non commerciali con criteri oggettivi, stessa
  regola), l'art. 19-bis2 l'art. 59 (senza la rettifica per cambio di
  regime, già esclusa dal 2027), l'art. 19-bis1 l'art. 58; da rivedere
  sul testo definitivo del correttivo dei testi unici.
