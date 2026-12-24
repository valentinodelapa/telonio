# Modulo Oneri

Oneri e spese dei contribuenti persone fisiche: archivio delle spese
detraibili e deducibili per familiare e per anno, raccolta dei documenti
dal cliente, importazione della dichiarazione precompilata con il
confronto con l'archivio e file di richiesta massiva delle precompilate.
I totali alimentano i quadri E del 730 e RP del Redditi PF del modulo
`Dichiarativi`.

## Flusso di lavoro

1. **Contribuenti** (`/contribuente-oneri/index`, ingresso del modulo):
   le persone fisiche dello studio (di default i soli clienti) con il
   numero e il totale delle spese dell'anno.
2. **Scheda del contribuente** (`/contribuente-oneri/show/soggetto/<id>/anno/<anno>`):
   spese dell'anno, righi proposti nella dichiarazione con gli avvisi,
   stato della raccolta dei documenti, precompilata importata e deleghe
   alla consultazione.
3. **Spese**: documento per documento (data, importo, quota a carico,
   fornitore, numero, metodo di pagamento, allegato PDF o immagine)
   oppure, con "totale riepilogativo", l'importo complessivo di un tipo
   quando il cliente porta solo un riepilogo (certificazione degli
   interessi del mutuo, prospetto del fondo pensione). La spesa è del
   contribuente o di un familiare collegato in anagrafica (legami
   familiari del soggetto e coniuge registrato dall'altro lato).
   **Carica documenti** (`/spesa/carica/soggetto/<id>/anno/<anno>`):
   scelti il tipo di spesa e il familiare, si selezionano insieme tutti
   i file ricevuti dal cliente (PDF, JPEG o PNG fino a 5 MB ciascuno);
   la pagina li invia uno alla volta, così il limite della richiesta
   (`POST_MAX_SIZE`) vale per il singolo file. Ogni file diventa una
   spesa "da completare" con il documento allegato e la descrizione
   ricavata dal nome del file: aprendola si indicano importo, data e
   pagamento con l'anteprima del documento affiancata. Finché non è
   completata la spesa non entra nei totali né nel confronto con la
   precompilata, e la scheda del contribuente e la proposta della
   dichiarazione lo segnalano con un avviso; completandola il documento
   richiesto corrispondente risulta consegnato.
4. **Documenti da raccogliere** (`/raccolta-documenti/show/...`): elenco
   dei documenti da chiedere, proposto dall'anno precedente (tipi di
   spesa e familiari delle spese, documenti liberi dell'elenco), con lo
   stato (da richiedere, richiesto, consegnato, non disponibile), il
   termine di consegna e la stampa per il cliente dei documenti ancora
   da consegnare. Registrando una spesa del tipo e del familiare di un
   documento aperto, il documento risulta consegnato.
   **Richiedi al cliente** (`/raccolta-documenti/invia/...`): messaggio
   proposto con l'elenco dei documenti ancora da consegnare, il termine
   e le note della raccolta, modificabile prima dell'invio. Si invia
   dalla casella e-mail o PEC dello studio (Studio > Posta in uscita)
   all'indirizzo del cliente in anagrafica, oppure si copia il testo per
   mandarlo con un altro canale (WhatsApp, SMS) e si segnano i documenti
   come richiesti: in entrambi i casi i documenti da richiedere diventano
   richiesti e la raccolta prende la data della richiesta.
5. **Importa precompilata** (`/precompilata/importa`): il file ricevuto
   dall'Agenzia (XML, ZIP o file firmato `.p7m`, anche con più
   contribuenti) registra per ogni
   contribuente dello studio gli importi del quadro E; la pagina di
   confronto mostra per tipo di spesa precompilata, archivio, integrato e
   differenza, e "Integra" registra la differenza positiva come spesa
   riepilogativa di origine precompilata.
6. **Richieste della precompilata** (`/richiesta-precompilata/index`):
   richiesta massiva per i clienti con delega, con i controlli e il file
   telematico da trasmettere con Entratel.

## Installazione

