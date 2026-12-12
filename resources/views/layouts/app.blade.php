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
            <p class="flex flex-wrap items-center gap-x-4 gap-y-1">
                <span class="font-medium text-slate-600">AI reads. Code decides. A human approves.</span>
                <a href="https://github.com/resandy008-ship-it/veridesk" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-1.5 font-medium text-teal-700 hover:underline sm:min-h-0">
                    <svg class="h-4 w-4" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.013 8.013 0 0016 8c0-4.42-3.58-8-8-8z"/></svg>
                    Open source (MIT) on GitHub
                </a>
            </p>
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
