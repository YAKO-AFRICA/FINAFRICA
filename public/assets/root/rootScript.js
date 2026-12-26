
function getdureeCalculate() {

 
    const birthdayInput = document.getElementById('Date_naissance');
    const birthday = new Date(birthdayInput.value);

    // Récupérer la date actuelle
    const today = new Date();

    // Calculer l'âge en années
    let age = today.getFullYear() - birthday.getFullYear();


   // calcule de la duree de la garantie
   const dureCalculate = 65 - age;
   const duree = document.querySelector('input[name="duree"]');

   duree.value = dureCalculate;

   

   const numerocompte = document.querySelector('input[name="numerocompte"]');
   // const duree = document.querySelector('input[name="duree"]');
   const agence = document.querySelector('select[name="agence"]');

   

   agence.addEventListener('change', () => {
       document.getElementById('displayAgence').textContent = agence.value;
   });
   duree.addEventListener('input', () => {
       document.getElementById('displayDureePay').textContent = dureCalculate;
   });

   numerocompte.addEventListener('input', () => {
       document.getElementById('displayNumeroCompte').textContent = numerocompte.value;
   });


   return duree.value;

   
}

// Exemple d'utilisation après saisie de la date
document.getElementById('Date_naissance').addEventListener('blur', () => {
   const duree = getdureeCalculate();
   console.log(`La duree est de ${duree} F CFA.`);
});


// comparaison du numero de compte
// Sélection des champs par leur ID
const numerocompte = document.getElementById('numerocompte');
const cNumerocompte = document.getElementById('cNumCompte');
const errorMessage = document.getElementById('error-message');

const validateCompte = () => {
    if (numerocompte.value !== cNumerocompte.value) {
        errorMessage.style.display = 'block';
        cNumerocompte.classList.add('is-invalid'); // Ajoute une bordure rouge (Bootstrap)
    } else {
        errorMessage.style.display = 'none';
        cNumerocompte.classList.remove('is-invalid');
    }
};

// Vérifie la correspondance en temps réel
cNumerocompte.addEventListener('input', validateCompte);
numerocompte.addEventListener('input', validateCompte);






