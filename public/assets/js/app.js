// Comportements cote client: ajout/suppression de lignes dans le formulaire de
// reservation, et desactivation du bouton de soumission pour eviter un double envoi
// (complement a la protection serveur par Post/Redirect/Get + jeton CSRF).
//
// Niveau 3 : gestion de la perte de connexion.
//  - bandeau "hors ligne" (evenements online/offline du navigateur) ;
//  - avant chaque envoi d'un formulaire POST, test rapide du serveur (/ping) : en cas
//    d'echec, message clair + bouton "Reessayer", la page n'est pas quittee donc la
//    saisie est conservee ;
//  - chaque formulaire POST porte un identifiant unique (_idempotency) : si l'envoi est
//    repete, le serveur reconnait le formulaire deja traite et ne cree pas de doublon.
document.addEventListener('DOMContentLoaded', function () {
    var body = document.body;
    var MSG = {
        offline: body.dataset.msgOffline || 'Vous etes hors ligne. Vos saisies sont conservees ; elles pourront etre envoyees au retour de la connexion.',
        failed: body.dataset.msgFailed || 'Envoi impossible : la connexion au serveur a echoue. Votre saisie est conservee.',
        retry: body.dataset.msgRetry || 'Reessayer',
        sending: body.dataset.msgSending || 'Veuillez patienter...'
    };

    var linesContainer = document.getElementById('lines');
    var addLineBtn = document.getElementById('addLine');
    var template = document.getElementById('lineTemplate');

    if (addLineBtn && linesContainer && template) {
        addLineBtn.addEventListener('click', function () {
            var clone = template.content.cloneNode(true);
            linesContainer.appendChild(clone);
        });

        linesContainer.addEventListener('click', function (e) {
            if (e.target.classList.contains('remove-line')) {
                var rows = linesContainer.querySelectorAll('.line-row');
                if (rows.length > 1) {
                    e.target.closest('.line-row').remove();
                }
            }
        });
    }

    // --- Detection de l'etat en ligne / hors ligne ---
    var banner = document.getElementById('offline-banner');
    if (!banner) {
        banner = document.createElement('div');
        banner.id = 'offline-banner';
        banner.className = 'alert alert-warning rounded-0 mb-0 text-center d-none';
        banner.setAttribute('role', 'status');
        banner.setAttribute('aria-live', 'polite');
        banner.innerHTML = '<span aria-hidden="true">&#9888;</span> <span class="offline-text"></span>';
        banner.querySelector('.offline-text').textContent = MSG.offline;
        body.insertBefore(banner, body.firstChild);
    }
    function updateOnlineState() {
        banner.classList.toggle('d-none', navigator.onLine);
    }
    window.addEventListener('online', updateOnlineState);
    window.addEventListener('offline', updateOnlineState);
    updateOnlineState();

    // --- Identifiant unique par formulaire (anti-doublon) ---
    function newKey() {
        if (window.crypto && window.crypto.randomUUID) {
            return window.crypto.randomUUID();
        }
        return 'k' + Date.now().toString(36) + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2);
    }

    // Test rapide : le serveur repond-il ? (timeout de 5 secondes)
    function serverReachable() {
        if (!navigator.onLine) {
            return Promise.resolve(false);
        }
        var controller = window.AbortController ? new AbortController() : null;
        var timer = controller ? setTimeout(function () { controller.abort(); }, 5000) : null;
        return fetch('/ping?t=' + Date.now(), {
            cache: 'no-store',
            credentials: 'same-origin',
            signal: controller ? controller.signal : undefined
        }).then(function (r) {
            return r.ok;
        }).catch(function () {
            return false;
        }).finally(function () {
            if (timer) { clearTimeout(timer); }
        });
    }

    function showFailure(form, submitBtn) {
        var box = form.querySelector('.network-error');
        if (!box) {
            box = document.createElement('div');
            box.className = 'network-error alert alert-danger d-flex justify-content-between align-items-center gap-2 mt-3';
            box.setAttribute('role', 'alert');
            box.innerHTML = '<span><span aria-hidden="true">&#9888;</span> <span class="msg"></span></span>'
                + '<button type="button" class="btn btn-sm btn-outline-danger retry-btn"></button>';
            box.querySelector('.msg').textContent = MSG.failed;
            box.querySelector('.retry-btn').textContent = MSG.retry;
            box.querySelector('.retry-btn').addEventListener('click', function () {
                trySubmit(form, submitBtn);
            });
            form.appendChild(box);
        }
        box.classList.remove('d-none');
        if (submitBtn) {
            submitBtn.disabled = false;
            if (submitBtn.dataset.originalText) {
                submitBtn.innerHTML = submitBtn.dataset.originalText;
            }
        }
    }

    function trySubmit(form, submitBtn) {
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.dataset.originalText = submitBtn.dataset.originalText || submitBtn.innerHTML;
            submitBtn.innerHTML = MSG.sending;
        }
        serverReachable().then(function (ok) {
            if (!ok) {
                showFailure(form, submitBtn);
                return;
            }
            var box = form.querySelector('.network-error');
            if (box) { box.classList.add('d-none'); }
            // form.submit() n'emet pas d'evenement "submit" : pas de boucle.
            HTMLFormElement.prototype.submit.call(form);
        });
    }

    document.querySelectorAll('form').forEach(function (form) {
        var isPost = (form.getAttribute('method') || 'get').toLowerCase() === 'post';

        if (isPost && !form.querySelector('input[name="_idempotency"]')) {
            var key = document.createElement('input');
            key.type = 'hidden';
            key.name = '_idempotency';
            key.value = newKey();
            form.appendChild(key);
        }

        form.addEventListener('submit', function (e) {
            // Envoi annule par une confirmation refusee (onsubmit="return confirm(...)").
            if (e.defaultPrevented) {
                return;
            }
            var submitBtn = form.querySelector('button[type="submit"]');

            if (isPost) {
                // On verifie d'abord la connexion, puis on envoie (ou on affiche l'erreur).
                e.preventDefault();
                trySubmit(form, submitBtn);
                return;
            }

            if (submitBtn) {
                // Desactive apres la soumission (pas avant) pour laisser les donnees partir.
                setTimeout(function () {
                    submitBtn.disabled = true;
                    submitBtn.dataset.originalText = submitBtn.dataset.originalText || submitBtn.innerHTML;
                    submitBtn.innerHTML = MSG.sending;
                }, 0);
            }
        });
    });

    // Retour arriere vers une page gardee en cache : on reactive les boutons.
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            document.querySelectorAll('form button[type="submit"]').forEach(function (btn) {
                btn.disabled = false;
                if (btn.dataset.originalText) {
                    btn.innerHTML = btn.dataset.originalText;
                }
            });
        }
    });
});
