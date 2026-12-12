@extends('layouts.app')

@section('title', 'New verification request')

@section('content')
    <section class="hero rounded-3xl px-5 py-8 text-white sm:px-10 sm:py-12">
        <p class="text-xs font-semibold uppercase tracking-wider text-teal-200">For admissions and HR officers who check applicants' documents</p>
        <h1 class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">Verify an academic document</h1>
        <p class="mt-3 max-w-2xl text-teal-50">
            Tell the agent what you need in plain words and attach the marksheet or diploma (a phone photo is fine).
            It reads the document, checks it with the university registrar, and prepares the result.
            Nothing is sent until a person approves it.
        </p>
        <ul class="mt-6 flex flex-wrap gap-2 text-sm font-medium">
            @foreach (['AI reads, code decides', 'Every step is visible', 'Nothing leaves without a human'] as $principle)
                <li class="flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 ring-1 ring-white/20">
                    <svg class="h-4 w-4 text-teal-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg>
                    {{ $principle }}
                </li>
            @endforeach
        </ul>
        <a href="#samples" class="mt-6 inline-flex min-h-11 items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-semibold text-teal-900 hover:bg-teal-50">
            No document at hand? Try a sample case
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12l7 7 7-7"/></svg>
        </a>
    </section>

    <section aria-labelledby="roles" class="mt-6">
        <h2 id="roles" class="sr-only">Who does what</h2>
        <ol class="grid gap-3 md:grid-cols-3">
            @foreach ([
                ['Applicant', 'Sends their university marksheet or ijazah to your office, for a master\'s place or a job. They never open VeriDesk.', 'Outside VeriDesk', false],
                ['You, the officer', 'Upload the document here and say what you need. The agent checks it with the university registry and drafts the reply.', 'This page', true],
                ['Reviewer', 'Your supervisor records the final decision on each file (accept, reject or ask for a new upload) with a reason, in the Reviewer desk. Demo logins are on its sign-in page.', 'Reviewer desk', false],
            ] as $i => [$who, $text, $where, $you])
                <li class="card flex gap-3 p-4 {{ $you ? 'ring-2 ring-teal-600' : '' }}">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold {{ $you ? 'bg-teal-700 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $i + 1 }}</span>
                    <div>
                        <p class="flex flex-wrap items-center gap-x-2 font-semibold">{{ $who }}
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $you ? 'bg-teal-50 text-teal-800' : 'bg-slate-100 text-slate-600' }}">{{ $where }}</span></p>
                        <p class="mt-1 text-sm text-slate-600">{{ $text }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('cases.store') }}" enctype="multipart/form-data" data-once
              class="card flex flex-col gap-6 p-5 sm:p-6 lg:col-span-2">
            @csrf

            @if ($errors->any())
                <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div>
                <label for="request_text" class="block text-sm font-semibold">What do you need?</label>
                <textarea id="request_text" name="request_text" rows="3" required maxlength="1000"
                          class="mt-2 w-full rounded-lg border border-slate-300 p-3 text-base focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/30"
                          placeholder="Verify Priya Sharma's marksheet and send the result to hr@acme.example">{{ old('request_text') }}</textarea>
                <p class="mt-3 text-xs text-slate-500">Or start from an example:</p>
                <div class="mt-2 flex flex-wrap gap-2 text-xs">
                    @foreach ([
                        "Verify Priya Sharma's marksheet and send the result to hr@acme.example",
                        'Check if this ijazah is genuine and email the admissions office at admissions@campus.example',
                        'Only confirm the CGPA on this marksheet, no email needed',
                    ] as $example)
                        <button type="button" onclick="const t = document.getElementById('request_text'); t.value = this.dataset.text; t.focus()"
                                data-text="{{ $example }}"
                                class="min-h-11 rounded-2xl border border-slate-300 bg-slate-50 px-3 py-2 text-left wrap-anywhere lg:min-h-0 lg:rounded-full lg:py-1 text-slate-600 hover:border-teal-600 hover:bg-teal-50 hover:text-teal-800">
                            {{ $example }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div>
                <label for="documents" class="block text-sm font-semibold">Document</label>
                <input id="documents" name="documents[]" type="file" required accept=".jpg,.jpeg,.png,.webp,.pdf"
                       class="mt-2 block w-full cursor-pointer rounded-lg border border-dashed border-slate-300 bg-slate-50 p-3 text-sm file:mr-4 file:cursor-pointer file:rounded-lg file:border-0 file:bg-teal-700 file:px-4 file:py-2 file:font-medium file:text-white hover:border-teal-600 hover:file:bg-teal-800">
                <p class="mt-1 text-xs text-slate-500">One file per case: JPG, PNG, WebP or PDF, up to 8 MB. Checks Indian university marksheets and Indonesian university ijazah (S1). School certificates such as an SMA ijazah are not checked.</p>
                <div class="mt-2 flex gap-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg>
                    <p><strong>Demo: please do not upload real personal documents.</strong> The demo registry holds only fictional graduates, so a real document is never found and comes back as Needs review. Anyone with the public demo login can see uploaded files. Use a sample below, or download one and upload it here.</p>
                </div>
                <p id="documents-note" class="mt-1 text-xs text-amber-700" aria-live="polite"></p>
                <ul id="documents-list" class="mt-2 space-y-2"></ul>
                <script>
                    // The browser's file field cannot drop one chosen file, so list them with a remove button each.
                    (() => {
                        const input = document.getElementById('documents');
                        const list = document.getElementById('documents-list');
                        const note = document.getElementById('documents-note');
                        const render = () => {
                            if (input.files.length > 1) {
                                const keep = new DataTransfer();
                                [...input.files].slice(0, 1).forEach((f) => keep.items.add(f));
                                input.files = keep.files;
                                note.textContent = 'One file per case: only the first is kept.';
                            } else {
                                note.textContent = '';
                            }
                            list.replaceChildren(...[...input.files].map((file, i) => {
                                const li = document.createElement('li');
                                li.className = 'flex items-center gap-3 rounded-lg border border-slate-200 bg-white p-2 text-sm';
                                const thumb = document.createElement(file.type.startsWith('image/') ? 'img' : 'span');
                                thumb.className = 'h-12 w-12 shrink-0 rounded-md bg-slate-100 object-cover text-center text-xs leading-[3rem] text-slate-500';
                                if (thumb.tagName === 'IMG') { thumb.src = URL.createObjectURL(file); thumb.alt = ''; } else { thumb.textContent = 'PDF'; }
                                const name = document.createElement('span');
                                name.className = 'min-w-0 flex-1 truncate';
                                name.textContent = `${file.name} (${(file.size / 1048576).toFixed(1)} MB)`;
                                if (file.size > 8 * 1048576) { name.textContent += ', too large: 8 MB at most'; name.classList.add('text-rose-700'); }
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'btn min-h-11 min-w-11 rounded-lg border border-slate-300 px-3 text-slate-600 hover:border-rose-400 hover:text-rose-700';
                                remove.textContent = '×';
                                remove.setAttribute('aria-label', `Remove ${file.name}`);
                                remove.onclick = () => {
                                    const keep = new DataTransfer();
                                    [...input.files].forEach((f, j) => j !== i && keep.items.add(f));
                                    input.files = keep.files;
                                    render();
                                };
                                li.append(thumb, name, remove);
                                return li;
                            }));
                        };
                        input.addEventListener('change', render);
                        render();
                    })();
                </script>
            </div>

            <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-2">
                <button type="submit" class="btn btn-primary w-full px-5 py-2.5 text-base sm:w-auto">
                    Start verification
                </button>
                <p class="text-xs text-slate-500">You approve any email before it is sent.</p>
            </div>
        </form>

        <aside class="card p-5 sm:p-6">
            <h2 class="eyebrow">How it works</h2>
            <ol class="mt-4 space-y-4 text-sm">
                @foreach ([
                    ['Plan', 'The agent turns your sentence into steps.', 'AI'],
                    ['Read', 'It reads the document image field by field.', 'AI'],
                    ['Look up', 'It asks the university registrar for the record.', 'API'],
                    ['Compare', 'Fixed rules decide: Verified, Needs review or Mismatch.', 'Code'],
                    ['Approve', 'It drafts the email. You send it, or not.', 'You'],
                ] as $i => [$name, $text, $who])
                    <li class="flex gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-teal-50 text-xs font-semibold text-teal-800 ring-1 ring-teal-200">{{ $i + 1 }}</span>
                        <div class="flex-1">
                            <p class="flex items-center justify-between gap-2 font-semibold">
                                {{ $name }}
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">{{ $who }}</span>
                            </p>
                            <p class="mt-0.5 text-slate-600">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </aside>
    </div>

    <section id="samples" class="mt-12 scroll-mt-20">
        <h2 class="text-xl font-semibold tracking-tight">No documents at hand? Try a sample case</h2>
        <p class="mt-1 max-w-3xl text-sm text-slate-600">Fictional documents marked SPECIMEN, checked against a demo registry. You can also
            download one and upload it above with your own request.</p>
        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($samples as $key => $sample)
                <form method="POST" action="{{ route('samples.run', $key) }}" data-once class="card flex flex-col overflow-hidden">
                    @csrf
                    {{-- Decorative crop of the top of the specimen; the full image is behind "View document". --}}
                    <img src="{{ asset("samples/{$key}.png") }}" alt="" loading="lazy" class="h-28 w-full border-b border-slate-200 bg-slate-100 object-cover object-top">
                    <div class="flex flex-1 flex-col p-4">
                        <p class="font-semibold">{{ $sample['title'] }}</p>
                        <p class="mt-1 flex-1 text-sm text-slate-600">“{{ $sample['request'] }}”</p>
                        <div class="mt-4 flex items-center justify-between gap-3 text-sm">
                            <button class="btn btn-dark">Run this case</button>
                            <a href="{{ asset("samples/{$key}.png") }}" target="_blank" class="inline-flex min-h-11 items-center font-medium text-teal-700 hover:underline">View document</a>
                        </div>
                    </div>
                </form>
            @endforeach
            <a href="#request_text" class="flex flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-teal-300 bg-teal-50/60 p-6 text-center hover:border-teal-600 hover:bg-teal-50">
                <svg class="h-8 w-8 text-teal-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4"/><path d="M7 9l5-5 5 5"/><path d="M4 16v3a1 1 0 001 1h14a1 1 0 001-1v-3"/></svg>
                <span class="font-semibold text-teal-900">Your own document</span>
                <span class="text-sm text-teal-800">Download a sample above, upload it with your own request, or try a file that should fail.</span>
            </a>
        </div>
    </section>

    <section class="mt-6">
        <livewire:demo-controls />
    </section>
@endsection
