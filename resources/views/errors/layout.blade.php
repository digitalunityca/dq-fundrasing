{{-- Error pages in the storefront look, in French and English since the visitor's language may be unknown. --}}
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>@yield('code') · @yield('title_fr')</title>
        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body class="flex min-h-screen flex-col bg-surface font-sans text-ink antialiased selection:bg-orange-tint">
        <header class="bg-navy">
            <div class="mx-auto flex h-15 max-w-6xl items-center px-4 sm:h-18 sm:px-6">
                <a href="{{ url('/') }}" class="flex rounded-lg bg-white px-1.5 py-1"><img src="{{ asset('images/dq-logo.png') }}" alt="DQ" class="h-6 w-auto sm:h-[30px]" width="46" height="30"></a>
            </div>
        </header>
        <main class="mx-auto flex w-full max-w-xl flex-1 items-center px-4 py-12">
            <section class="w-full rounded-panel bg-white px-6 py-10 text-center sm:p-12">
                <p class="font-display text-6xl font-semibold leading-none text-orange">@yield('code')</p>
                <h1 class="mt-4 font-display text-h2-sm font-semibold sm:text-h2">@yield('title_fr')</h1>
                <p class="mt-3 text-ink-soft">@yield('message_fr')</p>
                <hr class="mx-auto my-7 w-12 border-line">
                <h2 lang="en" class="text-lg font-bold">@yield('title_en')</h2>
                <p lang="en" class="mt-1 text-sm text-ink-soft">@yield('message_en')</p>
                <a href="{{ url('/') }}" class="btn-secondary mt-8 whitespace-normal">
                    Retour à l'accueil <span class="text-white/60">· Back to home</span>
                </a>
            </section>
        </main>
    </body>
</html>
