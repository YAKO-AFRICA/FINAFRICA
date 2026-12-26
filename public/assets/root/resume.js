/**
 * Fiche résumé des souscriptions (Assur Compte et prêt).
 *  - data-resume="champ" : affiche la valeur du champ du formulaire ; data-format="fcfa" pour un montant.
 *  - data-resume-lignes="#tableau" : recopie les lignes d'un tableau, sans la colonne Action.
 *  - data-retour="2" : revient de 2 étapes en arrière.
 */
document.addEventListener('DOMContentLoaded', function () {
    const cibles = document.querySelectorAll('[data-resume]');
    const tableaux = document.querySelectorAll('[data-resume-lignes]');
    if (!cibles.length) return;

    const formulaire = cibles[0].closest('form');

    const libelle = champ => (champ.labels[0] || champ.closest('.form-check')?.querySelector('label'))?.textContent.trim() || champ.value;

    function valeur(nom) {
        const champs = [...formulaire.querySelectorAll('[name="' + nom + '"]')];
        const champ = champs[0];
        if (!champ) return '';
        if (champ.type === 'radio' || champ.type === 'checkbox') return champs.filter(c => c.checked).map(libelle).join(', ');
        if (champ.tagName === 'SELECT') return champ.value ? champ.selectedOptions[0].textContent.trim() : '';
        if (champ.type === 'date') return champ.value.split('-').reverse().join('/');
        return champ.value.trim();
    }

    function actualiser() {
        cibles.forEach(cible => {
            let texte = valeur(cible.dataset.resume);
            if (texte && cible.dataset.format === 'fcfa' && !isNaN(texte)) texte = Math.round(texte).toLocaleString('fr-FR') + ' FCFA';
            cible.textContent = texte || '—';
            cible.classList.toggle('text-danger', texte === 'Oui' && 'alerte' in cible.dataset);
        });

        tableaux.forEach(corps => {
            const lignes = [...document.querySelectorAll(corps.dataset.resumeLignes + ' tbody tr')].map(ligne => {
                const copie = ligne.cloneNode(true);
                copie.removeAttribute('id');
                copie.lastElementChild?.remove();
                [...copie.cells].forEach(cellule => {
                    const texte = cellule.textContent.trim();
                    if (/^\d{4}-\d{2}-\d{2}$/.test(texte)) cellule.textContent = texte.split('-').reverse().join('/');
                    if (/^\d{5,7}$/.test(texte)) cellule.textContent = Number(texte).toLocaleString('fr-FR') + ' FCFA';
                    if (!texte) cellule.textContent = '—';
                });
                return copie;
            });
            corps.replaceChildren(...lignes);
            corps.closest('[data-resume-bloc]')?.classList.toggle('d-none', !lignes.length);
        });
    }

    formulaire.addEventListener('input', actualiser);
    formulaire.addEventListener('change', actualiser);
    // Les listes enrichies et les fenêtres n'émettent pas toujours « change » : on relit après chaque clic.
    document.addEventListener('click', () => setTimeout(actualiser));

    document.querySelectorAll('[data-retour]').forEach(bouton => bouton.addEventListener('click', () => {
        for (let i = 0; i < Number(bouton.dataset.retour); i++) {
            (formulaire.querySelector('.bs-stepper-pane.active .btn-previous-form') || document.getElementById('prevBtn')).click();
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }));

    actualiser();
});
