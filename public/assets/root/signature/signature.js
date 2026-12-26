// Outils communs à la page du commercial et à la page mobile du client.
window.SignatureOutils = (function () {
    // Zone de signature nette sur tous les écrans, conservée si la fenêtre change de taille.
    function creerZone(canvas) {
        const zone = new SignaturePad(canvas, { backgroundColor: 'rgb(255,255,255)', minWidth: 1, maxWidth: 3 });
        let largeur = 0;

        function ajuster() {
            if (!canvas.offsetWidth || canvas.offsetWidth === largeur) return;
            const traits = zone.toData();
            const echelle = largeur ? canvas.offsetWidth / largeur : 1;
            const ratio = Math.max(window.devicePixelRatio || 1, 1);
            largeur = canvas.offsetWidth;
            canvas.width = canvas.offsetWidth * ratio;
            canvas.height = canvas.offsetHeight * ratio;
            canvas.getContext('2d').scale(ratio, ratio);
            zone.clear();
            traits.forEach(t => t.points.forEach(p => { p.x *= echelle; p.y *= echelle; }));
            zone.fromData(traits);
        }

        window.addEventListener('resize', ajuster);
        ajuster();
        zone.ajuster = ajuster;
        return zone;
    }

    function enFichier(canvas, type, nom) {
        return new Promise((ok, ko) => canvas.toBlob(b => b ? ok(new File([b], nom, { type: type })) : ko(new Error('Image illisible.')), type, 0.85));
    }

    // Réduit une photo avant l'envoi et la remet dans le bon sens.
    function reduirePhoto(fichier, nom) {
        return new Promise((ok, ko) => {
            const url = URL.createObjectURL(fichier);
            const image = new Image();
            image.onload = () => {
                const ratio = Math.min(1, 1600 / Math.max(image.naturalWidth, image.naturalHeight));
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(image.naturalWidth * ratio);
                canvas.height = Math.round(image.naturalHeight * ratio);
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(image, 0, 0, canvas.width, canvas.height);
                URL.revokeObjectURL(url);
                enFichier(canvas, 'image/jpeg', nom + '.jpg').then(ok, ko);
            };
            image.onerror = () => {
                URL.revokeObjectURL(url);
                ko(new Error('Cette photo ne peut pas être lue. Utilisez une image JPG ou PNG.'));
            };
            image.src = url;
        });
    }

    async function envoyer(url, donnees) {
        let reponse;
        try {
            reponse = await fetch(url, {
                method: 'POST',
                body: donnees || new FormData(),
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
            });
        } catch (e) {
            throw new Error('Connexion impossible. Vérifiez votre réseau, puis réessayez.');
        }
        const corps = await reponse.json().catch(() => ({}));
        if (!reponse.ok) {
            const premiere = corps.errors ? Object.values(corps.errors)[0][0] : null;
            const parStatut = {
                413: 'Les fichiers sont trop lourds.',
                419: 'La page a expiré. Actualisez-la, puis réessayez.',
                429: 'Trop de tentatives. Attendez une minute.',
            };
            throw new Error(premiere || parStatut[reponse.status] || (reponse.status < 500 && corps.message) || 'Une erreur est survenue. Réessayez.');
        }
        return corps;
    }

    return { creerZone, enFichier, reduirePhoto, envoyer };
})();