Il modulo è registrato in `MODULE_FOLDERS` e richiede `Telonio`,
`Anagrafica` e `Deleghe` (intermediari per la richiesta delle
precompilate). Su un database esistente basta `sisma aggiorna-database`,
che per un modulo nuovo esegue:

1. `Oneri/Database/schema.sql`
2. `Oneri/Database/dati-riferimento.sql` (tipi di spesa: necessario
   anche in produzione)

e, per un database creato con una versione precedente, gli script
`Oneri/Database/aggiornamento-<versione>.sql` non ancora eseguiti
(0.3: colonna `da_completare` della tabella `spesa`).

Le fixture del modulo (`sisma fixtures`) creano per Mario Rossi le spese
del 2025 (spese sanitarie, tra cui cure dentistiche pagate in contanti
escluse dalla proposta, interessi del mutuo, polizza vita, fondo
pensione, erogazione a un ETS), la raccolta dei documenti del 2025
(completata) e del 2026 (con il termine di consegna nello scadenzario e
un documento ancora da richiedere), due documenti del 2026 caricati in
blocco e da completare (scontrino della farmacia, visita oculistica),
la delega alla consultazione con il PDF firmato, la richiesta del Redditi
PF precompilato inviata e la precompilata importata, con le differenze
da verificare (cure dentistiche in contanti, contributi al fondo
sanitario integrativo mancanti nell'archivio, erogazione all'ETS assente
dalla precompilata). Le spese dei figli (tasse universitarie di Marco,
scuola e sport di Giulia) sono create dalla fixture del Redditi PF di
Rossi in `Dichiarativi`, che crea i familiari.

## Modello dei dati

- `tipo_spesa`: tipi di spesa per campo del modello Redditi PF (`campo`,
  es. `RP008002`) e codice di spesa dei righi con codice, rigo del 730,
  anni di validità, obbligo di pagamento tracciabile, limite per rigo
  (per familiare o per evento) e norma. Dati di riferimento comuni a
  tutti gli studi.
- `spesa`: spesa del contribuente per anno, tipo e familiare, con quota a
  carico, metodo di pagamento, esenzione dalla tracciabilità, flag
  riepilogativa, flag da completare (documento caricato in blocco),
  origine (manuale o precompilata) e allegato (`file_allegato`,
  contenuto in base64).
- `raccolta_documenti` e `documento_richiesto`: elenco dei documenti per
  contribuente e anno, con il termine di consegna.
- `delega_precompilata`: delega alla consultazione (numero, data, tipo di
  firma, documento di identità, PDF firmato e impronta SHA-256).
- `richiesta_precompilata` e `contribuente_richiesta`: richiesta massiva
  per anno e modello (730 o Redditi PF), richiedente e fornitore, con i
  contribuenti, la delega e i dati di riscontro.
