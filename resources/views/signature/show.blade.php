@extends('layouts.main')

@section('content')
@php($transmis = $dossier->estTransmis())
<link rel="stylesheet" href="{{ asset('assets/root/signature/signature.css') }}">

<div class="sig">
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h4 class="mb-1">Signature et pièces</h4>
        <span class="aide">
            {{ $dossier->produit() }} – {{ $dossier->aUnContrat() ? 'contrat' : 'prêt' }} n° {{ $dossier->id() }} – {{ $dossier->client() }}
        </span>
    </div>
    <a href="{{ $dossier->urlFiche() }}" class="sig-btn"><i class="bx bx-folder-open"></i> Voir le dossier</a>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        @if ($bulletin)
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h5 class="mb-0">Bulletin signé</h5>
                            @if ($session)
                                <span class="aide">
                                    Signé le {{ $session->signe_le->format('d/m/Y à H:i') }},
                                    {{ ['qr' => 'sur le téléphone du client', 'ecran' => 'sur cet écran', 'image' => 'avec une image', 'papier' => 'sur papier'][$session->mode] ?? '' }}
                                </span>
                            @endif
                        </div>
                        <a href="{{ $dossier->urlBulletin() }}" target="_blank" class="sig-btn"><i class="bx bx-link-external"></i> Ouvrir</a>
                    </div>
                    <iframe class="apercu-pdf" src="{{ $dossier->urlBulletin() }}" title="Bulletin signé"></iframe>
                    @if (!$transmis)
                        <button type="button" class="sig-btn danger mt-2" id="recommencer"><i class="bx bx-undo"></i> Annuler la signature et recommencer</button>
                    @endif
                </div>
            </div>
        @elseif (!$transmis)
            <div class="card">
                <div class="card-body">
                    <h5 class="mb-3">Comment le client signe-t-il ?</h5>
                    <div class="modes mb-4" role="radiogroup" aria-label="Mode de signature">
                        @foreach ([
                            'qr' => ['bx-mobile-alt', 'Sur son téléphone', 'Il scanne un QR code'],
                            'ecran' => ['bx-edit-alt', 'Sur cet écran', 'Au doigt, au stylet ou à la souris'],
                            'image' => ['bx-image-add', 'Avec une image', 'Photo de sa signature'],
                            'papier' => ['bx-printer', 'Sur papier', 'Imprimer, signer, scanner'],
                        ] as $mode => [$icone, $titre, $aide])
                            <div class="position-relative">
                                <input type="radio" name="choix-mode" id="mode-{{ $mode }}" value="{{ $mode }}" @checked($mode === 'qr')>
                                <label for="mode-{{ $mode }}"><i class="bx {{ $icone }}"></i><strong>{{ $titre }}</strong><small>{{ $aide }}</small></label>
                            </div>
                        @endforeach
                    </div>

                    <div data-modes="qr">
                        <div id="qr-depart">
                            <p>Le client scanne le code, lit son bulletin, {{ $piece ? 'puis signe au doigt' : "photographie sa pièce d'identité, puis signe au doigt" }}. Cette page se met à jour toute seule.</p>
                            <button type="button" class="sig-btn plein" id="qr-creer">Afficher le QR code</button>
                        </div>
                        <div id="qr-actif" class="qr" hidden>
                            <div id="qr-image"></div>
                            <div>
                                <ol class="suivi" id="qr-suivi">
                                    <li>QR code à scanner</li>
                                    <li>Page ouverte sur le téléphone</li>
                                    <li>Documents signés et reçus</li>
                                </ol>
                                <p class="mb-1 fw-bold" id="qr-statut" aria-live="polite"></p>
                                <p class="aide" id="qr-temps"></p>
                                <button type="button" class="sig-btn" id="qr-regenerer"><i class="bx bx-refresh"></i> Nouveau QR code</button>
                                <button type="button" class="sig-btn danger" id="qr-annuler">Annuler</button>
                            </div>
                        </div>
                    </div>

                    <form id="form-signature" data-modes="ecran image papier" hidden>
                        <p>
                            <a href="{{ $dossier->urlBulletin() }}" target="_blank" class="sig-btn">
                                <span data-modes="ecran image"><i class="bx bx-file"></i> Lire le bulletin avec le client</span>
                                <span data-modes="papier"><i class="bx bx-printer"></i> Imprimer le bulletin</span>
                            </a>
                        </p>

                        <div data-modes="papier" class="mb-3">
                            <label class="depot">
                                <input type="file" id="bulletin-signe" accept=".pdf,.jpg,.jpeg,.png">
                                <i class="bx bx-file"></i>
                                <strong>Bulletin signé et scanné</strong>
                                <span class="nom">Cliquez ou déposez le fichier (PDF, JPG, PNG)</span>
                            </label>
                        </div>

                        @if (!$piece)
                            @include('signature._piece')
                        @endif

                        <div data-modes="image" class="mb-3">
                            <label class="depot">
                                <input type="file" id="image-signature" accept=".jpg,.jpeg,.png">
                                <i class="bx bx-image-add"></i>
                                <strong>Image de la signature</strong>
                                <span class="nom">Sur fond blanc (JPG, PNG)</span>
                            </label>
                        </div>

                        <div data-modes="ecran" class="mb-3">
                            <div class="d-flex justify-content-between align-items-end mb-1">
                                <strong>Signature du client</strong>
                                <button type="button" class="sig-btn danger" id="effacer"><i class="bx bx-eraser"></i> Effacer</button>
                            </div>
                            <canvas id="zone" aria-label="Zone de signature"></canvas>
                        </div>

                        <div data-modes="ecran image" class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" id="accord">
                            <label class="form-check-label" for="accord"><strong>Lu et approuvé.</strong> Le client a lu le bulletin et les conditions générales, et accepte de les signer.</label>
                        </div>

                        <button type="submit" class="sig-btn plein"><i class="bx bx-check"></i> Enregistrer</button>
                    </form>
                </div>
            </div>
        @endif

        @if ($piece || $bulletin)
            <div class="card">
                <div class="card-body">
                    <h5 class="mb-3">Pièce d'identité</h5>
                    @if ($piece)
                        <iframe class="apercu-pdf petit" src="{{ route('document.fichier', $piece->filename) }}" title="Pièce d'identité"></iframe>
                    @endif
                    @if (!$transmis)
                        <details class="mt-2" @if (!$piece) open @endif>
                            <summary>{{ $piece ? 'Remplacer la pièce' : 'Ajouter la pièce' }}</summary>
                            <form id="form-piece" class="mt-3">
                                @include('signature._piece')
                                <button type="submit" class="sig-btn plein"><i class="bx bx-check"></i> Enregistrer la pièce</button>
                            </form>
                        </details>
                    @endif
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="recap">
            <div class="card">
                <div class="card-body">
                    <h5 class="mb-2">Le dossier</h5>
                    <dl>
                        @foreach ($dossier->resume() as $titre => $valeur)
                            <div><dt>{{ $titre }}</dt><dd>{{ $valeur }}</dd></div>
                        @endforeach
                    </dl>
                    <ul class="pieces">
                        @foreach (["Pièce d'identité" => $piece, 'Bulletin signé' => $bulletin] as $titre => $present)
                            <li class="{{ $present ? 'ok' : '' }}">
                                <i class="bx {{ $present ? 'bxs-check-circle' : 'bx-time-five' }}"></i>
                                <span>{{ $titre }}</span><span>{{ $present ? 'Reçu' : 'À fournir' }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if ($transmis)
                        <p class="mb-0">Ce dossier est transmis. Il ne peut plus être modifié.</p>
                    @elseif ($manquantes)
                        <button type="button" class="sig-btn plein w-100" disabled>Transmettre</button>
                        <p class="aide mt-2 mb-0">Il manque : {{ implode(', ', $manquantes) }}.</p>
                    @else
                        <p class="aide">Le dossier est complet. Vérifiez les documents, puis transmettez.</p>
                        <form action="{{ $dossier->urlTransmission() }}" method="post" class="submitForm">
                            @csrf
                            <button type="submit" class="sig-btn plein w-100"><i class="bx bx-send"></i> Transmettre</button>
                        </form>
                    @endif
                </div>
            </div>

            @if (!$transmis || count($facultatifs))
                <div class="card">
                    <div class="card-body">
                        <h5>Documents facultatifs</h5>
                        @foreach ($facultatifs as $doc)
                            <p class="mb-1"><a href="{{ route('document.fichier', $doc->filename) }}" target="_blank">{{ $doc->libelle }}</a> <small class="aide">{{ $doc->saisiele }}</small></p>
                        @endforeach
                        @if (!$transmis)
                            <details>
                                <summary>Ajouter un RIB, une photo ou une autre pièce</summary>
                                <form action="{{ $dossier->aUnContrat() ? route('prod.store.document') : route('prod.storeDocPret') }}" method="post" enctype="multipart/form-data" class="submitForm mt-3">
                                    @csrf
                                    <input type="hidden" name="{{ $dossier->type }}" value="{{ $dossier->id() }}">
                                    @include('signature._facultatifs')
                                    <button type="submit" class="sig-btn">Ajouter</button>
                                </form>
                            </details>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
</div>

<script src="{{ asset('assets/root/signature/signature_pad.umd.min.js') }}"></script>
<script src="{{ asset('assets/root/signature/signature.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const base = @json($dossier->urlSignature());
        const el = id => document.getElementById(id);
        const erreur = e => Swal.fire({ icon: 'error', text: e.message || e });
        let suivi = null;

        // --- Dépôt de fichiers : aperçu et glisser-déposer ---
        document.querySelectorAll('.depot').forEach(depot => {
            const champ = depot.querySelector('input');
            const [icone, nom] = [depot.querySelector('i'), depot.querySelector('.nom')];
            const consigne = nom.textContent;
            let image = null;

            champ.addEventListener('change', () => {
                const fichier = champ.files[0];
                if (image) { URL.revokeObjectURL(image.src); image.remove(); image = null; }
                depot.classList.toggle('rempli', !!fichier);
                nom.textContent = fichier ? fichier.name : consigne;
                icone.hidden = !!fichier && fichier.type.startsWith('image/');
                if (icone.hidden) {
                    image = new Image();
                    image.alt = '';
                    image.src = URL.createObjectURL(fichier);
                    icone.after(image);
                }
                // Photos ou PDF, pas les deux.
                const bloc = depot.closest('[data-bloc-piece]');
                if (fichier && bloc) {
                    const estPdf = champ.dataset.piece === 'pdf';
                    bloc.querySelectorAll('[data-piece]').forEach(autre => {
                        if ((autre.dataset.piece === 'pdf') !== estPdf && autre.files.length) {
                            autre.value = '';
                            autre.dispatchEvent(new Event('change'));
                        }
                    });
                }
            });

            ['dragenter', 'dragover'].forEach(t => depot.addEventListener(t, e => { e.preventDefault(); depot.classList.add('survol'); }));
            ['dragleave', 'drop'].forEach(t => depot.addEventListener(t, () => depot.classList.remove('survol')));
            depot.addEventListener('drop', e => {
                e.preventDefault();
                const fichier = e.dataTransfer.files[0];
                if (!fichier) return;
                const accepte = champ.accept.split(',').some(ext => fichier.name.toLowerCase().endsWith(ext));
                if (!accepte) return erreur('Types acceptés : ' + champ.accept.replaceAll(',', ', ') + '.');
                const liste = new DataTransfer();
                liste.items.add(fichier);
                champ.files = liste.files;
                champ.dispatchEvent(new Event('change'));
            });
        });

        // --- Pièce d'identité (recto et verso, ou un PDF) ---
        async function joindrePiece(donnees, formulaire) {
            const champ = nom => formulaire.querySelector('[data-piece="' + nom + '"]')?.files[0];
            if (champ('pdf')) return donnees.append('piece_pdf', champ('pdf'));
            if (!champ('recto') || !champ('verso')) throw new Error("Ajoutez le recto et le verso de la pièce d'identité.");
            donnees.append('recto', await SignatureOutils.reduirePhoto(champ('recto'), 'recto'));
            donnees.append('verso', await SignatureOutils.reduirePhoto(champ('verso'), 'verso'));
        }

        async function soumettre(formulaire, preparer, url) {
            const bouton = formulaire.querySelector('[type="submit"]');
            const texte = bouton.innerHTML;
            Swal.fire({
                title: 'Enregistrement en cours…', text: 'Merci de patienter, ne fermez pas la page.',
                allowOutsideClick: false, allowEscapeKey: false, showConfirmButton: false, didOpen: () => Swal.showLoading(),
            });
            bouton.disabled = true;
            bouton.textContent = 'Envoi en cours…';
            try {
                await SignatureOutils.envoyer(url, await preparer());
                location.reload();
            } catch (e) {
                erreur(e);
                bouton.disabled = false;
                bouton.innerHTML = texte;
            }
        }

        el('form-piece')?.addEventListener('submit', function (e) {
            e.preventDefault();
            soumettre(this, async () => {
                const donnees = new FormData();
                await joindrePiece(donnees, this);
                return donnees;
            }, base + '/piece');
        });

        el('recommencer')?.addEventListener('click', async () => {
            const choix = await Swal.fire({ icon: 'warning', text: 'Le client devra signer à nouveau. Continuer ?', showCancelButton: true, confirmButtonText: 'Annuler la signature', cancelButtonText: 'Garder' });
            if (choix.isConfirmed) SignatureOutils.envoyer(base + '/recommencer').then(() => location.reload(), erreur);
        });

        if (!el('form-signature')) return;

        // --- Choix du mode ---
        const zone = SignatureOutils.creerZone(el('zone'));
        const modeChoisi = () => document.querySelector('[name="choix-mode"]:checked').value;

        function afficherMode() {
            document.querySelectorAll('[data-modes]').forEach(bloc => {
                bloc.hidden = !bloc.dataset.modes.split(' ').includes(modeChoisi());
            });
            zone.ajuster();
        }

        document.querySelectorAll('[name="choix-mode"]').forEach(r => r.addEventListener('change', afficherMode));
        afficherMode();
        el('effacer').onclick = () => zone.clear();

        el('form-signature').addEventListener('submit', function (e) {
            e.preventDefault();
            soumettre(this, async () => {
                const mode = modeChoisi();
                const donnees = new FormData();
                donnees.append('mode', mode);

                if (mode === 'papier') {
                    if (!el('bulletin-signe').files[0]) throw new Error('Joignez le bulletin signé.');
                    donnees.append('bulletin_signe', el('bulletin-signe').files[0]);
                } else {
                    if (mode === 'ecran') {
                        if (zone.isEmpty()) throw new Error('Le client doit signer dans le cadre.');
                        donnees.append('signature', await SignatureOutils.enFichier(el('zone'), 'image/png', 'signature.png'));
                    } else {
                        if (!el('image-signature').files[0]) throw new Error("Joignez l'image de la signature.");
                        donnees.append('signature', await SignatureOutils.reduirePhoto(el('image-signature').files[0], 'signature'));
                    }
                    if (!el('accord').checked) throw new Error('Cochez « Lu et approuvé ».');
                    donnees.append('accord', '1');
                }

                if (this.querySelector('[data-piece]')) await joindrePiece(donnees, this);
                return donnees;
            }, base + '/signer');
        });

        // --- QR code ---
        const textes = {
            en_attente: 'En attente du client…',
            ouvert: 'Le client a ouvert la page. Signature en cours…',
            expire: 'Ce QR code a expiré. Créez-en un nouveau.',
            annule: 'Ce QR code est annulé. Créez-en un nouveau.',
        };

        const rang = { en_attente: 0, ouvert: 1, signe: 3 };
        let compteur = null;

        function afficherStatut(statut) {
            el('qr-statut').textContent = textes[statut] || '';
            if (!(statut in rang)) return el('qr-temps').textContent = '';
            [...el('qr-suivi').children].forEach((li, i) => {
                li.className = i < rang[statut] ? 'fait' : (i === rang[statut] ? 'actif' : '');
            });
        }

        function decompter(minutes) {
            const fin = Date.now() + minutes * 60000;
            clearInterval(compteur);
            const afficher = () => {
                const s = Math.max(0, Math.round((fin - Date.now()) / 1000));
                el('qr-temps').textContent = 'Valable encore ' + Math.floor(s / 60) + ' min ' + String(s % 60).padStart(2, '0') + ' s';
            };
            afficher();
            compteur = setInterval(afficher, 1000);
        }

        function arreterSuivi() {
            clearInterval(compteur);
            clearTimeout(suivi);
            suivi = null;
        }

        function suivre(session) {
            suivi = setTimeout(async () => {
                let statut = null;
                try {
                    const reponse = await fetch(base + '/statut/' + session, { headers: { 'Accept': 'application/json' } });
                    if (reponse.status === 401) return el('qr-statut').textContent = 'Votre session a expiré. Reconnectez-vous.';
                    if (reponse.ok) statut = (await reponse.json()).statut;
                } catch (e) { /* coupure réseau : on réessaie */ }
                if (suivi === null) return;
                if (statut === 'signe') return location.reload();
                if (statut === 'expire' || statut === 'annule') {
                    arreterSuivi();
                    el('qr-image').innerHTML = '';
                }
                if (statut) afficherStatut(statut);
                if (suivi === null) return;
                suivre(session);
            }, 3000);
        }

        async function creerQr() {
            arreterSuivi();
            try {
                const qr = await SignatureOutils.envoyer(base + '/qr');
                el('qr-image').innerHTML = qr.svg;
                afficherStatut('en_attente');
                decompter(qr.minutes);
                el('qr-depart').hidden = true;
                el('qr-actif').hidden = false;
                suivre(qr.session);
            } catch (e) {
                erreur(e);
            }
        }

        el('qr-creer').onclick = creerQr;
        el('qr-regenerer').onclick = creerQr;
        el('qr-annuler').onclick = () => {
            arreterSuivi();
            SignatureOutils.envoyer(base + '/annuler').then(() => {
                el('qr-actif').hidden = true;
                el('qr-depart').hidden = false;
            }, erreur);
        };
    });
</script>
@endsection
