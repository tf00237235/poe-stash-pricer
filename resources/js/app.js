import './bootstrap';
import Alpine from 'alpinejs';

function prettyCategory(category) {
    if (!category) return '未分類';
    return category
        .replace(/([a-z])([A-Z])/g, '$1 $2')
        .replace(/^Unique/, 'Unique ')
        .trim();
}

function num(value) {
    if (value === null || value === undefined || value === '') return null;
    const n = Number(value);
    return Number.isFinite(n) ? n : null;
}

function fmt(value, decimals = 1) {
    const n = num(value);
    if (n === null) return '—';
    return n.toLocaleString('zh-TW', { maximumFractionDigits: decimals, minimumFractionDigits: 0 });
}

Alpine.data('stashViewer', (initialImport, initialItems) => ({
    importData: initialImport,
    items: (initialItems || []).map((item) => ({
        ...item,
        quantity: num(item.quantity) ?? 1,
        unit_chaos_value: num(item.unit_chaos_value),
        unit_divine_value: num(item.unit_divine_value),
        total_chaos_value: num(item.total_chaos_value),
        total_divine_value: num(item.total_divine_value),
    })),

    search: '',
    categoryFilter: 'all',
    rarityFilter: 'all',
    onlyMatched: false,
    minValue: null,
    sortKey: 'total_chaos_value',
    sortDir: 'desc',
    page: 1,
    perPage: 50,

    fmt,
    prettyCategory,

    get categories() {
        return [...new Set(this.items.map((i) => i.category).filter(Boolean))].sort();
    },

    get rarities() {
        return [...new Set(this.items.map((i) => i.rarity).filter(Boolean))].sort();
    },

    get filteredItems() {
        const search = this.search.trim().toLowerCase();

        let list = this.items.filter((item) => {
            if (search) {
                const haystack = `${item.name ?? ''} ${item.type_line ?? ''} ${item.base_type ?? ''}`.toLowerCase();
                if (!haystack.includes(search)) return false;
            }
            if (this.categoryFilter !== 'all' && item.category !== this.categoryFilter) return false;
            if (this.rarityFilter !== 'all' && item.rarity !== this.rarityFilter) return false;
            if (this.onlyMatched && !item.matched) return false;
            if (this.minValue !== null && this.minValue !== '' && (item.total_chaos_value ?? 0) < Number(this.minValue)) return false;

            return true;
        });

        const dir = this.sortDir === 'asc' ? 1 : -1;
        const key = this.sortKey;

        list.sort((a, b) => {
            let av = a[key];
            let bv = b[key];

            if (typeof av === 'string' || typeof bv === 'string') {
                av = (av ?? '').toString().toLowerCase();
                bv = (bv ?? '').toString().toLowerCase();

                return av < bv ? -dir : av > bv ? dir : 0;
            }

            av = av ?? -Infinity;
            bv = bv ?? -Infinity;

            return (av - bv) * dir;
        });

        return list;
    },

    get totalPages() {
        return Math.max(1, Math.ceil(this.filteredItems.length / this.perPage));
    },

    get pageItems() {
        if (this.page > this.totalPages) this.page = this.totalPages;
        const start = (this.page - 1) * this.perPage;

        return this.filteredItems.slice(start, start + this.perPage);
    },

    get filteredChaosTotal() {
        return this.filteredItems.reduce((sum, i) => sum + (i.total_chaos_value ?? 0), 0);
    },

    get filteredDivineTotal() {
        return this.filteredItems.reduce((sum, i) => sum + (i.total_divine_value ?? 0), 0);
    },

    get matchedCount() {
        return this.items.filter((i) => i.matched).length;
    },

    setSort(key) {
        if (this.sortKey === key) {
            this.sortDir = this.sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            this.sortKey = key;
            this.sortDir = 'desc';
        }
        this.page = 1;
    },

    sortIndicator(key) {
        if (this.sortKey !== key) return '';
        return this.sortDir === 'asc' ? '▲' : '▼';
    },

    resetFilters() {
        this.search = '';
        this.categoryFilter = 'all';
        this.rarityFilter = 'all';
        this.onlyMatched = false;
        this.minValue = null;
        this.page = 1;
    },

    async loadImport(id) {
        const response = await fetch(`/api/imports/${id}`, { headers: { Accept: 'application/json' } });
        if (!response.ok) return;
        const data = await response.json();

        this.importData = data.import;
        this.items = data.items.map((item) => ({
            ...item,
            quantity: num(item.quantity) ?? 1,
            unit_chaos_value: num(item.unit_chaos_value),
            unit_divine_value: num(item.unit_divine_value),
            total_chaos_value: num(item.total_chaos_value),
            total_divine_value: num(item.total_divine_value),
        }));
        this.page = 1;
        window.history.pushState({}, '', `?import=${id}`);
    },
}));

Alpine.data('importForm', () => ({
    game: 'poe1',
    league: '',
    leagueOptions: [],
    mode: 'text',
    loadingLeagues: false,

    async init() {
        await this.refreshLeagues();
    },

    async refreshLeagues() {
        this.loadingLeagues = true;
        try {
            const response = await fetch(`/api/leagues?game=${this.game}`, { headers: { Accept: 'application/json' } });
            const data = await response.json();
            this.leagueOptions = data.leagues || [];
            if (!this.league && this.leagueOptions.length) {
                this.league = this.leagueOptions[0].id;
            }
        } finally {
            this.loadingLeagues = false;
        }
    },
}));

Alpine.data('oauthSync', () => ({
    league: '',
    stashes: [],
    selected: [],
    loading: false,

    async loadStashes() {
        if (!this.league) return;
        this.loading = true;
        this.stashes = [];
        this.selected = [];
        try {
            const response = await fetch(`/poe/stashes?league=${encodeURIComponent(this.league)}`, {
                headers: { Accept: 'application/json' },
            });
            if (response.ok) {
                const data = await response.json();
                this.stashes = data.stashes || [];
            }
        } finally {
            this.loading = false;
        }
    },

    toggle(id) {
        const index = this.selected.indexOf(id);
        if (index === -1) this.selected.push(id);
        else this.selected.splice(index, 1);
    },
}));

window.Alpine = Alpine;
Alpine.start();
