<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Formulaire de souscription assur compte</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>
<body>
    <style>
        input {
            font-size: 20px;
            color: #000;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-size: 12px;
        }

        body {
            font-family: Arial, sans-serif;
            padding-left: 35px;
            padding-right: 35px;
            padding-top: 30px;
            padding-bottom: 30px;
        }

        .chechbox {
            border: 1px solid black;
            color: #fff;
            max-width: 3px !important;
            max-height: 3px !important;
            font-size: 9px;
            margin-right: 5px;
        }
        .underline {
            text-decoration: underline;
        }
    </style>

    @php
        $productGaranti = App\Models\ProduitGarantie::where('CodeProduit',$contrat->codeproduit)->get();
    @endphp

    <div class="a4-container">
        <section>
            <div class="container1_1 row" style="width: 100%; align-items: center">
        
                <div style="width: 25%; float: left; justify-content: start">
                    <img src="data:image/jpg;base64,{{ base64_encode(file_get_contents(public_path('root/images/logo.png'))) }}" alt="Logo" style="width: 100px">
                </div>
                <div style="width: 50%; float: center; margin-left: 170px; border: 1px solid black; padding: 5px">
                    <center>
                        <h2>BULLETIN D'ADHESION ASSURCOMPTE</h2>
                    </center>
                </div>
                <div style="width: 25%; float: right; margin-top: -20px; margin-right: -50px;">
                    <img src="data:image/jpeg;base64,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" alt="Logo" style="width: 100px">
                </div>
            </div>
        </section>
        
        <section style="margin-top: 50px">
            <div class="container1_1 row underline" style="width: 100%; align-items: center;">
                <h3>CONDITIONS PARTICULIERES CONVENTION N° 000-000</h3>
            </div>
        </section>

        <div style="width: 100%; margin-top: 30px">
            <div class="col" style="width: 50%; float: left">@if ($contrat->estAdf())&nbsp;@else Agence : {{ $contrat->agence ?? '.................' }}@endif</div>
            <div class="col" style="width: 50%; float: right; text-align: right; margin-right: 0px">Bulletin N° : {{ $contrat->numBullettin ?? '' }}</div>
        </div>

        <section style="margin-top: 20px; padding-bottom: 20px; border: 1px solid #ccc; ">
            <div class="container-fluid" style="margin-left: -10px; ">
                <div class="aderent" style="border: 1px solid #ccc; background-color: #747171; height: 18px; margin-left: 10px">
                    <h4 style="color: #fff; font-size: 13px; ">ADHERENT :</h4>
                </div>
    
                <div class="content1" style="margin-top: 10px; padding: 5px; margin-left: 10px">

                    <div class="identite" style="width: 100%">
                        <div class="civilite" style="float: left; width: 49%">
                            <label for="civilite"><strong>Genre :</strong> {{ $contrat->adherent->civilite ?? '' }}</label>
                        </div>
    
                        <div class="telephone" style="float: right; width: 49%">
                            <div class="telephone">
                                <label for="telephone"><strong>Situation Matrimoniale :</strong> 
                                    <span>
                                        <span>Céliba <span class="chechbox">aa</span></span>
                                        <span>Marié (e) <span class="chechbox">aa</span></span>
                                        <span>Veuve <span class="chechbox">aa</span></span>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="identite" style="width: 100%; margin-top: 25px">
                        <div class="nom" style="float: left; width: 49%">
                            <label for="nom"><strong>Nom :</strong> {{{ $contrat->adherent->nom ?? ''}}}</label>
                        </div>
    
                        <div class="prenom" style="float: right; width: 49%;">
                            <label for="prenom"><strong>Prénom :</strong> {{ $contrat->adherent->prenom ?? '' }}</label>
                        </div>
                    </div>
                    

                    <div class="identite" style="margin-top: 25px;">
    
                        <div class="bithday" style="float: left; width: 49%;">
                            <label for="bithday"><strong>Date de naissance :</strong>{{{ $contrat->adherent->datenaissance ?? ''}}}</label>
                        </div>

                        <div class="lieunaissance" style="float: right; width: 49%;">
                            <label for="lieunaissance"><strong>lieu de naissance :</strong> {{ $contrat->adherent->lieunaissance ?? '' }}</label>
                        </div>
    
                    </div>
                    <div class="identite" style="margin-top: 25px">
                        <div class="domicile" style="float: left ;width: 49%">
                            <label for="domicile"><strong>Domicile :</strong> {{ $contrat->adherent->lieuresidence ?? '' }}</label>
                        </div>
                        <div class="postal" style="float: right; width: 49%">
                            <div class="postal">
                                <label for="postal"><strong>Boite Postale :</strong> ------------</label>
                            </div>
                        </div>
                    </div>
                    <div class="identite" style="margin-top: 25px">
                        <div class="profession" style="float: left ;width: 49%">
                            <label for="profession"><strong>Profession :</strong> {{ $contrat->adherent->profession ?? '' }}</label>
                        </div>
                        <div class="employeur" style="float: right; width: 49%">
                            <div class="employeur">
                                <label for="employeur"><strong>Employeur :</strong> <span>{{ $contrat->adherent->employeur ?? '' }}</span></label>
                            </div>
                        </div>
                    </div>
                    <div class="identite" style="margin-top: 25px">
                        <div class="numeropiece" style="float: left ;width: 49%">
                            <label for="numeropiece"><strong>CNI/Passport/Attestation d'identité :</strong> {{ $contrat->adherent->numeropiece ?? '' }}</label>
                        </div>
                        <div class="telephone" style="float: right; width: 49%">
                            <div class="telephone">
                                <label for="telephone"><strong>Téléphone / Cell :</strong> <span>{{ $contrat->adherent->telephone ?: $contrat->adherent->mobile }}</span></label>
                            </div>
                        </div>
                    </div>
                </div>
    
            </div>
        </section>


        @php $supplementaires = $contrat->assuresSupplementaires(); @endphp
        @if ($supplementaires->isNotEmpty())
        <fieldset style="border: 1px solid #ccc; padding: 1rem; margin-top: 30px">
            <legend class="float-none w-auto px-2" style="float: none; width: auto; font-size: 0.875rem; border: 1px solid #ccc; padding: 5px; background-color: #747171; color: #fff">
                <small>AUTRES ASSURES</small>
            </legend>
            <table style="width: 100%; margin-top: 15px; border-collapse: collapse">
                <tr>
                    @foreach (['Nom', 'Prénoms', 'Date de naissance', 'Lien de parenté'] as $titre)
                        <td style="border: 1px solid #ccc; padding: 3px"><strong>{{ $titre }}</strong></td>
                    @endforeach
                </tr>
                @foreach ($supplementaires as $assure)
                    <tr>
                        <td style="border: 1px solid #ccc; padding: 3px">{{ $assure->nom }}</td>
                        <td style="border: 1px solid #ccc; padding: 3px">{{ $assure->prenom }}</td>
                        <td style="border: 1px solid #ccc; padding: 3px">{{ $assure->datenaissance ? \Carbon\Carbon::parse($assure->datenaissance)->format('d/m/Y') : '' }}</td>
                        <td style="border: 1px solid #ccc; padding: 3px">{{ $assure->filiation }}</td>
                    </tr>
                @endforeach
            </table>
        </fieldset>
        @endif

        <fieldset class="" style="border: 1px solid #ccc; padding: 1rem; margin-top: 30px">
            <legend class="float-none w-auto px-2" style="float: none; width: auto; font-size: 0.875rem; border: 1px solid #ccc; padding: 5px; background-color: #747171; color: #fff">
                <small>GARANTIES SOUSCRITES ET PRIMES D'ASSURANCE</small>
            </legend>

            <div class="garantie " style="margin-top: 20px">
                <strong class="underline">
                    Garanties
                </strong>

                <div style="margin-left: 65px; margin-top: -10px">
                    @foreach ($productGaranti as $item)
                        <span>{{ $item->MonLibelle }}</span>
                    @endforeach
                </div>
            </div>
            <div class="prime " style="margin-top: 10px">
                <div>
                    <strong class="underline">
                        Prime annuelle d'assurance :
                    </strong>
                </div>
                <div style="margin-left: 170px; margin-top: -28px">
                    {{ number_format($contrat->prime, 2, ',', ' ') }} <span>F CFA</span> <span>({{ nombreEnLettre($contrat->prime) }} Franc cfa) </span>
                </div>
                <div style="margin-top: 15px">
                    Cette prime sera prélevée annuellement sur le compte d'épargne du client à raison de  
                    <span class="underline">{{ number_format($contrat->prime, 2, ',', ' ') }}FCFA par an</span>
                </div>
            </div>

            @unless ($contrat->estAdf())
            <div style="margin-top: 20px">
                <strong style="margin-right: 10px">N° du compte de prélèvement</strong>  

                
                <div style="width: 100%; margin-top: -8px; margin-left: 200px; margin-bottom: 30px">
                    <div style="width : 20%; float: left; justify-content: space-between">
                        <div class="underline">{{ $contrat->codeguichet ?? "-----------------------"}}</div>
                        <div>(Code guichet)</div>
                    </div>
                    <div style="width : 60%">
                        <div style="float: left; width: 60%; justify-content: space-between">
                            <div class="underline">{{ $contrat->numerocompte ?? "----------------------------------------"}}</div>
                            <div >(N° Compte)</div>
                        </div>
                        <div style="width : 30%; float: right; margin-right: -80px">
                            <div class="underline">{{ $contrat->rib ?? "----------------------"}}</div>
                            <div>(Clé RIB)</div>
                        </div>
                    </div>
                    
                </div>
            </div>
            @endunless

        </fieldset>


        <fieldset class="" style="border: 1px solid #ccc; padding: 1rem; margin-top: 30px">
            <legend class="float-none w-auto px-2" style="float: none; width: auto; font-size: 0.875rem; border: 1px solid #ccc; padding: 5px; background-color: #747171; color: #fff">
                <small >INFORMATIONS GENERALES DU CLIENT</small>
            </legend>
        
            <div style="margin-top: 20px">
                Après avoir pris connaissance  du résumé des conditions générales de <strong>ASSUR COMPTE</strong> au verso de la présente, <br>
                je déclare adhérer à ce contrat suivant les caractéristiques indiquées ci-dessus. <br>
                Je déclare avoir reçu un exemplaire du présent document résumant les conditions générales du contrat ASSUR COMPTE.
            </div>
        </fieldset>

        <section>
            <div class="fait" style="width: 100%; margin-top: 10px">

                <label for="fait">Fait à : ......................................................................le...........................................................................</label>

            </div>
        </section>

        <section style="margin-top: 30px">
            <div class="identiteee row" style="width: 100%">
                <div class="col-4" style="width: 30%; float: left;  justify-content: center">

                    <div class="nom">
                        <label for="nom"><strong class="underline">L'ADHERENT </strong></label> <br>
                        <span>(signature précédée de la mention <br>
                        "Lu et Approuvé")</span>
                        @if (!empty($signature))
                            <br><strong>Lu et approuvé</strong><br>
                            <img src="{{ $signature }}" alt="Signature" style="max-width: 170px; max-height: 70px"><br>
                            <span>Signé le {{ $signeLe }}</span>
                        @endif
                    </div>

                </div>

                <div class="col-4"  style="margin-left: 280px;float: center;">

                    <div class="nom">

                        <label for="nom"><strong class="underline">POUR FINAFRICA </strong></label>

                    </div>

                </div>
                <div class="col-4"  style="width: 30%; float: right;">

                    <div class="sign-yako">

                        <strong class="underline">POUR L'ASSUREUR</strong>
                        <div>
                            <img src="data:image/jpg;base64,{{ base64_encode(file_get_contents(public_path('root/images/Signature_Dta.jpg'))) }}" alt="Logo" style="width: 200px">
                        </div>
                    </div>

                </div>
            </div>
        </section>

       

    </div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.min.js" integrity="sha384-0pUGZvbkm6XF6gxjEnlmuGrJXVbNuzT9qBBavbLwCsOGabYfZo0T0to5eqruptLy" crossorigin="anonymous"></script>
</body>



</html>

