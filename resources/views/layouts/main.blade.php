<!doctype html>
<html lang="fr">

<head>
	<!-- Required meta tags -->
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
        
	<!--favicon-->
	<link rel="icon" href="{{ asset('root/images/logo-icon.png')}}" type="image/png"/>
	<!--plugins-->
    <link href="{{ asset('assets/plugins/datatable/css/dataTables.bootstrap5.min.css') }}" rel="stylesheet" />
	<link href="{{ asset('assets/plugins/perfect-scrollbar/css/perfect-scrollbar.css')}}" rel="stylesheet" />
	<link href="{{ asset('assets/plugins/metismenu/css/metisMenu.min.css')}}" rel="stylesheet"/>
    <link href="{{ asset('https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css')}}" rel="stylesheet" />
    <link href="{{ asset('assets/plugins/datatable/css/dataTables.bootstrap5.min.css')}}" rel="stylesheet" />
	<!-- loader-->
    <link href="{{ asset('assets/plugins/bs-stepper/css/bs-stepper.css')}}" rel="stylesheet" />
    
    {{-- <!-- loader-->
	<link href="assets/css/pace.min.css" rel="stylesheet" />
	<script src="assets/js/pace.min.js"></script> --}}
    {{-- <link href="{{ mix('css/app.css') }}" rel="stylesheet"> --}}

	<!-- Bootstrap CSS -->
	<link href="{{ asset('assets/css/bootstrap.min.css')}}" rel="stylesheet">
	<link href="{{ asset('assets/css/custom.css')}}?v={{ filemtime(public_path('assets/css/custom.css')) }}" rel="stylesheet">
	<link href="{{ asset('assets/css/bootstrap-extended.css')}}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
	<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
	<link href="{{ asset('assets/css/app.css')}}" rel="stylesheet">
	{{-- <link href="{{ asset('assets/css/main.css')}}" rel="stylesheet"> --}}
	<link href="{{ asset('assets/css/style.css')}}" rel="stylesheet">
	<link href="{{ asset('assets/css/icons.css')}}" rel="stylesheet">

    {{-- @vite(['resources/sass/app.scss', 'resources/js/app.js']) --}}


    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    


    
	<title>YNOV - Plateforme de souscription en ligne</title>
</head>

