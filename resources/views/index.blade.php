@include('includes.header')


<script>
    // Obtener la alerta
    document.addEventListener('DOMContentLoaded', function() {
        var alerta = document.getElementById("alerta");

        // Configurar el temporizador para ocultar la alerta después de 2 segundos
        setTimeout(function() {
            if (alerta) alerta.style.display = "none";
        }, 3500);
    }, );
</script>

@if (session()->has('success'))
    <br><br><br><br>
    <div class="alert alert-success" id="alerta">
        <h4>{{ session('success') }}</h4>
    </div>
@endif


<section>
    <div class="banner">
        <div class="sombra">
            <h1>Meet & Fit</h1>
            <p>Forma tu equipo</p>

            <hr />
            @if (Auth::check())
            <div class="cont_banner_link">
                <a class="banner_link" href="todasactividades">Ver Actividades Disponibles</a>
            </div>
            @else
            <div class="cont_banner_link">
                <a class="banner_link" href="todasactividades">Ver Actividades Disponibles</a>
            </div>
            @endif
        </div>
    </div>
</section>


<section>
    <div class="container">
        <div class="row nar_cont_sec_1">
            <div class="col-md-9">
                <h2><b>Actividades Deportivas</b></h2>
                <p><i>Busca personas para formar tu equipo</i></p>
                <hr />
                <p>Lorem ipsum dolor sit amet consectetur adipisicing elit. Repudiandae veritatis in, alias
                    inventore repellendus dolore, accusamus ratione id, nesciunt quia nihil eveniet at unde qui
                    vero? Rerum odit facilis accusantium.</p>
            </div>
            <div class="nar_cont_sec_1_link col-md-3 text-center">
                <button id="boton-menu" class="btn btn-secondary btn-md">Mejores instalaciones</button>
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        var bajar = document.getElementById("boton-menu");
                        bajar.addEventListener("click", function() {
                            $('html,body').animate({
                                scrollTop: $("#centro").offset().top
                            }, 'fast');
                        });
                    }, );
                </script>
            </div>
        </div>
    </div>
</section>

<section>
    <div class="container">
        <div class="row">
            <div class="col-md-6">
                <h2>Conoce gente</h2>
                <p>Lorem ipsum dolor, sit amet consectetur adipisicing elit. Fugiat error rem alias maiores? Ullam
                    deserunt tempora id provident consequatur. Nulla consequatur magnam quasi rem ad eos ducimus
                    facilis minima asperiores?</p>
            </div>
        </div>
    </div>
</section>

<section id="centro">
    <div class="nar_cont_banner_sec_3">
        <div class="container-sombra">
            <div class="row">
                <div class="col-md-4">
                    <h2>Centros Deportivos</h2>
                    <p>Lorem ipsum dolor sit amet consectetur, adipisicing elit. Omnis quos, deserunt excepturi
                        pariatur, voluptatem, necessitatibus culpa laboriosam impedit quisquam velit tempore a
                        voluptates repellendus autem nobis iusto consequatur illo? Ipsa?</p>
                    <a class="btn btn-secondary btn-md" href="#">Deportes</a>
                </div>
                <div class="nar_cont_img col-md-8 text-center">
                    <img src="../img/futbol.png" class="img-fluid" alt="primer plato">
                </div>
            </div>
        </div>
    </div>

</section>
<br><br><br><br>

@include('includes.footer')
