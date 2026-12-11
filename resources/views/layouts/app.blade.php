<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'VeriDesk') · VeriDesk</title>
    <meta name="description" content="An AI agent that verifies academic documents with the university registrar, explains every finding, and sends nothing until a person approves.">
    <meta property="og:title" content="VeriDesk: AI document verification with a human in charge">
    <meta property="og:description" content="AI reads, code decides, a human approves. Try a fictional sample case in about 30 seconds.">
    <meta name="theme-color" content="#0f766e">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-1 px-4 py-2 sm:px-6 sm:py-3">
            <a href="{{ route('home') }}" class="flex min-h-11 items-center gap-2 text-lg font-semibold tracking-tight">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-700 text-white">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7 3v5c0 4.5-3 8.5-7 10-4-1.5-7-5.5-7-10V6l7-3z"/><path d="M9 12l2 2 4-4"/></svg>
                </span>
                <span>Veri<span class="text-teal-700">Desk</span></span>
            </a>
            <nav class="grid w-full grid-cols-3 gap-1 text-center text-sm font-medium text-slate-600 sm:flex sm:w-auto">
                @foreach ([['home', route('home'), 'New request'], ['evaluation', route('evaluation'), 'Evaluation'], [null, url('/admin'), 'Reviewer desk']] as [$name, $href, $text])
                    <a href="{{ $href }}" @if ($name && request()->routeIs($name)) aria-current="page" @endif
                       class="flex min-h-11 items-center justify-center rounded-lg px-2 hover:bg-slate-100 sm:px-3 hover:text-slate-900 aria-[current=page]:bg-teal-50 aria-[current=page]:text-teal-800">{{ $text }}</a>
                @endforeach
            </nav>
        </div>
    </header>
    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 sm:py-10">
        @yield('content')
    </main>
    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-5 text-xs text-slate-500 sm:px-6">
            <p>Demo built for the Edvinci AI Hackathon 2026. All people, documents and registry records are fictional.</p>
            <p class="font-medium text-slate-600">AI reads. Code decides. A human approves.</p>
        </div>
    </footer>
    <script>
        // One click is enough: stop a second submit from starting a second agent run.
        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!form.matches('[data-once]')) return;
            if (form.dataset.sent) { event.preventDefault(); return; }
            form.dataset.sent = '1';
            form.querySelectorAll('button[type=submit], button:not([type])').forEach((b) => { b.setAttribute('aria-disabled', 'true'); b.classList.add('opacity-60', 'cursor-wait'); b.textContent = 'Starting…'; });
        });
        // Back/forward cache can restore a page whose form was already sent: let it be used again.
        window.addEventListener('pageshow', (e) => e.persisted && location.reload());
    </script>
</body>
</html>
