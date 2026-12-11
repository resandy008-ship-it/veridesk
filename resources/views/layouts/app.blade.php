<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'VeriDesk') · VeriDesk</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-4xl items-center justify-between px-6 py-4">
            <a href="{{ route('home') }}" class="text-lg font-semibold tracking-tight">Veri<span class="text-teal-600">Desk</span></a>
            <nav class="flex gap-5 text-sm text-slate-600">
                <a href="{{ route('home') }}" class="hover:text-slate-900">New request</a>
                <a href="{{ route('evaluation') }}" class="hover:text-slate-900">Evaluation</a>
                <a href="{{ url('/admin') }}" class="hover:text-slate-900">Reviewer desk</a>
            </nav>
        </div>
    </header>
    <main class="mx-auto max-w-4xl px-6 py-10">
        @yield('content')
    </main>
    <footer class="mx-auto max-w-4xl px-6 pb-10 text-xs text-slate-500">
        Demo built for the Edvinci AI Hackathon 2026. All people, documents and registry records are fictional.
    </footer>
</body>
</html>
