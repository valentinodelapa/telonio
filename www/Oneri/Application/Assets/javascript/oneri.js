(function () {
    'use strict';

    const form = document.getElementById('carica-documenti');
    if (!form) {
        return;
    }
    const campoFile = form.querySelector('input[type="file"]');
    const avanzamento = form.querySelector('[data-avanzamento]');
    const barra = avanzamento.querySelector('.progress-bar');
    const esiti = avanzamento.querySelector('[data-esiti]');
    const pulsante = form.querySelector('button[type="submit"]');
    const dimensioneMassima = parseInt(form.dataset.dimensioneMassima, 10);

    function aggiungiEsito(testo, classe) {
        const riga = document.createElement('li');
        riga.className = classe;
        riga.textContent = testo;
        esiti.appendChild(riga);
    }

    function aggiornaBarra(fatti, totale) {
        barra.style.width = Math.round(fatti * 100 / totale) + '%';
    }

    async function inviaFile(file) {
        const dati = new FormData(form);
        dati.delete('allegati[]');
        dati.append('allegati[]', file, file.name);
        dati.append('risposta', 'json');
        const risposta = await fetch(form.action || window.location.href, {method: 'POST', body: dati, credentials: 'same-origin', headers: {'Accept': 'application/json'}});
        if (!risposta.ok) {
            throw new Error(form.dataset.messaggioNonRiuscito);
        }
        return risposta.json();
    }

    form.addEventListener('submit', async function (evento) {
        const elenco = Array.from(campoFile.files);
        if (elenco.length === 0 || form.elements.tipoSpesa.value === '' || !window.fetch) {
            return;
        }
        evento.preventDefault();
        pulsante.disabled = true;
        avanzamento.classList.remove('d-none');
        esiti.innerHTML = '';
        let caricati = 0;
        let errori = 0;
        for (let indice = 0; indice < elenco.length; indice++) {
            const file = elenco[indice];
            if (file.size > dimensioneMassima) {
                aggiungiEsito(file.name + ': ' + form.dataset.messaggioTroppoGrande, 'text-danger');
                errori++;
            } else {
                try {
                    const esito = await inviaFile(file);
                    caricati += esito.caricati;
                    esito.errori.forEach(function (errore) {
                        aggiungiEsito(errore, 'text-danger');
                        errori++;
                    });
                    if (esito.caricati > 0) {
                        aggiungiEsito(file.name, 'text-success');
                    }
                } catch (errore) {
                    aggiungiEsito(file.name + ': ' + errore.message, 'text-danger');
                    errori++;
                }
            }
            aggiornaBarra(indice + 1, elenco.length);
        }
        pulsante.disabled = false;
        if (errori === 0 && caricati > 0) {
            window.location.href = form.dataset.urlRitorno;
        }
    });
})();

(function () {
    'use strict';

    document.querySelectorAll('[data-copia]').forEach(function (pulsante) {
        pulsante.addEventListener('click', function () {
            const sorgente = document.querySelector(pulsante.dataset.copia);
            if (!sorgente || !navigator.clipboard) {
                return;
            }
            navigator.clipboard.writeText(sorgente.value).then(function () {
                pulsante.classList.add('btn-success');
                window.setTimeout(function () {
                    pulsante.classList.remove('btn-success');
                }, 1500);
            });
        });
    });
})();
