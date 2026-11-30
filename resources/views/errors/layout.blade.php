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
    <body class="flex min-h-screen flex-col bg-surface font-sans text-ink antialiased">
        <header class="bg-navy">
            <div class="mx-auto flex max-w-6xl items-center px-4 py-4 sm:px-6">
                <span class="rounded-lg bg-orange px-2 py-1 text-sm font-bold text-navy">DQ</span>
            </div>
        </header>
        <main class="mx-auto flex w-full max-w-xl flex-1 items-center px-4 py-12">
            <section class="w-full rounded-3xl bg-white p-8 text-center sm:p-10">
                <p class="text-sm font-semibold tracking-widest text-orange-deep">@yield('code')</p>
                <h1 class="mt-2 text-2xl font-bold">@yield('title_fr')</h1>
                <p class="mt-2 text-muted">@yield('message_fr')</p>
                <hr class="mx-auto my-6 w-12 border-line">
                <h2 lang="en" class="text-lg font-semibold">@yield('title_en')</h2>
                <p lang="en" class="mt-1 text-sm text-muted">@yield('message_en')</p>
                <a href="{{ url('/') }}" class="mt-8 inline-block rounded-xl bg-navy px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy/90">
                    Retour à l'accueil <span class="text-white/60">· Back to home</span>
                </a>
            </section>
        </main>
    </body>
</html>
