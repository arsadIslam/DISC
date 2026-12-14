<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fbfafc">
    <meta name="description" content="Explore your personality tendencies with PersonaLab, a DISC-inspired self-reflection exercise.">
    <title>@yield('title', 'Discover your personality tendencies') · PersonaLab</title>
    @fonts(['instrument-sans'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-dvh flex-col">
    <a class="skip-link" href="#main-content">Skip to content</a>

    <header class="site-header">
        <div class="site-container header-inner">
            <x-brand />
            <nav class="site-nav" aria-label="Main navigation">
                <a href="{{ route('home') }}#dimensions">The Dimensions</a>
                <a href="{{ route('results') }}" @if (request()->routeIs('results')) aria-current="page" @endif>Demo Results</a>
                @unless (request()->routeIs('assessment.*'))
                    <a class="button button-small nav-cta" href="{{ route('assessment.instructions') }}">
                        Start Assessment <span aria-hidden="true">↗</span>
                    </a>
                @endunless
            </nav>
        </div>
    </header>

    <main id="main-content" class="flex-1" tabindex="-1">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="site-container footer-inner">
            <x-brand />
            <p>A DISC-inspired self-reflection exercise.</p>
        </div>
    </footer>
</body>
</html>
