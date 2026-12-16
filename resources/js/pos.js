const csrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

const money = (value) =>
    `Rp ${new Intl.NumberFormat('id-ID').format(Math.round(Number(value) || 0))}`;

window.posApp = (items = [], settings = {}) => ({
    items,
    settings,
    search: '',
    filter: 'all',
    tab: 'items',

    cart: [],
    customer: null,
    customerQuery: '',
    customerResults: [],
    customerSearching: false,

    quickOpen: false,
    quickSubmitting: false,
    quickErrors: '',
    quickForm: { name: '', phone: '' },

    menuOpen: false,
    selectedMenu: null,
    menuVariantId: null,
    menuAddonIds: [],
    menuQty: 1,

    paymentStatus: 'paid',
    paymentMethod: 'cash',
    amountPaid: '',
    notes: '',
    submitting: false,
    errorMessage: '',
    success: null,
    successOpen: false,
    printSuccessOpen: false,

    get filteredItems() {
        const term = this.search.trim().toLowerCase();

        return this.items.filter((item) => {
            const matchesType = this.filter === 'all' || item.type === this.filter;
            const matchesTerm = term === ''
                || item.name.toLowerCase().includes(term)
                || (item.description ?? '').toLowerCase().includes(term);

            return matchesType && matchesTerm;
        });
    },

    get discountPercent() {
        return this.customer ? Number(this.customer.discount_percent ?? 0) : 0;
    },

    get cartCount() {
        return this.cart.reduce((total, line) => total + line.qty, 0);
    },

    get subtotal() {
        return this.cart.reduce((total, line) => total + this.lineData(line).subtotal, 0);
    },

    get discountTotal() {
        return this.cart.reduce((total, line) => total + this.lineData(line).discount, 0);
    },

    get grandTotal() {
        return this.subtotal - this.discountTotal;
    },

    get hasProduct() {
        return this.cart.some((line) => line.type === 'product');
    },

    get gymEligible() {
        if (this.cart.length === 0) {
            return false;
        }

        if (this.settings.gym_requires_product && !this.hasProduct) {
            return false;
        }

        return this.subtotal >= Number(this.settings.gym_bonus_min_total ?? 0);
    },

    get gymRemaining() {
        return Math.max(0, Number(this.settings.gym_bonus_min_total ?? 0) - this.subtotal);
    },

    get changeAmount() {
        if (this.paymentMethod !== 'cash') {
            return 0;
        }

        return Math.max(0, (Number(this.amountPaid) || 0) - this.grandTotal);
    },

    get canCheckout() {
        if (this.submitting || this.cart.length === 0) {
            return false;
        }

        if (this.paymentStatus === 'unpaid') {
            return true;
        }

        if (this.paymentMethod === 'cash') {
            return (Number(this.amountPaid) || 0) >= this.grandTotal;
        }

        return true;
    },

    get selectedVariant() {
        if (!this.selectedMenu) {
            return null;
        }

        return this.selectedMenu.variants.find((variant) => Number(variant.id) === Number(this.menuVariantId)) ?? null;
    },

    get selectedAddons() {
        if (!this.selectedMenu) {
            return [];
        }

        return this.selectedMenu.addons.filter((addon) => this.menuAddonIds.includes(Number(addon.id)));
    },

    get menuPreviewTotal() {
        if (!this.selectedVariant) {
            return 0;
        }

        const addonTotal = this.selectedAddons.reduce((total, addon) => total + Number(addon.price), 0);

        return (Number(this.selectedVariant.price) + addonTotal) * Math.max(1, Number(this.menuQty) || 1);
    },

    formatMoney(value) {
        return money(value);
    },

    lineData(line) {
        const subtotal = (Number(line.unitPrice) + Number(line.addonsPrice)) * line.qty;
        const percent = line.type === 'product' ? this.discountPercent : 0;
        const discount = Math.round(subtotal * percent / 100);

        return {
            subtotal,
            discount,
            total: subtotal - discount,
        };
    },

    canAddProduct(item) {
        return Number(item.stock) > 0;
    },

    addProduct(item) {
        if (!this.canAddProduct(item)) {
            return;
        }

        const key = `p-${item.id}`;
        const existing = this.cart.find((line) => line.key === key);

        if (existing) {
            if (existing.qty < Number(item.stock)) {
                existing.qty++;
            }

            return;
        }

        this.cart.push({
            key,
            type: 'product',
            id: item.id,
            name: item.name,
            variantId: null,
            variantName: null,
            addons: [],
            addonsPrice: 0,
            unitPrice: Number(item.price),
            qty: 1,
            stock: Number(item.stock),
        });
    },

    openMenu(menu) {
        this.selectedMenu = menu;
        this.menuVariantId = menu.variants[0]?.id ?? null;
        this.menuAddonIds = [];
        this.menuQty = 1;
        this.menuOpen = true;
    },

    toggleAddon(addonId) {
        const id = Number(addonId);

        if (this.menuAddonIds.includes(id)) {
            this.menuAddonIds = this.menuAddonIds.filter((item) => item !== id);
        } else {
            this.menuAddonIds.push(id);
        }
    },

    addMenuToCart() {
        if (!this.selectedMenu || !this.selectedVariant) {
            return;
        }

        const variant = this.selectedVariant;
        const addons = this.selectedAddons.map((addon) => ({
            id: Number(addon.id),
            name: addon.name,
            price: Number(addon.price),
        }));
        const addonIds = addons.map((addon) => addon.id).sort((a, b) => a - b);
        const key = `m-${this.selectedMenu.id}-v${variant.id}-a${addonIds.join('-')}`;
        const addonsPrice = addons.reduce((total, addon) => total + addon.price, 0);
        const qty = Math.max(1, Number(this.menuQty) || 1);
        const existing = this.cart.find((line) => line.key === key);

        if (existing) {
            existing.qty += qty;
        } else {
            this.cart.push({
                key,
                type: 'menu',
                id: this.selectedMenu.id,
                name: this.selectedMenu.name,
                variantId: Number(variant.id),
                variantName: variant.name,
                addons,
                addonsPrice,
                unitPrice: Number(variant.price),
                qty,
                stock: null,
            });
        }

        this.menuOpen = false;
        this.tab = 'cart';
    },

    increment(line) {
        if (line.type === 'product' && line.qty >= line.stock) {
            return;
        }

        line.qty++;
    },

    decrement(line) {
        if (line.qty <= 1) {
            this.removeLine(line);
            return;
        }

        line.qty--;
    },

    removeLine(line) {
        this.cart = this.cart.filter((item) => item.key !== line.key);
    },

    selectCustomer(customer) {
        this.customer = customer;
        this.customerResults = [];
        this.customerQuery = '';
    },

    clearCustomer() {
        this.customer = null;
    },

    async searchCustomers() {
        const term = this.customerQuery.trim();

        if (term.length < 2) {
            this.customerResults = [];
            return;
        }

        this.customerSearching = true;

        try {
            const response = await fetch(
                `${this.settings.routes.customers}?q=${encodeURIComponent(term)}`,
                { headers: { Accept: 'application/json' } }
            );
            const data = await response.json();
            this.customerResults = data.customers ?? [];
        } catch {
            this.customerResults = [];
        } finally {
            this.customerSearching = false;
        }
    },

    openQuickCustomer() {
        this.quickOpen = true;
        this.quickErrors = '';
        this.quickForm = { name: '', phone: '' };
    },

    async submitQuickCustomer() {
        this.quickSubmitting = true;
        this.quickErrors = '';

        const form = new FormData();
        form.append('name', this.quickForm.name);
        form.append('phone', this.quickForm.phone);

        try {
            const response = await fetch(this.settings.routes.quick_customer, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: form,
            });
            const data = await response.json();

            if (!response.ok) {
                this.quickErrors = this.collectErrors(data);
                return;
            }

            this.selectCustomer(data.customer);
            this.quickOpen = false;
            this.tab = 'cart';
        } catch {
            this.quickErrors = 'Customer gagal disimpan. Coba lagi.';
        } finally {
            this.quickSubmitting = false;
        }
    },

    choosePayment(method) {
        this.paymentMethod = method;
    },

    choosePaymentStatus(status) {
        this.paymentStatus = status;
    },

    setAmount(value) {
        this.amountPaid = String(Math.round(Number(value) || 0));
    },

    setExactAmount() {
        this.setAmount(this.grandTotal);
    },

    payload() {
        const items = this.cart.map((line) => {
            if (line.type === 'product') {
                return { type: 'product', id: line.id, qty: line.qty };
            }

            return {
                type: 'menu',
                id: line.id,
                qty: line.qty,
                variant_id: line.variantId,
                addon_ids: line.addons.map((addon) => addon.id),
            };
        });

        const payload = {
            client_token: this.clientToken(),
            customer_id: this.customer?.id ?? null,
            payment_status: this.paymentStatus,
            notes: this.notes || null,
            items,
        };

        if (this.paymentStatus === 'paid') {
            payload.payment_method = this.paymentMethod;

            if (this.paymentMethod === 'cash') {
                payload.amount_paid = Math.round(Number(this.amountPaid) || 0);
            }
        }

        return payload;
    },

    clientToken() {
        if (window.crypto?.randomUUID) {
            return window.crypto.randomUUID();
        }

        return `pos-${Date.now()}-${Math.random().toString(16).slice(2)}`;
    },

    async submitCheckout() {
        if (!this.canCheckout) {
            return;
        }

        this.submitting = true;
        this.errorMessage = '';

        try {
            const response = await fetch(this.settings.routes.checkout, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify(this.payload()),
            });
            const data = await response.json();

            if (!response.ok) {
                this.errorMessage = this.collectErrors(data);
                return;
            }

            this.success = data.transaction;
            this.successOpen = true;
            this.cart = [];
            this.customer = null;
            this.amountPaid = '';
            this.notes = '';
            this.paymentStatus = 'paid';
            this.paymentMethod = 'cash';
            this.tab = 'items';
        } catch {
            this.errorMessage = 'Transaksi gagal diproses. Coba lagi.';
        } finally {
            this.submitting = false;
        }
    },

    collectErrors(data) {
        if (data?.errors) {
            return Object.values(data.errors).flat().join(' ');
        }

        return data?.message || 'Terjadi kesalahan. Coba lagi.';
    },

    markPrinted() {
        this.printSuccessOpen = true;
    },

    newTransaction() {
        this.success = null;
        this.successOpen = false;
        this.printSuccessOpen = false;
        this.errorMessage = '';
    },

    closeModals() {
        this.quickOpen = false;
        this.menuOpen = false;
        this.successOpen = false;
        this.printSuccessOpen = false;
    },
});


