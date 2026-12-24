{{--
    Pantalla de mantenimiento (503): se muestra mientras dure `php artisan down`.
    Es autocontenida (sin Vite, fuentes externas ni base de datos) para que
    funcione aunque el despliegue esté a medias. Actívala con:

        php artisan down --render="errors::503" --retry=60

    `--render` la deja ya generada, así ni siquiera arranca la aplicación. Por
    eso aquí no se usa nada de la petición (URL, sesión, usuario).
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="theme-color" content="#0f2c47">
    <title>En mantenimiento - {{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.ico?v=3" sizes="any">
    <noscript><meta http-equiv="refresh" content="60"></noscript>
    <style>
        :root {
            --noche: #0a1f33;
            --marino: #0f2c47;
            --azul: #1f5180;
            --cielo: #a9cbe8;
            --acero: #8d99a6;
            --papel: #f5f8fb;
        }
        * { box-sizing: border-box; }
        html, body { min-height: 100%; margin: 0; }
        body {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            font-family: "Instrument Sans", system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: var(--papel);
            background: radial-gradient(110% 80% at 50% 45%, var(--azul) 0%, var(--marino) 50%, var(--noche) 100%);
        }

        /* Riel de uniformes: dos tandas iguales, así el recorrido no se corta. */
        .riel { position: relative; flex: none; height: clamp(112px, 21vh, 176px); overflow: hidden; }
        .riel::before {
            content: ''; position: absolute; inset: 20px 0 auto; height: 6px;
            background: linear-gradient(#c5d0da, #6d7a87);
            box-shadow: 0 3px 8px rgba(0, 0, 0, .35);
        }
        .tandas { position: absolute; top: 11px; left: 0; height: calc(100% - 14px); display: flex; width: max-content; animation: pasar 48s linear infinite; }
        .tanda { display: flex; }
        .prenda { width: clamp(120px, 14vw, 200px); height: 100%; display: flex; justify-content: center; }
        .prenda svg { height: 100%; width: auto; transform-origin: 50% 8%; animation: mecer 2.8s ease-in-out infinite alternate; }
        .prenda:nth-child(2n) svg { animation-duration: 3.3s; animation-delay: -1.2s; }
        .prenda:nth-child(3n) svg { animation-duration: 2.5s; animation-delay: -.6s; }
        @keyframes pasar { to { transform: translateX(-50%); } }
        @keyframes mecer { from { transform: rotate(-5deg); } to { transform: rotate(5deg); } }

        main {
            flex: 1; width: 100%; max-width: 42rem; margin: 0 auto;
            padding: 12px max(20px, env(safe-area-inset-right)) max(28px, env(safe-area-inset-bottom)) max(20px, env(safe-area-inset-left));
            display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 1.1rem;
            text-align: center;
        }

        .escena { position: relative; width: min(62vw, 32vh, 260px); min-width: 170px; aspect-ratio: 1; display: grid; place-items: center; }
        .onda { position: absolute; inset: 0; border-radius: 50%; border: 2px solid var(--cielo); opacity: 0; animation: onda 3s ease-out infinite; }
        .onda.dos { animation-delay: 1.5s; }
        @keyframes onda { from { transform: scale(.7); opacity: .6; } to { transform: scale(1.3); opacity: 0; } }
        .disco {
            width: 74%; aspect-ratio: 1; border-radius: 50%; display: grid; place-items: center;
            background: var(--papel); box-shadow: 0 18px 40px rgba(0, 0, 0, .4);
            animation: flotar 4s ease-in-out infinite;
        }
        .disco img { width: 58%; height: auto; }
        @keyframes flotar { 50% { transform: translateY(-9px); } }
        .engrane { position: absolute; right: 1%; bottom: 4%; width: 27%; color: var(--cielo); filter: drop-shadow(0 4px 8px rgba(0, 0, 0, .4)); animation: girar 8s linear infinite; }
        .engrane.chico { right: 22%; bottom: -5%; width: 18%; color: var(--acero); animation-duration: 5.33s; animation-direction: reverse; }
        @keyframes girar { to { transform: rotate(360deg); } }

        h1 { margin: .4rem 0 0; font-size: clamp(1.8rem, 6vw, 2.9rem); line-height: 1.12; letter-spacing: -.02em; font-weight: 700; text-wrap: balance; }
        p { margin: 0; max-width: 32rem; line-height: 1.6; font-size: clamp(1rem, 3.4vw, 1.125rem); color: #d3e1ed; text-wrap: pretty; }

        .barra { width: min(100%, 20rem); height: 6px; border-radius: 99px; background: rgba(255, 255, 255, .15); overflow: hidden; }
        .barra span { display: block; width: 40%; height: 100%; border-radius: inherit; background: var(--cielo); animation: cargar 1.9s ease-in-out infinite; }
        @keyframes cargar { from { transform: translateX(-110%); } to { transform: translateX(260%); } }

        .boton {
            margin-top: .3rem; min-height: 50px; padding: 0 2rem; border: 0; border-radius: 99px; cursor: pointer;
            display: inline-flex; align-items: center; gap: .6rem;
            font: inherit; font-weight: 600; color: var(--marino); background: var(--papel); text-decoration: none;
            box-shadow: 0 8px 20px rgba(0, 0, 0, .28); transition: transform .2s cubic-bezier(.34, 1.56, .64, 1), box-shadow .2s;
        }
        .boton svg { width: 1.15em; transition: transform .6s cubic-bezier(.34, 1.3, .64, 1); }
        .boton:hover { transform: translateY(-2px); box-shadow: 0 12px 26px rgba(0, 0, 0, .34); }
        .boton:hover svg { transform: rotate(360deg); }
        .boton:active { transform: scale(.96); }
        .boton:focus-visible { outline: 3px solid var(--cielo); outline-offset: 3px; }
        .nota { font-size: .875rem; color: #b4c9dc; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
        }
    </style>
</head>
<body>
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
        <defs>
            <g id="gancho" fill="none" stroke="#c5d0da" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <path d="M43 12a7 7 0 1 1 10 6c-2 1-3 2-3 4v5L24 41h52L50 27" />
            </g>
            <g id="camisa">
                <path d="M36 35 14 46 5 70l13 6 6-11v53h52V65l6 11 13-6-9-24-22-11c-3 6-8 9-14 9s-11-3-14-9Z" fill="#6f9fc9" />
                <path d="M36 35c3 6 8 9 14 9s11-3 14-9l-6-3c-2 3-5 4-8 4s-6-1-8-4Z" fill="#4c7ba6" />
                <path d="M50 46v72" stroke="#4c7ba6" stroke-width="2" /><path d="M57 60h12v11l-6 3-6-3Z" fill="#4c7ba6" />
            </g>
            <g id="chaleco">
                <path d="M34 35 24 46l4 18-4 10v44h23V62L36 36Zm32 0 10 11-4 18 4 10v44H53V62l11-26Z" fill="#e58a3c" />
                <path d="M24 82h23v8H24Zm29 0h23v8H53ZM24 99h23v8H24Zm29 0h23v8H53Z" fill="#f3f0c9" />
            </g>
            <g id="pantalon">
                <path d="M29 39h42l5 81H56l-6-55-6 55H24Z" fill="#7d8894" />
                <path d="M29 39h42l.6 8H28.400Z" fill="#59636e" /><path d="M50 47v18" stroke="#59636e" stroke-width="2" />
            </g>
            <g id="chamarra">
                <path d="M34 34 13 45 6 92l13 3 6-29v52h50V66l6 29 13-3-7-47-21-11-16 9Z" fill="#c4d6e6" />
                <path d="M34 34 50 43l16-9-5-4H39Z" fill="#87a5c0" /><path d="M50 43v75" stroke="#87a5c0" stroke-width="3" />
                <path d="M25 109h50v9H25ZM31 78h12v3H31Zm26 0h12v3H57Z" fill="#87a5c0" />
            </g>
            <path id="diente" fill="currentColor" fill-rule="evenodd" d="M10 1h4l.6 3 2 .8L19.2 3.100l2.8 2.8-1.7 2.5.8 2 3 .6v4l-3 .6-.8 2 1.7 2.5-2.8 2.8-2.5-1.7-2 .8-.6 3h-4l-.6-3-2-.8-2.5 1.7-2.8-2.8 1.7-2.5-.8-2-3-.6v-4l3-.6.8-2L1.9 5.900l2.8-2.8 2.5 1.7 2-.8ZM12 8.500a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9Z" />
        </defs>
    </svg>

    <div class="riel" aria-hidden="true">
        <div class="tandas">
            @for ($tanda = 0; $tanda < 2; $tanda++)
                <div class="tanda">
                    @for ($vuelta = 0; $vuelta < 4; $vuelta++)
                        @foreach (['camisa', 'pantalon', 'chaleco', 'chamarra'] as $prenda)
                            <div class="prenda"><svg viewBox="0 0 100 124"><use href="#{{ $prenda }}" /><use href="#gancho" /></svg></div>
                        @endforeach
                    @endfor
                </div>
            @endfor
        </div>
    </div>

    <main>
        <div class="escena" aria-hidden="true">
            <span class="onda"></span><span class="onda dos"></span>
            <div class="disco"><img src="/images/logo-seretia-transparente.png" alt="" width="394" height="452"></div>
            <svg class="engrane" viewBox="-1 0 26 26"><use href="#diente" /></svg>
            <svg class="engrane chico" viewBox="-1 0 26 26"><use href="#diente" /></svg>
        </div>

        <h1>Estamos mejorando el sistema</h1>
        <p>Aplicamos una actualización y volvemos en unos minutos. Tu información está segura.</p>
        <div class="barra" aria-hidden="true"><span></span></div>
        <a class="boton" href="">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 11a8 8 0 1 0-2.3 6.300M20 5v6h-6" /></svg>
            Volver a intentar
        </a>
        <p class="nota">Esta página se abre sola en cuanto el sistema esté listo.</p>
    </main>

    <script>
        // Pregunta cada 20 s y sólo recarga cuando el sistema ya respondió.
        setInterval(function () {
            fetch('/up', { cache: 'no-store' })
                .then(function (r) { if (r.ok) location.replace(location.href); })
                .catch(function () {});
        }, 20000);
    </script>
</body>
</html>
