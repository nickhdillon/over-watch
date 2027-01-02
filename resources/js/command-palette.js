// Alpine side of the ⌘K command palette (see App\Livewire\CommandPalette).
//
// Commands come from the server once per open, and are filtered and ranked here
// so typing never waits on the network. Tickets, projects and releases are
// searched on the server, debounced.

const USAGE_KEY = 'overwatch:command-usage'
const MODES = { '>': 'commands', '#': 'tickets', '/': 'projects' }

const readUsage = () => {
    try {
        return JSON.parse(localStorage.getItem(USAGE_KEY)) ?? {}
    } catch {
        return {}
    }
}

const recordUsage = (id) => {
    try {
        const usage = readUsage()
        const entry = usage[id] ?? { count: 0, last: 0 }

        usage[id] = { count: entry.count + 1, last: Date.now() }
        localStorage.setItem(USAGE_KEY, JSON.stringify(usage))
    } catch {
        // Private mode or storage full: ranking just falls back to defaults.
    }
}

// How often and how recently a command was used. Halves every 3 days.
const frecency = (usage, id) => {
    const entry = usage[id]

    if (! entry) return 0

    const days = (Date.now() - entry.last) / 86_400_000

    return entry.count * Math.pow(0.5, days / 3)
}

// 0 = no match. Higher is better.
const score = (item, term) => {
    if (! term) return 1

    const label = item.label.toLowerCase()
    const haystack = [label, item.sub ?? '', ...(item.keywords ?? [])].join(' ').toLowerCase()

    if (label.startsWith(term)) return 4
    if (label.split(/\s+/).some((word) => word.startsWith(term))) return 3
    if (haystack.includes(term)) return 2

    // Loose in-order match: "chst" → "Change status"
    let i = 0
    for (const char of haystack) {
        if (char === term[i]) i++
        if (i === term.length) return 1
    }

    return 0
}

