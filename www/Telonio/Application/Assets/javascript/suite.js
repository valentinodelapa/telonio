/*
 * Autocompletamento per i campi che referenziano un'entità (comuni, nazioni,
 * soggetti). Struttura attesa:
 *
 * <div class="autocompleta" data-url="/comune/cerca">
 *     <input type="text" class="form-control autocompleta-testo">
 *     <input type="hidden" name="comune" class="autocompleta-valore">
 * </div>
 *
 * L'endpoint riceve ?testo=... e restituisce [{id, etichetta}, ...].
 * Con data-campo-data="idCampo" riceve anche &al=<valore del campo data>.
 */
document.querySelectorAll('.autocompleta').forEach(function (contenitore) {
    const testo = contenitore.querySelector('.autocompleta-testo');
    const valore = contenitore.querySelector('.autocompleta-valore');
    const risultati = document.createElement('div');
    risultati.className = 'list-group autocompleta-risultati shadow-sm d-none';
    contenitore.appendChild(risultati);
    let attesa = null;

    function chiudi() {
        risultati.classList.add('d-none');
        risultati.replaceChildren();
    }

    function mostra(elementi) {
        risultati.replaceChildren();
        elementi.forEach(function (elemento) {
            const voce = document.createElement('button');
            voce.type = 'button';
            voce.className = 'list-group-item list-group-item-action py-1';
            voce.textContent = elemento.etichetta;
            voce.addEventListener('mousedown', function (evento) {
                evento.preventDefault();
                testo.value = elemento.etichetta;
                valore.value = elemento.id;
                chiudi();
            });
            risultati.appendChild(voce);
        });
        risultati.classList.toggle('d-none', elementi.length === 0);
    }

    testo.addEventListener('input', function () {
        valore.value = '';
        clearTimeout(attesa);
        if (testo.value.trim().length < 2) {
            chiudi();
            return;
        }
        attesa = setTimeout(function () {
            let url = contenitore.dataset.url + '?testo=' + encodeURIComponent(testo.value.trim());
            const campoData = contenitore.dataset.campoData ? document.getElementById(contenitore.dataset.campoData) : null;
            if (campoData && campoData.value) {
                url += '&al=' + encodeURIComponent(campoData.value);
            }
            fetch(url, {credentials: 'same-origin'})
                    .then(function (risposta) {
                        return risposta.ok ? risposta.json() : [];
                    })
                    .then(mostra)
                    .catch(chiudi);
        }, 250);
    });
    testo.addEventListener('blur', function () {
        setTimeout(chiudi, 150);
        if (valore.value === '') {
            testo.value = '';
        }
    });
});

/*
 * Conferma prima di inviare i form distruttivi (data-conferma="messaggio"),
 * anche per un solo pulsante del form (es. un invio che non si annulla).
 */
document.querySelectorAll('form[data-conferma]').forEach(function (form) {
    form.addEventListener('submit', function (evento) {
        if (!window.confirm(form.dataset.conferma)) {
            evento.preventDefault();
        }
    });
});
document.querySelectorAll('button[data-conferma]').forEach(function (pulsante) {
    pulsante.addEventListener('click', function (evento) {
        if (!window.confirm(pulsante.dataset.conferma)) {
            evento.preventDefault();
        }
    });
});

/*
 * Casella che seleziona o deseleziona tutte quelle indicate dal selettore
 * (data-seleziona-tutti="selettore CSS").
 */
document.querySelectorAll('input[data-seleziona-tutti]').forEach(function (casella) {
    casella.addEventListener('change', function () {
        document.querySelectorAll(casella.dataset.selezionaTutti).forEach(function (altra) {
            altra.checked = casella.checked;
        });
    });
});

/*
 * Scelte che propongono un valore in un altro campo (data-proponi="id del
 * campo", data-valore="valore proposto"): il valore si scrive se il campo è
 * vuoto o contiene ancora quello proposto da un'altra scelta dello stesso
 * gruppo (es. casella e indirizzo del cliente nell'invio della delega).
 */
document.querySelectorAll('input[data-proponi]').forEach(function (scelta) {
    scelta.addEventListener('change', function () {
        var campo = document.getElementById(scelta.dataset.proponi);
        var proposti = Array.from(document.querySelectorAll('input[data-proponi="' + scelta.dataset.proponi + '"]')).map(function (voce) {
            return voce.dataset.valore;
        });
        if (campo && scelta.checked && (scelta.dataset.valore !== '') && ((campo.value === '') || (proposti.indexOf(campo.value) !== -1))) {
            campo.value = scelta.dataset.valore;
        }
    });
});

/*
 * Form di stampa o download che possono cambiare lo stato (es. "conferma"
 * o "segna come consegnata"): con una delle caselle data-cambia-stato
 * spuntata il form invia un valore
 * casuale in segnaleDownload, il server lo restituisce nel cookie omonimo
 * insieme al file (o alla pagina di stampa in un'altra scheda) e la pagina si
 * ricarica per mostrare il nuovo stato, senza interrompere il download.
 * I pulsanti del form con data-naviga (es. un cambio di stato con
 * ritorno alla pagina) non scaricano nulla e non attendono il segnale.
 */
document.querySelectorAll('form[data-ricarica-dopo-download]').forEach(function (form) {
    form.addEventListener('submit', function (evento) {
        var cambiaStato = form.querySelector('input[data-cambia-stato]:checked');
        var segnale = form.querySelector('input[name="segnaleDownload"]');
        var pulsante = evento.submitter;
        if (!cambiaStato || !segnale || (pulsante && pulsante.hasAttribute('data-naviga'))) {
            return;
        }
        segnale.value = Math.random().toString(36).slice(2, 12) + Date.now().toString(36);
        var tentativi = 0;
        var attesa = window.setInterval(function () {
            tentativi++;
            if ((document.cookie.indexOf('segnaleDownload=' + segnale.value) !== -1) || (tentativi > 600)) {
                window.clearInterval(attesa);
                window.location.reload();
            }
        }, 500);
    });
});