- `precompilata` e `voce_precompilata`: importi del quadro E della
  precompilata importata, per tipo di spesa (e codice fiscale del coniuge
  per l'assegno).

## Proposta nella dichiarazione

`RiepilogoOneri` calcola dall'archivio i totali per rigo: esclude con un
avviso le spese pagate in contanti dei tipi con obbligo di tracciabilità
(salvo l'esenzione indicata sulla spesa: farmaci, dispositivi medici,
strutture pubbliche o accreditate), applica la quota a carico, riconduce
al limite per familiare (es. 210 euro per le attività sportive dei
ragazzi, 1.000 euro per l'istruzione non universitaria) con un avviso e
arrotonda all'euro. L'assegno al coniuge resta distinto per codice
fiscale del beneficiario. I contributi alla previdenza complementare
(righi da RP27 a RP30) sono quelli versati direttamente al fondo: la
proposta li somma ai contributi non dedotti dal sostituto delle
Certificazioni Uniche, e i limiti di deducibilità restano quelli del
calcolo della dichiarazione.

In `Dichiarativi` la proposta del Redditi PF e del 730
(`PropostaOneri`) porta i totali nei campi del quadro RP (nel 730 negli
stessi righi del quadro E): i campi semplici nel primo modulo, i righi
con codice (RP7, RP8-RP13, RP26) nel primo rigo libero dei moduli,
aggiungendo i moduli necessari. I valori modificati a mano nella
dichiarazione restano e le differenze sono segnalate.

## Precompilata

`LettorePrecompilata` legge la fornitura P73 anche firmata digitalmente
(CAdES, `.p7m` in DER o in base64, da solo o nell'archivio ZIP): estrae
il contenuto firmato con le funzioni CMS di OpenSSL, senza verificare la
catena dei certificati (codice fornitura P73 o PPZ
dell'anno della dichiarazione: l'anno d'imposta è il precedente): per
ogni contribuente l'esito della richiesta e gli importi del quadro E del
primo modulo e dei moduli successivi. I campi non riconosciuti sono
segnalati e non importati. Una nuova importazione sostituisce la
precompilata dello stesso contribuente e anno; le spese già integrate
restano nell'archivio.

Nel confronto prevale l'archivio dello studio: si integra solo la
differenza positiva, e la differenza negativa (spese documentate non
presenti nella precompilata) resta evidenziata.

## Richiesta delle precompilate

Il file a record di 1.900 caratteri (record A, B, C e Z; codice
fornitura CRP per il 730, CRF per il Redditi PF, con l'anno della
dichiarazione) contiene per ogni contribuente gli estremi della delega
(numero, data, tipo di firma, documento di identità salvo la firma
digitale, impronta del PDF) e, come elementi di riscontro, reddito
complessivo e rigo differenza della dichiarazione dell'anno precedente
oppure l'assenza della dichiarazione. Aggiungendo un contribuente, i dati
di riscontro sono ripresi dalla dichiarazione dell'anno precedente in
`Dichiarativi` (730, altrimenti Redditi PF), se il modulo è installato:
l'interfaccia `FonteDichiarazionePrecedente` è implementata dalla classe
`<Modulo>\Application\Services\DichiarazionePrecedente` dei moduli
registrati. I CAF possono chiedere solo il 730.

Segnando la richiesta come inviata si indica il protocollo telematico
della ricevuta (17 cifre e progressivo di 6 cifre). Finché l'Agenzia non
ha avviato l'elaborazione, la richiesta si annulla trasmettendo il "File
di annullamento" (record A, B con il protocollo e il progressivo della
richiesta da annullare, Z; specifiche, par. 2.5.3) e poi segnandola come
annullata; riportandola in bozza la si può correggere e trasmettere di
nuovo.

## Scadenzario dello studio

Le raccolte dei documenti con il termine di consegna compaiono nello
scadenzario di `GestioneStudio` (completate quando non restano documenti
da consegnare); la scrivania mostra il numero delle spese registrate
dell'anno precedente e dell'anno corrente e quello dei documenti caricati
ancora da completare.

## Tabelle di riferimento

```sh
# aggiorna i tipi di spesa nel database
sisma tabelle-oneri
# rigenera lo script dati-riferimento.sql
sisma tabelle-oneri --sql=Oneri/Database/dati-riferimento.sql
```

La sorgente è `Oneri/Database/sorgenti/tipi-spesa.csv`, con la norma di
ogni tipo.

## Multi-studio

Spese, raccolte, deleghe, richieste e precompilate appartengono allo
studio; i controller verificano che il contribuente o la richiesta siano
dello studio dell'utente. I tipi di spesa sono comuni.

## Fonti

- Istruzioni per la compilazione del modello 730/2026 (quadro E) e del
  modello Redditi PF 2026 (quadro RP), Agenzia delle Entrate: codici e
  limiti dei tipi di spesa.
- Specifiche tecniche della dichiarazione precompilata 2026 (fornitura
  P73, schemi XSD `fornituraP73_2026_v1` e `documentoP73_2026_v1`) e del
  file di richiesta delle precompilate da parte degli intermediari e dei
  CAF, Agenzia delle Entrate.

## Da completare

- Richiesta dei documenti a più clienti insieme dall'elenco dei
  contribuenti.
- Cartella di ingresso sincronizzata (ad esempio con Syncthing) da cui
  importare i documenti ricevuti per cliente.

Il portale per i clienti non è previsto: Telonio è pensato per
un'installazione privata, raggiungibile solo dalla rete dello studio, e
un portale richiederebbe di esporlo su internet.