export default () => ({
    open: false,
    query: '',
    loading: false,
    selected: 0,
    ticketId: null,
    commands: [],
    results: [],
    page: null,
    options: [],
    searchToken: 0,
    searchTimer: null,

    init() {
        this.$watch('query', () => {
            this.selected = 0
            this.queueSearch()
        })
    },

    get parsed() {
        const raw = this.query.trimStart()
        const mode = MODES[raw[0]] ?? null

        return { mode, term: (mode ? raw.slice(1) : raw).trim().toLowerCase() }
    },

    get crumbs() {
        if (! this.page) return []

        return [this.page.group?.split(' · ')[1], this.page.label.replace('…', '')].filter(Boolean)
    },

    get sections() {
        let index = 0
        const sections = []
        const push = (title, items) => {
            if (! items.length) return

            sections.push({ title, items: items.map((item) => ({ ...item, index: index++ })) })
        }

        if (this.page) {
            const { term } = this.parsed

            push(this.page.label.replace('…', ''), this.options
                .filter((option) => score(option, term) > 0)
                .map((option) => ({ ...option, kind: 'option', id: option.value })))

            return sections
        }

        const { mode, term } = this.parsed

        if (mode === null || mode === 'commands') {
            const usage = readUsage()
            const ranked = this.commands
                .map((command, order) => ({ command, order, s: score(command, term) }))
                .filter(({ s }) => s > 0)

            if (term) {
                // Searching: one "Commands" group, best matches first.
                ranked.sort((a, b) => (b.s - a.s) || (frecency(usage, b.command.id) - frecency(usage, a.command.id)) || (a.order - b.order))
                push('Commands', ranked.map(({ command }) => command).slice(0, 8))
            } else {
                // Not searching: frequently used commands first, then the context groups in order.
                const frequent = this.commands
                    .filter((command) => frecency(usage, command.id) >= 1)
                    .sort((a, b) => frecency(usage, b.id) - frecency(usage, a.id))
                    .slice(0, 3)

                push('Frequently used', frequent)

                const groups = new Map()
                for (const command of this.commands) {
                    if (frequent.includes(command)) continue
                    if (! groups.has(command.group)) groups.set(command.group, [])
                    groups.get(command.group).push(command)
                }

                for (const [title, items] of groups) push(title, items)
            }
        }

        const byGroup = new Map()
        for (const result of this.results) {
            if (! byGroup.has(result.group)) byGroup.set(result.group, [])
            byGroup.get(result.group).push(result)
        }

        for (const [title, items] of byGroup) push(title, items)

        return sections
    },

    get flat() {
        return this.sections.flatMap((section) => section.items)
    },

    toggle() {
        this.open ? this.hide() : this.show()
    },

    async show() {
        if (this.open) return

        this.open = true
        this.reset()
        this.$refs.dialog.showModal()
        this.$nextTick(() => this.$refs.input.focus())

        this.loading = true
        try {
            this.commands = await this.$wire.commands(this.ticketId)
        } finally {
            this.loading = false
        }
    },

    hide() {
        this.open = false
        this.$refs.dialog.close()
        this.reset()
    },

    reset() {
        this.query = ''
        this.page = null
        this.options = []
        this.results = []
        this.selected = 0
    },

    back() {
        if (this.page) {
            this.page = null
            this.options = []
            this.query = ''
            this.$nextTick(() => this.$refs.input.focus())

            return
        }

        this.hide()
    },

    move(step) {
        const count = this.flat.length

        if (! count) return

        this.selected = (this.selected + step + count) % count

        this.$nextTick(() => {
            this.$refs.list
                .querySelector(`[data-index="${this.selected}"]`)
                ?.scrollIntoView({ block: 'nearest' })
        })
    },

    queueSearch() {
        clearTimeout(this.searchTimer)

        const { mode, term } = this.parsed

        if (this.page || mode === 'commands' || term.length < 2) {
            this.results = []

            return
        }

        const token = ++this.searchToken

        this.searchTimer = setTimeout(async () => {
            this.loading = true

            try {
                const results = await this.$wire.search(term, mode)

                // Ignore responses for a query the user has already typed past.
                if (token === this.searchToken) this.results = results
            } finally {
                if (token === this.searchToken) this.loading = false
            }
        }, 150)
    },

    async select(item) {
        if (! item) return

        if (item.kind === 'command' && item.hasOptions) {
            recordUsage(item.id)
            this.loading = true

            try {
                this.options = await this.$wire.options(item.id, this.ticketId)
                this.page = item
                this.query = ''
                this.selected = Math.max(0, this.options.findIndex((option) => option.current))
            } finally {
                this.loading = false
            }

            return
        }

        if (item.kind === 'result') {
            this.apply(item.action)

            return
        }

        const id = item.kind === 'option' ? this.page.id : item.id
        const option = item.kind === 'option' ? item.value : null

        recordUsage(id)
        this.loading = true

        try {
            this.apply(await this.$wire.run(id, option, this.ticketId))
        } finally {
            this.loading = false
        }
    },

    apply(result = {}) {
        this.hide()

        if (result.toast) {
            this.$flux.toast({ text: result.toast.text, variant: result.toast.variant })
        }

        if (result.client === 'toggle-appearance') {
            this.$flux.dark = ! this.$flux.dark
        }

        if (result.modal) {
            this.$flux.modal(result.modal).show()
        }

        if (result.ticket) {
            const formOnPage = Livewire.all().some((component) => component.name === 'ticket-form')

            if (formOnPage) {
                this.ticketId = result.ticket
                Livewire.dispatch('load-ticket', { ticket_id: result.ticket })
            } else {
                Livewire.navigate(result.fallback)
            }
        }

        if (result.navigate) {
            Livewire.navigate(result.navigate)
        } else if (result.refresh) {
            Livewire.navigate(window.location.href)
        }
    },
})
