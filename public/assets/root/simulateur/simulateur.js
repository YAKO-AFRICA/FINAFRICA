{/* <script> */}
document.getElementById("loanSimulatorForm").addEventListener("submit", function(event) {
    event.preventDefault();

    // Récupérer la date de naissance saisie par l'utilisateur
    const birthdayInput = document.getElementById('birthday');
    const birthday = new Date(birthdayInput.value);
    const dateNaissance = `${birthday.getDate()}-${birthday.getMonth() + 1}-${birthday.getFullYear()}`;
    // Récupérer la date actuelle
    const today = new Date();
    // Calculer l'âge en années
    let age = today.getFullYear() - birthday.getFullYear();


    // Vérifier si l'anniversaire de cette année est déjà passé
    const currentMonth = today.getMonth();
    const currentDay = today.getDate();
    const birthMonth = birthday.getMonth();
    const birthDayy = birthday.getDate();

    if (currentMonth < birthMonth || (currentMonth === birthMonth && currentDay < birthDayy)) {
        age--;
    }

    console.log(age)

    
    // Récupération des données du formulaire
    // const age = parseInt(document.getElementById("age").value);
    const duree = parseInt(document.getElementById("loanDuration").value);
    const montant = parseFloat(document.getElementById("loanMontant").value);
    const genre = document.getElementById("genre").value;


    if (montant > 30000000) {
        // document.getElementById("resultat").innerText = "Veuillez contacter Yako Africa.";
        const resultat = document.getElementById("resultat");
        resultat.style.padding = "20px";
        resultat.style.color = "red";
        resultat.style.fontWeight = "bold";
        resultat.style.backgroundColor = "pink";
        resultat.style.textAlign = "center";
        resultat.style.fontSize = "20px";
        resultat.innerText = "Veuillez contacter YAKO AFRICA pour les montant superieure à 3000000.";
        setTimeout(() => {
            window.location.reload();
        }, 5000);
        return;
    }

    // Validation des âges non pris en charge
    if (age < 18) {
        // document.getElementById("resultat").innerText = "Veuillez contacter Yako Africa.";
        const resultat = document.getElementById("resultat");
        resultat.style.padding = "20px";
        resultat.style.color = "red";
        resultat.style.fontWeight = "bold";
        resultat.style.backgroundColor = "pink";
        resultat.style.textAlign = "center";
        resultat.style.fontSize = "20px";
        resultat.innerText = "Veuillez contacter la YAKO AFRICA L'age de l'emprunteur doit être superieur à 18.";
        setTimeout(() => {
            window.location.reload();
        }, 2000);
        return;
    }
    if (age > 61) {
        // document.getElementById("resultat").innerText = "Veuillez contacter Yako Africa.";
        const resultat = document.getElementById("resultat");
        resultat.style.padding = "20px";
        resultat.style.color = "red";
        resultat.style.fontWeight = "bold";
        resultat.style.backgroundColor = "pink";
        resultat.style.textAlign = "center";
        resultat.style.fontSize = "20px";
        resultat.innerText = "Veuillez contacter la YAKO AFRICA L'age de l'emprunteur doit être inferieur à 61.";
        setTimeout(() => {
            window.location.reload();
        }, 2000);
        return;
    }

    if (duree > 36) {
        // document.getElementById("resultat").innerText = "Veuillez contacter Yako Africa.";
        const resultat = document.getElementById("resultat");
        resultat.style.padding = "20px";
        resultat.style.color = "red";
        resultat.style.fontWeight = "bold";
        resultat.style.backgroundColor = "pink";
        resultat.style.textAlign = "center";
        resultat.style.fontSize = "20px";
        resultat.innerText = "Veuillez contacter la YAKO AFRICA la durée de l'emprunt ne doit pas depasser 36 mois.";
        setTimeout(() => {
            window.location.reload();
        }, 2000);
       
        return;
    }



    // calculte de prime obseque yako aboseque optionnelle
    
    const primeObseque = 5000;

    const disableYako = document.getElementById('disableYako').checked; // si yako es cochér alors yako guarantee sera 0
    const yakoGuaranteeAmount = primeObseque;
    const yakoGuarantee = disableYako ? 0 : yakoGuaranteeAmount;
    document.getElementById('primeObseque').innerText = yakoGuarantee.toFixed(2); // resultat mise a jour dans id selectionné

    if (disableYako) {
        document.getElementById('primeObsequeCard').style.display = "none";
    }else{
        document.getElementById('primeObsequeCard').style.display = "block";
    }

    let tauxPrime = 0;

    if (duree >= 1 && duree <= 24) {
        tauxPrime = 0.005; // 0.5%
    } else if (duree >= 25 && duree <= 36) {
        tauxPrime = 0.008; // 0.8%
    } else if (duree >= 37 && duree <= 48) {
        tauxPrime = 0.01; // 1%
    } else if (duree >= 49 && duree <= 60) {
        tauxPrime = 0.013; // 1.3%
    } else {
        tauxPrime = 0;
    }

    



    // Calcul de la prime emprunteur = garantie deces
    const primeEmprunteur = tauxPrime * montant;

    // Calcul de la prime
    const prime = primeEmprunteur;

    // prime de risque 
    const primeDeRisk = tauxPrime * montant;

    console.log("prime de risque ",primeDeRisk);
    document.getElementById('primeDeRisk').innerText = primeDeRisk.toLocaleString('fr-FR', {style: 'currency', currency: 'XOF'});
    
    // Résultat final
    
    const primeFinal = prime + yakoGuarantee + primeDeRisk;

    if (primeFinal  > 1) {
         swal.fire({
            title: 'Simulation effectuer avec success',
            icon: 'success',
            timer: 2000,
            showConfirmButton: false,
            position: 'top-end',
            toast: true,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', swal.stopTimer)
                toast.addEventListener('mouseleave', swal.resumeTimer)
            }

        })
        document.getElementById("btnStartLoan").classList.remove("disabled");
    }


    // document.getElementById('prime').innerText = prime.toLocaleString('fr-FR', {style: 'currency', currency: 'XOF'});
    document.getElementById('primeEmprunteur').innerText = primeEmprunteur.toLocaleString('fr-FR', {style: 'currency', currency: 'XOF'});
    
    document.getElementById('totalPremium').innerText = primeFinal.toLocaleString('fr-FR', {style: 'currency', currency: 'XOF'});


    // recuperation des data

    const data = {
        dateNaissance: dateNaissance,
        age: age,
        duree: duree,
        montant: montant,
        genre: genre,
        tauxPrime: tauxPrime,
        primeDeRisk: primeDeRisk,
        primeEmprunteur: primeEmprunteur,
        prime: prime,
        primeFinal: primeFinal,
        yakoGuarantee: yakoGuarantee,
        primeObseque: yakoGuarantee,
    };

    console.log("Data to store:",data);


    fetch('/epret/store-simulation', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
        },
        body: JSON.stringify(data),
    })
    .then(response => response.json()
    .then(data => ({ status: response.status, body: data })))
    .then(result => {
        console.log('Server response:', result);
        if (result.status === 200) {
            
   
            console.log('Simulation data stored successfully');
        } else {
            console.error('Erreur de la sauvegarde des données de simulation', result);
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });


    // Affichage des données dans la console
    for (const key in data) {
        console.log(`${key}: ${data[key]}`);
    }
});

   