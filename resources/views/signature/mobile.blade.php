<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Signer mon bulletin</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, Arial, sans-serif; background: #f3f5f4; color: #222; }
        header { background: #076633; color: #fff; padding: 16px; text-align: center; font-size: 1.15rem; font-weight: 600; }
        main { max-width: 560px; margin: 0 auto; padding: 16px; }
        section { background: #fff; border-radius: 12px; padding: 16px; margin-bottom: 16px; }
        h2 { font-size: 1.05rem; margin: 0 0 12px; }
        dl { margin: 0 0 16px; display: grid; grid-template-columns: auto 1fr; gap: 6px 16px; }
        dt { color: #666; } dd { margin: 0; text-align: right; font-weight: 600; }
        .btn { display: block; width: 100%; padding: 14px; border-radius: 10px; border: 1px solid #076633; background: #fff; color: #076633; font-size: 1rem; text-align: center; text-decoration: none; }
        .btn-plein { background: #076633; color: #fff; font-weight: 600; }
        .btn:disabled { opacity: .6; }
        .effacer { background: none; border: 0; color: #076633; padding: 10px 0; font-size: 1rem; }
        canvas { width: 100%; height: 220px; border: 2px dashed #9ab5a6; border-radius: 10px; touch-action: none; display: block; }
        .accord { display: flex; gap: 12px; align-items: flex-start; }
        .accord input { width: 24px; height: 24px; flex: none; }
        .photo { display: block; border: 2px dashed #9ab5a6; border-radius: 10px; padding: 18px; text-align: center; margin-bottom: 12px; }
        .photo input { position: absolute; opacity: 0; width: 1px; height: 1px; }
        .photo:focus-within { outline: 3px solid #f0a500; }
        .photo img { display: block; max-width: 100%; max-height: 180px; margin: 10px auto 0; }
        #erreur { background: #fde8e8; color: #9b1c1c; padding: 14px; border-radius: 10px; margin-bottom: 16px; }
        [hidden] { display: none !important; }
    </style>
</head>
<body>
    <header>Signer mon bulletin</header>

    <main id="fin" hidden>
        <section style="text-align:center">
            <h2>Merci, votre signature est enregistrée.</h2>
            <p>Vous pouvez fermer cette page. Votre conseiller poursuit votre dossier.</p>
        </section>
    </main>

    <main id="etapes">
        <section>
            <h2>1. Vérifiez votre dossier</h2>
            <dl>
                @foreach ($dossier->resume() as $nom => $valeur)
                    <dt>{{ $nom }}</dt>
                    <dd>{{ $valeur }}</dd>
                @endforeach
            </dl>
            <a class="btn" href="{{ route('signature.mobile.bulletin', $jeton, false) }}" target="_blank">Lire le bulletin</a>
        </section>

        <section>
            <h2>2. {{ $pieceRequise ? "Photographiez votre pièce d'identité" : "Pièce d'identité déjà reçue" }}</h2>
            @if ($pieceRequise)
                @foreach (['recto' => 'Recto (face avant)', 'verso' => 'Verso (face arrière)'] as $face => $titre)
                    <label class="photo">
                        <span>{{ $titre }}</span>
                        <input type="file" id="{{ $face }}" accept="image/*">
                        <img alt="" hidden>
                    </label>
                @endforeach
            @endif
        </section>

        <section>
            <h2>3. Signez avec le doigt</h2>
            <canvas id="zone" aria-label="Zone de signature"></canvas>
            <button type="button" class="effacer" id="effacer">Effacer et recommencer</button>
            <label class="accord">
                <input type="checkbox" id="accord">
                <span><strong>Lu et approuvé.</strong> J'ai lu le bulletin et les conditions générales, et j'accepte de les signer.</span>
            </label>
        </section>

        <div id="erreur" role="alert" hidden></div>
        <button type="button" class="btn btn-plein" id="envoyer">Envoyer</button>
    </main>

    <script src="{{ asset('assets/root/signature/signature_pad.umd.min.js') }}"></script>
    <script src="{{ asset('assets/root/signature/signature.js') }}"></script>
    <script>
        (function () {
            const el = id => document.getElementById(id);
            const zone = SignatureOutils.creerZone(el('zone'));
            const pieceRequise = @json($pieceRequise);
            const photos = {};

            function erreur(message) {
                el('erreur').textContent = message;
                el('erreur').hidden = !message;
            }

            el('effacer').onclick = () => zone.clear();

            ['recto', 'verso'].forEach(face => {
                if (!el(face)) return;
                el(face).onchange = async e => {
                    const fichier = e.target.files[0];
                    if (!fichier) return;
                    erreur('');
                    delete photos[face];
                    const apercu = e.target.parentElement.querySelector('img');
                    apercu.hidden = true;
                    try {
                        photos[face] = await SignatureOutils.reduirePhoto(fichier, face);
                        apercu.src = URL.createObjectURL(photos[face]);
                        apercu.hidden = false;
                    } catch (err) {
                        erreur(err.message);
                    }
                };
            });

            el('envoyer').onclick = async () => {
                if (pieceRequise && !(photos.recto && photos.verso)) return erreur("Ajoutez le recto et le verso de votre pièce d'identité.");
                if (zone.isEmpty()) return erreur('Signez dans le cadre.');
                if (!el('accord').checked) return erreur('Cochez « Lu et approuvé ».');

                erreur('');
                el('envoyer').disabled = true;
                el('envoyer').textContent = 'Envoi en cours…';

                try {
                    const donnees = new FormData();
                    donnees.append('accord', '1');
                    donnees.append('signature', await SignatureOutils.enFichier(el('zone'), 'image/png', 'signature.png'));
                    if (pieceRequise) {
                        donnees.append('recto', photos.recto);
                        donnees.append('verso', photos.verso);
                    }
                    await SignatureOutils.envoyer(@json(route('signature.mobile.signer', $jeton, false)), donnees);
                    el('etapes').hidden = true;
                    el('fin').hidden = false;
                    window.scrollTo(0, 0);
                } catch (err) {
                    erreur(err.message);
                    el('envoyer').disabled = false;
                    el('envoyer').textContent = 'Envoyer';
                }
            };
        })();
    </script>
</body>
</html>
