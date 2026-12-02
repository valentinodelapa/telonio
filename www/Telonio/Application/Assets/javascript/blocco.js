/*
 * Blocco della sessione per inattività o a mano (Ctrl+Alt+L o lucchetto).
 *
 * La patina copre e sfoca la pagina e la rende inerte; il blocco vero è sul
 * server (SessionLock), che finché la sessione è bloccata rifiuta ogni
 * richiesta che non sia lo sblocco. Tutte le schede della suite si bloccano e
 * si sbloccano insieme (BroadcastChannel, con localStorage come ripiego).
 */
(function () {
    'use strict';

    const corpo = document.body;
    const patina = document.getElementById('suite-blocco');
    if (!patina || corpo.dataset.csrf === undefined) {
        return;
    }
    const modulo = document.getElementById('suite-blocco-form');
    const campoPassword = document.getElementById('suite-blocco-password');
    const errore = document.getElementById('suite-blocco-errore');
    const contenuti = document.querySelectorAll('.suite-navbar, .suite-wrapper');
    const csrf = corpo.dataset.csrf;
    const chiaveCsrf = corpo.dataset.csrfChiave || 'csrfToken';
    const minuti = parseInt(corpo.dataset.bloccoMinuti || '0', 10);

    const CHIAVE_ATTIVITA = 'telonio.blocco.ultimaAttivita';
    const CHIAVE_MESSAGGIO = 'telonio.blocco.messaggio';
    const INTERVALLO_CONTROLLO = 15 * 1000;
    const INTERVALLO_SEGNALE = 60 * 1000;
    const INTERVALLO_MANTENIMENTO = 5 * 60 * 1000;

    const canale = ('BroadcastChannel' in window) ? new BroadcastChannel('telonio-blocco') : null;
    const titoloOriginale = document.title;
    let bloccata = false;
    let attivitaDaSegnalare = false;
    let ultimoSegnale = Date.now();

    function leggiAttivita() {
        try {
            return parseInt(localStorage.getItem(CHIAVE_ATTIVITA) || '0', 10);
        } catch (e) {
            return 0;
        }
    }

    function scriviAttivita(istante) {
        try {
            localStorage.setItem(CHIAVE_ATTIVITA, String(istante));
        } catch (e) {
            // localStorage non disponibile: vale solo la scheda corrente
        }
    }

    let ultimaAttivitaLocale = Date.now();
    scriviAttivita(ultimaAttivitaLocale);

    function ultimaAttivita() {
        return Math.max(ultimaAttivitaLocale, leggiAttivita());
    }

    function registraAttivita() {
        if (bloccata) {
            return;
        }
        const adesso = Date.now();
        if (adesso - ultimaAttivitaLocale < 1000) {
            return;
        }
        ultimaAttivitaLocale = adesso;
        scriviAttivita(adesso);
        attivitaDaSegnalare = true;
    }

    function avvisaAltreSchede(messaggio) {
        if (canale) {
            canale.postMessage(messaggio);
        } else {
            try {
                localStorage.setItem(CHIAVE_MESSAGGIO, JSON.stringify({messaggio: messaggio, istante: Date.now()}));
            } catch (e) {
                // nessuna sincronizzazione tra schede
            }
        }
    }

    function richiesta(url, dati) {
        const opzioni = {
            credentials: 'same-origin',
            headers: {'X-Requested-With': 'fetch', 'Accept': 'application/json'}
        };
        if (dati) {
            dati.append(chiaveCsrf, csrf);
            opzioni.method = 'POST';
            opzioni.body = new URLSearchParams(dati);
        }
        return fetch(url, opzioni).then(function (risposta) {
            return risposta.json().catch(function () {
                return {};
            }).then(function (corpoRisposta) {
                corpoRisposta.status = risposta.status;
                return corpoRisposta;
            });
        });
    }

    function vaiAlLogin() {
        window.location.href = '/auth/login';
    }

    function gestisciStato(stato) {
        if (stato.autenticato === false || stato.status === 401) {
            vaiAlLogin();
        } else if (stato.bloccato === true) {
            mostraPatina();
        } else if (stato.bloccato === false && bloccata) {
            nascondiPatina();
        }
    }

    function mostraPatina() {
        if (bloccata) {
            return;
        }
        bloccata = true;
        document.querySelectorAll('.dropdown-menu.show').forEach(function (menu) {
            menu.classList.remove('show');
        });
        if (window.bootstrap) {
            document.querySelectorAll('[class*="offcanvas"].show, [class*="offcanvas"].showing').forEach(function (pannello) {
                const istanza = bootstrap.Offcanvas.getInstance(pannello);
                if (istanza) {
                    istanza.hide();
                }
            });
        }
        contenuti.forEach(function (elemento) {
            elemento.setAttribute('inert', '');
            elemento.setAttribute('aria-hidden', 'true');
        });
        corpo.classList.add('suite-bloccato');
        patina.classList.remove('d-none');
        document.title = 'Telonio – bloccato';
        errore.textContent = '';
        campoPassword.value = '';
        campoPassword.focus();
    }

    function nascondiPatina() {
        bloccata = false;
        contenuti.forEach(function (elemento) {
            elemento.removeAttribute('inert');
            elemento.removeAttribute('aria-hidden');
        });
        corpo.classList.remove('suite-bloccato');
        patina.classList.add('d-none');
        document.title = titoloOriginale;
        campoPassword.value = '';
        ultimaAttivitaLocale = Date.now();
        scriviAttivita(ultimaAttivitaLocale);
        ultimoSegnale = Date.now();
    }

    function blocca() {
        if (bloccata) {
            return;
        }
        mostraPatina();
        avvisaAltreSchede('blocca');
        richiesta('/blocco/blocca', new FormData()).then(gestisciStato).catch(function () {
            // senza rete il server bloccherà la sessione al primo controllo
        });
    }

    function controllaStato() {
        richiesta('/blocco/stato').then(gestisciStato).catch(function () {});
    }

    function segnala() {
        ultimoSegnale = Date.now();
        attivitaDaSegnalare = false;
        richiesta('/blocco/attivita', new FormData()).then(gestisciStato).catch(function () {});
    }

    function controllo() {
        const adesso = Date.now();
        if (bloccata) {
            // la sessione bloccata resta viva fino alla durata massima del blocco
            if (adesso - ultimoSegnale >= INTERVALLO_MANTENIMENTO) {
                segnala();
            }
            return;
        }
        if (minuti > 0 && adesso - ultimaAttivita() > minuti * 60 * 1000) {
            blocca();
            return;
        }
        if (attivitaDaSegnalare && adesso - ultimoSegnale >= INTERVALLO_SEGNALE) {
            segnala();
        }
    }

    ['mousemove', 'mousedown', 'keydown', 'wheel', 'scroll', 'touchstart'].forEach(function (evento) {
        window.addEventListener(evento, registraAttivita, {passive: true, capture: true});
    });

    document.addEventListener('keydown', function (evento) {
        if (evento.ctrlKey && evento.altKey && !evento.shiftKey && (evento.key === 'l' || evento.key === 'L')) {
            evento.preventDefault();
            blocca();
        }
    });

    document.querySelectorAll('form[data-blocca]').forEach(function (formBlocca) {
        formBlocca.addEventListener('submit', function (evento) {
            evento.preventDefault();
            blocca();
        });
    });

    modulo.addEventListener('submit', function (evento) {
        evento.preventDefault();
        if (campoPassword.value === '') {
            campoPassword.focus();
            return;
        }
        const dati = new FormData();
        dati.append(campoPassword.name, campoPassword.value);
        campoPassword.value = '';
        errore.textContent = '';
        richiesta('/blocco/sblocca', dati).then(function (esito) {
            if (esito.esito === 'sbloccata') {
                nascondiPatina();
                avvisaAltreSchede('sblocca');
            } else if (esito.esito === 'errata') {
                errore.textContent = 'Password non corretta: restano ' + esito.tentativiRimasti + ' tentativi, poi la sessione verrà chiusa.';
                campoPassword.focus();
            } else if (esito.esito === 'csrf') {
                window.location.reload();
            } else {
                vaiAlLogin();
            }
        }).catch(function () {
            errore.textContent = 'Impossibile raggiungere il server: riprova.';
        });
    });

    function ricevi(messaggio) {
        if (messaggio === 'blocca') {
            mostraPatina();
        } else if (messaggio === 'sblocca') {
            nascondiPatina();
        }
    }

    if (canale) {
        canale.onmessage = function (evento) {
            ricevi(evento.data);
        };
    } else {
        window.addEventListener('storage', function (evento) {
            if (evento.key === CHIAVE_MESSAGGIO && evento.newValue) {
                try {
                    ricevi(JSON.parse(evento.newValue).messaggio);
                } catch (e) {
                    // messaggio non valido
                }
            }
        });
    }

    // Pagina ripresa dalla cache del browser o tornata visibile (anche dopo
    // la sospensione del computer): lo stato lo decide il server.
    window.addEventListener('pageshow', function (evento) {
        if (evento.persisted) {
            controllaStato();
        }
    });
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
            controllo();
            if (!bloccata) {
                controllaStato();
            }
        }
    });

    window.setInterval(controllo, INTERVALLO_CONTROLLO);
})();
