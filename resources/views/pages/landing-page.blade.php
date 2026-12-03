<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Overwatch tracks projects, tickets, and releases for developers and small teams. Tickets move through four statuses on a list or a drag-and-drop board.">

    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="Overwatch — Project tracking for developers and small teams">
    <meta property="og:description" content="Track projects, tickets, and releases. Tickets move from Open to In progress to In review to Done.">
    <meta property="og:image" content="{{ asset('images/overwatch-og.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Overwatch project board with the message: Plan less. Ship faster.">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Overwatch — Project tracking for developers and small teams">
    <meta name="twitter:description" content="Track projects, tickets, and releases. Tickets move from Open to In progress to In review to Done.">
    <meta name="twitter:image" content="{{ asset('images/overwatch-twitter.png') }}">
    <meta name="twitter:image:alt" content="Overwatch ticket board showing search, sorting, filters, and drag-and-drop workflows.">

    <title>Overwatch — Project tracking for developers and small teams</title>

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    @fonts

    @vite(['resources/css/app.css'])
</head>

<body class="landing-noise min-h-screen overflow-x-hidden bg-stone-50 font-sans text-neutral-950 antialiased selection:bg-violet-200 selection:text-violet-950">
    <div class="absolute inset-x-0 top-0 -z-10 h-176 overflow-hidden">
        <div class="landing-grid absolute inset-0"></div>
        <div class="absolute left-1/2 -top-72 h-136 w-280 -translate-x-1/2 rounded-full bg-violet-200/45 blur-3xl"></div>
        <div class="absolute -right-40 top-24 h-80 w-80 rounded-full bg-fuchsia-100/60 blur-3xl"></div>
    </div>

    <header class="sticky top-0 z-50 border-b border-neutral-200/70 bg-stone-50/85 backdrop-blur-xl">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-5 sm:px-8">
            <x-app-logo href="/" wire:navigate />

            <nav class="hidden items-center gap-7 text-sm text-neutral-600 md:flex">
                <a href="#product" class="transition hover:text-neutral-950">Product</a>
                <a href="#workflow" class="transition hover:text-neutral-950">Workflow</a>
                <a href="#features" class="transition hover:text-neutral-950">Features</a>
                <a href="#pricing" class="transition hover:text-neutral-950">Pricing</a>
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('login') }}" class="hidden rounded-lg px-3 py-2 text-sm font-medium text-neutral-600 transition hover:bg-white hover:text-neutral-950 sm:block">
                    Sign in
                </a>

                <a href="{{ route('register') }}" class="inline-flex items-center gap-2 rounded-lg bg-neutral-950 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-neutral-800">
                    Sign up

                    <svg viewBox="0 0 20 20" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M4 10h12M11 5l5 5-5 5"/>
                    </svg>
                </a>
            </div>
        </div>
    </header>

    <main>
        <section class="mx-auto max-w-7xl px-5 pb-16 pt-20 sm:px-8 sm:pb-24">
            <div class="mx-auto max-w-4xl text-center">
                <h1 class="text-balance text-5xl font-semibold tracking-[-0.055em] text-neutral-950 motion-safe:animate-fade-in-up motion-safe:animate-delay-100 motion-safe:animate-duration-700 sm:text-6xl lg:text-7xl">
                    Project tracking for

                    <span class="text-violet-600">developers and small teams</span>
                </h1>

                <p class="mx-auto mt-7 max-w-2xl text-pretty text-lg leading-8 text-neutral-600 motion-safe:animate-fade-in-up motion-safe:animate-delay-200 motion-safe:animate-duration-700 sm:text-xl">
                    Create a project, add tickets with a priority, tags, a due date, and an assignee, then group them into releases. Each ticket moves from Open to In progress to In review to Done.
                </p>

                <div class="mt-9 flex flex-col items-center justify-center gap-3 motion-safe:animate-fade-in-up motion-safe:animate-delay-300 motion-safe:animate-duration-700 sm:flex-row">
                    <a href="{{ route('register') }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-violet-600 px-5 py-3 text-sm font-semibold text-white shadow-violet transition hover:bg-violet-500 sm:w-auto">
                        Create a free account
                        <svg viewBox="0 0 20 20" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M4 10h12M11 5l5 5-5 5"/>
                        </svg>
                    </a>
                    <a href="#product" class="inline-flex w-full items-center justify-center rounded-xl border border-neutral-200 bg-white px-5 py-3 text-sm font-semibold text-neutral-800 shadow-xs transition hover:border-neutral-300 hover:bg-neutral-50 sm:w-auto">
                        See the ticket board
                    </a>
                </div>

                <p class="mt-4 text-xs text-neutral-500 motion-safe:animate-fade-in-up motion-safe:animate-delay-400 motion-safe:animate-duration-700">Free to use. No credit card required.</p>
            </div>

            <div id="product" class="relative mx-auto mt-16 max-w-7xl motion-safe:animate-fade-in-up motion-safe:animate-delay-300 motion-safe:animate-duration-500 sm:mt-20">
                <div class="absolute inset-x-20 bottom-0 top-24 -z-10 rounded-[3rem] bg-violet-300/25 blur-3xl"></div>

                <div class="overflow-hidden rounded-xl border border-neutral-200 bg-neutral-100 sm:rounded-2xl">
                    <div class="flex h-10 items-center justify-between border-b border-neutral-200 bg-white px-4">
                        <div class="flex gap-1.5">
                            <span class="size-2.5 rounded-full bg-neutral-300"></span>
                            <span class="size-2.5 rounded-full bg-neutral-300"></span>
                            <span class="size-2.5 rounded-full bg-neutral-300"></span>
                        </div>

                        <div class="h-5 w-44 rounded-md bg-neutral-100"></div>

                        <div class="w-10"></div>
                    </div>

                    <div class="max-h-150 overflow-hidden sm:hidden">
                        <img
                            src="{{ asset('product-mobile-v2.png') }}"
                            alt="Overwatch mobile ticket board with search, sorting, filters, and drag handles"
                            width="600"
                            height="1180"
                            class="h-full w-full object-cover object-top"
                        />
                    </div>

                    <div class="max-h-200 overflow-hidden hidden sm:block">
                        <img
                            src="{{ asset('product-desktop-v2.png') }}"
                            alt="Overwatch ticket board with search, sorting, filters, and drag-and-drop workflow columns"
                            width="3720"
                            height="2505"
                            class="h-full w-full object-cover object-top"
                        />
                    </div>
                </div>

                <div class="absolute -bottom-6 left-6 rounded-2xl border border-neutral-200 bg-white p-4 shadow-soft motion-safe:animate-fade-in-up motion-safe:animate-delay-500 motion-safe:animate-duration-500">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-xl bg-violet-100 text-violet-700">
                            <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M5 12.5 9.2 17 19 7"/>
                            </svg>
                        </span>

                        <div>
                            <p class="text-sm font-semibold">Four ticket statuses</p>
                            <p class="mt-0.5 text-xs text-neutral-500">Open, In progress, In review, Done</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="border-y border-neutral-200/80 bg-white/70">
            <div class="mx-auto grid max-w-7xl divide-y divide-neutral-200/80 px-5 sm:px-8 md:grid-cols-3 md:divide-x md:divide-y-0">
                <div class="py-8 md:pr-10">
                    <p class="text-sm font-semibold text-neutral-950">Short setup</p>
                    <p class="mt-2 text-sm leading-6 text-neutral-600">A new project needs a name, a short key like WEB, and a priority. Color and links to your product and repository are optional.</p>
                </div>
                <div class="py-8 md:px-10">
                    <p class="text-sm font-semibold text-neutral-950">Releases with start and due dates</p>
                    <p class="mt-2 text-sm leading-6 text-neutral-600">Add tickets to a release and check which ones are still open before the due date.</p>
                </div>
                <div class="py-8 md:pl-10">
                    <p class="text-sm font-semibold text-neutral-950">Open source</p>
                    <p class="mt-2 text-sm leading-6 text-neutral-600">The Laravel code is public on GitHub, so you can read it, run it locally, or open an issue.</p>
                </div>
            </div>
        </section>

        <section id="workflow" class="mx-auto max-w-7xl px-5 py-24 sm:px-8 sm:py-32">
            <div class="grid items-start gap-14 lg:grid-cols-[0.85fr_1.15fr] lg:gap-20">
                <div class="motion-safe:animate-fade-in-left motion-safe:timeline-view motion-safe:animate-range-[entry_5%_cover_30%] lg:sticky lg:top-28">
                    <h2 class="text-4xl font-semibold tracking-[-0.04em] text-neutral-950 sm:text-5xl">
                        How a ticket moves through Overwatch
                    </h2>
                    <p class="mt-6 max-w-xl text-lg leading-8 text-neutral-600">
                        Each project keeps its own tickets, tags, and releases. You create the ticket, put it in a release, and move it across the board until it is done.
                    </p>
                </div>

                <div class="space-y-5">
                    <article class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-xs motion-safe:animate-fade-in-right motion-safe:timeline-view motion-safe:animate-range-[entry_5%_cover_28%] sm:p-8">
                        <div class="flex items-start gap-5">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-violet-100 text-violet-700">
                                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M4 7h16M4 12h11M4 17h8"/>
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-xl font-semibold tracking-tight">Create the ticket</h3>
                                <p class="mt-2 leading-7 text-neutral-600">Give it a title, a description, a priority of high, medium, or low, tags, a due date, and an assignee.</p>
                            </div>
                        </div>
                    </article>

                    <article class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-xs motion-safe:animate-fade-in-right motion-safe:timeline-view motion-safe:animate-range-[entry_5%_cover_28%] sm:p-8">
                        <div class="flex items-start gap-5">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-violet-100 text-violet-700">
                                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M6 5h12v14H6zM9 9h6M9 13h4"/>
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-xl font-semibold tracking-tight">Add it to a release</h3>
                                <p class="mt-2 leading-7 text-neutral-600">A release has a start date and a due date. Its page lists every ticket in it and the status of each one.</p>
                            </div>
                        </div>
                    </article>

                    <article class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-xs motion-safe:animate-fade-in-right motion-safe:timeline-view motion-safe:animate-range-[entry_5%_cover_28%] sm:p-8">
                        <div class="flex items-start gap-5">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-violet-100 text-violet-700">
                                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M5 12.5 9.2 17 19 7"/>
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-xl font-semibold tracking-tight">Drag it across the board</h3>
                                <p class="mt-2 leading-7 text-neutral-600">Drag the ticket between Open, In progress, In review, and Done, or change its status from the list view.</p>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section id="features" class="landing-noise relative overflow-hidden border-y border-neutral-200 bg-neutral-950 text-white">
            <div class="absolute -right-40 top-12 -z-10 size-120 rounded-full bg-violet-600/15 blur-3xl"></div>
            <div class="mx-auto max-w-7xl px-5 py-24 sm:px-8 sm:py-32">
                <div class="max-w-2xl motion-safe:animate-fade-in-up motion-safe:timeline-view motion-safe:animate-range-[entry_5%_cover_30%]">
                    <h2 class="text-4xl font-semibold tracking-[-0.04em] sm:text-5xl">
                        What Overwatch does today
                    </h2>
                    <p class="mt-6 text-lg leading-8 text-neutral-400">
                        Projects, tickets, releases, and tags. Inviting teammates to a project is the next thing being built.
                    </p>
                </div>

                <div class="mt-14 grid gap-px overflow-hidden rounded-2xl border border-neutral-800 bg-neutral-800 motion-safe:animate-zoom-in motion-safe:timeline-view motion-safe:animate-range-[entry_5%_cover_30%] md:grid-cols-2 lg:grid-cols-3">
                    <div class="bg-neutral-950 p-7">
                        <h3 class="text-lg font-semibold">Projects</h3>
                        <p class="mt-2 text-sm leading-6 text-neutral-400">Each project has its own tickets, tags, and releases, plus a short key that prefixes its ticket numbers.</p>
                    </div>
                    <div class="bg-neutral-950 p-7">
                        <h3 class="text-lg font-semibold">List and board views</h3>
                        <p class="mt-2 text-sm leading-6 text-neutral-400">Sort and filter tickets in a list, or drag them between status columns on a board.</p>
                    </div>
                    <div class="bg-neutral-950 p-7">
                        <h3 class="text-lg font-semibold">Releases</h3>
                        <p class="mt-2 text-sm leading-6 text-neutral-400">Set a start and due date for a milestone and see which of its tickets are still open.</p>
                    </div>
                    <div class="bg-neutral-950 p-7">
                        <h3 class="text-lg font-semibold">Ticket details</h3>
                        <p class="mt-2 text-sm leading-6 text-neutral-400">Each ticket has an assignee, a priority, tags, a due date, a description, and one of four statuses.</p>
                    </div>
                    <div class="bg-neutral-950 p-7">
                        <div class="flex items-center gap-2.5">
                            <h3 class="text-lg font-semibold">Team collaboration</h3>
                            <span class="rounded-full border border-violet-400/25 bg-violet-400/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-violet-300">
                                Coming soon
                            </span>
                        </div>
                        <p class="mt-2 text-sm leading-6 text-neutral-400">Invite people to a project as an admin or member and assign tickets to them.</p>
                    </div>
                    <div class="bg-neutral-950 p-7">
                        <h3 class="text-lg font-semibold">Recent work and links</h3>
                        <p class="mt-2 text-sm leading-6 text-neutral-400">Projects, releases, and tickets you opened recently are listed for quick access. Each project can link to its live product and its repository.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="pricing" class="mx-auto max-w-7xl px-5 py-24 sm:px-8 sm:py-32">
            <div class="landing-noise relative overflow-hidden rounded-3xl border border-violet-300/60 bg-violet-600 px-6 py-14 text-center text-white shadow-violet motion-safe:animate-slide-up-fade motion-safe:timeline-view motion-safe:animate-range-[entry_5%_cover_35%] sm:px-12 sm:py-20">
                <div class="landing-grid absolute inset-0 -z-10 opacity-70"></div>
                <h2 class="mx-auto max-w-3xl text-4xl font-semibold tracking-[-0.04em] sm:text-6xl">
                    Overwatch is free to use
                </h2>
                <p class="mx-auto mt-6 max-w-xl text-lg leading-8 text-violet-100">
                    Sign up with an email address, create a project, and add your first tickets. No credit card required.
                </p>
                <div class="mt-9">
                    <a href="{{ route('register') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-violet-700 shadow-xs transition hover:bg-violet-50">
                        Create a free account

                        <svg viewBox="0 0 20 20" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M4 10h12M11 5l5 5-5 5"/>
                        </svg>
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-neutral-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 p-5 sm:px-8 md:flex-row md:items-center md:justify-between">
            <div class="flex items-center gap-3">
                <span class="grid size-8 place-items-center rounded-lg border border-neutral-200 bg-neutral-50">
                    <img src="{{ asset('logo.png') }}" alt="Overwatch Logo" class="p-0.5" />
                </span>
                <div>
                    <p class="text-sm font-semibold">Overwatch</p>
                    <p class="text-xs text-neutral-500">Built with Laravel.</p>
                </div>
            </div>

            <div class="flex items-center gap-6 text-xs text-neutral-500">
                <a href="https://github.com/nickhdillon/over-watch" target="_blank" rel="noreferrer" class="transition hover:text-neutral-950">GitHub</a>
                <p>© {{ now()->year }} Overwatch</p>
            </div>
        </div>
    </footer>
</body>
</html>
