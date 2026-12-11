// Comportements cote client: ajout/suppression de lignes dans le formulaire de
// reservation, et desactivation du bouton de soumission pour eviter un double envoi
// (complement a la protection serveur par Post/Redirect/Get + jeton CSRF).
document.addEventListener('DOMContentLoaded', function () {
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

    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function () {
            var submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                // Desactive apres la soumission (pas avant) pour laisser les donnees partir.
                setTimeout(function () {
                    submitBtn.disabled = true;
                    submitBtn.dataset.originalText = submitBtn.dataset.originalText || submitBtn.innerHTML;
                    submitBtn.innerHTML = 'Veuillez patienter...';
                }, 0);
            }
        });
    });
});