<body >
    <div id="preloader">
        <div id="loader" class="loader">
            <div class="loader-container">
                <div class="loader-icon"><img src="{{ asset('root/images/logo-icon.png')}}" width="90px" height="90px" alt="Preloader"></div>
            </div>
        </div>
    </div>
        <!--wrapper-->
        <div class="wrapper">
            @include('layouts.sidebar')

            <div class="page-wrapper" >
                <div class="page-content" id="app">
                     <!--content-->
                     @yield('content')
            
                </div>
            
            </div>
           
            <!--start overlay-->
            <div class="overlay toggle-icon"></div>
            <!--end overlay-->
            <!--Start Back To Top Button-->
            <a href="javaScript:;" class="back-to-top"><i class='bx bxs-up-arrow-alt'></i></a>
            <!--End Back To Top Button-->
            <footer class="page-footer">
                <p class="mb-0">Copyright © 2024 DSI. Tous droits réservés.</p>
            </footer>
        </div>

        {{-- js custome file --}}
        <script src="{{ asset('assets/js/custom.js')}}"></script>
        <script src="{{ asset('assets/root/simulateur/simulateur.js')}}"></script>
        <!-- Bootstrap JS -->
        <script src="{{ asset('assets/js/bootstrap.bundle.min.js')}}"></script>
        <!--plugins-->
        <script src="{{ asset('assets/js/jquery.min.js')}}"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script src="{{ asset('assets/js/custom.js')}}?v={{ filemtime(public_path('assets/js/custom.js')) }}"></script> 
        {{-- <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script> --}}
        <script src="{{ asset('assets/plugins/simplebar/js/simplebar.min.js')}}"></script>
        <script src="{{ asset('assets/plugins/metismenu/js/metisMenu.min.js')}}"></script>
        <script src="{{ asset('assets/plugins/perfect-scrollbar/js/perfect-scrollbar.js')}}"></script>
        <script src="{{ asset('assets/plugins/datatable/js/jquery.dataTables.min.js')}}"></script>
        <script src="{{ asset('assets/plugins/datatable/js/dataTables.bootstrap5.min.js')}}"></script>
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
	    <script src="{{ asset('assets/plugins/select2/js/select2-custom.js')}}"></script>
        <script src="{{ asset('assets/plugins/chartjs/js/chart.js')}}"></script>

        <script src="{{ asset('assets/js/index.js')}}"></script>
        <script src="{{ asset('https://cdn.jsdelivr.net/npm/flatpickr')}}"></script>
        <script src="{{ asset('assets/plugins/bs-stepper/js/bs-stepper.min.js')}}"></script>
        <script src="{{ asset('assets/plugins/bs-stepper/js/main.js')}}"></script>
        
       
        <!--app JS-->
        <script src="{{ asset('assets/plugins/datatable/js/jquery.dataTables.min.js') }}"></script>
        <script src="{{ asset('assets/plugins/datatable/js/dataTables.bootstrap5.min.js') }}"></script>

        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        {{-- <script src="{{ mix('js/app.js') }}"></script> --}}
        <script src="{{ asset('assets/root/rootScript.js')}}"></script>
        <script src="{{ asset('assets/root/resume.js')}}?v={{ filemtime(public_path('assets/root/resume.js')) }}"></script>



        <script>
            $(document).ready(function() {
    

                var table = $('#example2').DataTable({
                    lengthChange: true,
                    buttons: ['copy', 'excel', 'pdf', 'print'],
                    language: {
                        search: "Recherche :",
                    },
                });

                table.buttons().container()
                    .appendTo('#example2_wrapper .col-md-6:eq(0)');
            });
        </script>

        <script>
            $(document).ready(function() {
                $('.selection').select2({
                    placeholder: "Choisir",
                    allowClear: true,
                    width: '100%'
                });
            });
        </script>

        <script>
            $(document).ready(function() {
                $('.js-example-basic-single').select2();
            });
        </script>

        <script src="{{ asset('assets/js/script.js')}}"></script>
        <script src="{{ asset('assets/js/app.js')}}"></script>
        <script src="{{ asset('assets/js/main.js')}}"></script>

        
        
        <script>
		
            $(".datepicker").flatpickr({
                // altInput: true,
                altFormat: "F j, Y",
                dateFormat: "d-m-Y",
                maxDate: "today",
            });
        
            $(".time-picker").flatpickr({
                    enableTime: true,
                    noCalendar: true,
                    dateFormat: "Y-m-d H:i",
                });
        
            $(".date-time").flatpickr({
                    enableTime: true,
                    dateFormat: "Y-m-d H:i",
            });
        
            $(".date-format").flatpickr({
            // altInput: true, // Affiche un champ alternatif lisible par l'utilisateur
            altFormat: "j F, Y", // Format alternatif en français (ex: 10 décembre, 2024)
            dateFormat: "d-m-Y", // Format réel de la date envoyée (10-12-2024)
            minDate: "today", // La date minimale est aujourd'hui
            // locale: "fr" // Définit la langue en français
        });
        
            $(".date-range").flatpickr({
                mode: "range",
                altInput: true,
                altFormat: "F j, Y",
                dateFormat: "Y-m-d",
            });
        
            $(".date-inline").flatpickr({
                inline: true,
                altInput: true,
                altFormat: "F j, Y",
                dateFormat: "Y-m-d",
            });
        
        </script>

        <script>
             $(document).ready(function () {
                $('#codeproduit').on('change', function () {
                    const codeProduit = $(this).find(':selected').data('code-value'); // Récupère data-code-value
                    const formuleSelect = $('#codeproduitformule');

                    console.log('codeProduit:', codeProduit);

                    // Réinitialise le menu déroulant des formules
                    formuleSelect.html('<option value="">-- Choisir une option --</option>');

                    if (codeProduit) {
                        // Requête AJAX
                        $.ajax({
                            url: `/formules/${codeProduit}`,
                            type: 'GET',
                            success: function (data) {
                                console.log('Données reçues de l\'API :', data); // Inspectez ce qui est reçu
                                data.forEach(item => {
                                    formuleSelect.append(`<option value="${item.CodeProduitFormule}">${item.MonLibelle}</option>`);
                                });
                            },

                            error: function (xhr, status, error) {
                                console.error('Erreur AJAX :', xhr.responseText);
                                alert('Erreur lors de la récupération des formules.');
                            }
                        });
                    }
                });
            });

        </script>

  

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const container = document.querySelector('.app-container');
                if (container) {
                    new PerfectScrollbar(container);
                } else {
                    console.warn("L'élément '.app-container' est introuvable !");
                }
            })
        </script>

           <script>
            document.addEventListener('DOMContentLoaded', function () {
                // Pour chaque champ type="tel"
                document.querySelectorAll('input[type="tel"]').forEach(function(input) {
                    
                    // Empêche la saisie de lettres ou symboles autres que chiffres et +
                    input.addEventListener('keypress', function(e) {
                        const char = String.fromCharCode(e.which);

                        // Autoriser uniquement chiffres et +
                        if (!/^[0-9+]$/.test(char)) {
                            e.preventDefault();
                        }
                    });

                    // Vérification à la sortie du champ
                    input.addEventListener('input', function() {
                        this.value = this.value.replace(/[^0-9+]/g, ''); // Supprime tout caractère invalide
                    });
                });

               
            });


        </script>


        

    </body>

</html>