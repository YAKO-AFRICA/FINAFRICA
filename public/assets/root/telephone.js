// Contrôle des champs [data-telephone] (« mobile » ou « tous »). Même règle côté serveur : app/Rules/Telephone.php.
window.Telephone = (function () {
    const regles = {
        mobile: [/^0[157]\d{8}$/, 'Numéro mobile de 10 chiffres commençant par 01, 05 ou 07.'],
        tous: [/^(0[157]|2[157])\d{8}$/, 'Numéro de 10 chiffres commençant par 01, 05, 07, 21, 25 ou 27.'],
    };

    const normaliser = valeur => valeur.replace(/[\s.\-()]+/g, '').replace(/^(?:\+|00)?225(?=\d{10}$)/, '');

    function erreur(champ) {
        const numero = normaliser(champ.value);
        const [forme, message] = regles[champ.dataset.telephone] || regles.tous;
        return numero === '' || forme.test(numero) ? '' : message;
    }

    function controler(champ, afficher) {
        const message = erreur(champ);
        const bloc = champ.closest('.input-group') || champ;
        let aide = bloc.nextElementSibling?.matches('.telephone-erreur') ? bloc.nextElementSibling : null;

        champ.setCustomValidity(message);
        if (message && !afficher) return false;

        champ.classList.toggle('is-invalid', !!message);
        if (message && !aide) {
            aide = document.createElement('div');
            aide.className = 'telephone-erreur text-danger small mb-2';
            bloc.after(aide);
        }
        if (aide) aide.textContent = message;
        return !message;
    }

    const cible = e => e.target.matches?.('[data-telephone]') ? e.target : null;

    document.addEventListener('input', e => {
        const champ = cible(e);
        if (!champ) return;
        const propre = champ.value.replace(/[^\d+\s.\-()]/g, '');
        if (propre !== champ.value) champ.value = propre;
        controler(champ, false);
    });

    // Le message décale la page : pendant un clic, on attend qu'il soit terminé, sinon le bouton visé se dérobe.
    let appui = false;
    document.addEventListener('pointerdown', () => { appui = true; }, true);
    ['pointerup', 'pointercancel'].forEach(t => document.addEventListener(t, () => { appui = false; }, true));

    document.addEventListener('focusout', e => {
        const champ = cible(e);
        if (!champ) return;
        if (!erreur(champ)) champ.value = normaliser(champ.value);
        if (!appui) return controler(champ, true);
        controler(champ, false);
        document.addEventListener('pointerup', () => setTimeout(() => controler(champ, true)), { once: true });
    });

    document.querySelectorAll('[data-telephone]').forEach(champ => {
        champ.type = 'tel';
        champ.maxLength = 20;
        champ.placeholder = '07 00 00 00 00';
        controler(champ, true);
    });

    return { controler, erreur, normaliser };
})();
