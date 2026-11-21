import Alpine from 'alpinejs';

window.formatNumber = (value) => new Intl.NumberFormat('id-ID').format(Number(value) || 0);
window.formatRupiah = (value) => `Rp ${window.formatNumber(value)}`;

window.cashInput = function (initial) {
    const start = Number(initial) || 0;

    return {
        amount: start,
        display: start ? window.formatNumber(start) : '',
        onInput() {
            const digits = String(this.display).replace(/\D/g, '');
            this.amount = digits ? Number(digits) : 0;
            this.display = digits ? window.formatNumber(this.amount) : '';
        },
        press(key) {
            if (key === 'del') {
                const digits = String(this.amount).slice(0, -1);
                this.amount = digits ? Number(digits) : 0;
            } else {
                this.amount = Number(`${this.amount}${key}`);
            }
            this.display = this.amount ? window.formatNumber(this.amount) : '';
        },
    };
};

window.kasirApp = function (data) {
    const readCart = () => {
        try {
            const parsed = JSON.parse(localStorage.getItem(data.storageKey) || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch (error) {
            return [];
        }
    };

    const normalize = (cart) => (Array.isArray(cart) ? cart : []).map((item) => ({
        productId: Number(item.productId || item.product_id || 0),
        name: item.name || '',
        priceAtAdd: Number(item.priceAtAdd || 0),
        currentPrice: Number(item.currentPrice || item.priceAtAdd || 0),
        qty: Math.max(1, Number(item.qty || 1)),
        note: item.note || '',
        priceChanged: Boolean(item.priceChanged),
        available: item.available !== false,
    }));

    return {
        products: data.products,
        categories: data.categories,
        catalogVersion: data.catalogVersion,
        menuUrl: data.menuUrl,
        storageKey: data.storageKey,

        cart: normalize(data.oldCart && data.oldCart.length ? data.oldCart : readCart()),
        search: '',
        activeCategory: '',
        orderType: data.oldOrderType || 'dine_in',
        tableLabel: data.oldTableLabel || '',
        customerName: data.oldCustomerName || '',
        note: data.oldNote || '',
        clientToken: data.clientToken,

        busy: false,
        cartOpen: false,
        notice: '',
        errorMessage: '',

        init() {
            this.syncCartWithMenu();
            setInterval(() => this.refreshCatalog(), 30000);
        },

        get filteredProducts() {
            const query = String(this.search).trim().toLowerCase();

            return this.products.filter((product) => {
                const matchCategory = !this.activeCategory
                    || String(product.categoryId) === String(this.activeCategory);
                const matchQuery = !query
                    || String(product.name).toLowerCase().includes(query)
                    || String(product.code || '').toLowerCase().includes(query);

                return matchCategory && matchQuery;
            });
        },

        get itemCount() {
            return this.cart.reduce((sum, item) => sum + item.qty, 0);
        },

        get subtotal() {
            return this.cart.reduce((sum, item) => sum + Number(item.currentPrice || 0) * item.qty, 0);
        },

        get total() {
            return this.subtotal;
        },

        format(value) {
            return window.formatRupiah(value);
        },

        qtyFor(productId) {
            return this.cart
                .filter((item) => item.productId === productId)
                .reduce((sum, item) => sum + item.qty, 0);
        },

        productById(id) {
            return this.products.find((product) => product.id === id);
        },

        add(product) {
            if (product.soldOut) {
                return;
            }

            const existing = this.cart.find((item) => item.productId === product.id);

            if (existing) {
                existing.qty += 1;
                existing.currentPrice = product.price;
                existing.priceChanged = product.price !== existing.priceAtAdd;
                existing.available = true;
            } else {
                this.cart.push({
                    productId: product.id,
                    name: product.name,
                    priceAtAdd: product.price,
                    currentPrice: product.price,
                    qty: 1,
                    note: '',
                    priceChanged: false,
                    available: true,
                });
            }

            this.persist();
        },

        increment(index) {
            this.cart[index].qty += 1;
            this.persist();
        },

        decrement(index) {
            this.cart[index].qty -= 1;

            if (this.cart[index].qty <= 0) {
                this.cart.splice(index, 1);
            }

            this.persist();
        },

        decrementProduct(product) {
            const index = this.cart.findIndex((item) => item.productId === product.id);

            if (index !== -1) {
                this.decrement(index);
            }
        },

        persist() {
            localStorage.setItem(this.storageKey, JSON.stringify(this.cart));
        },

        clearCart() {
            localStorage.removeItem(this.storageKey);
            this.cart = [];
        },

        syncCartWithMenu() {
            this.cart.forEach((item) => {
                const product = this.productById(item.productId);

                if (!product) {
                    item.available = false;
                    return;
                }

                item.name = product.name;
                item.currentPrice = product.price;
                item.priceChanged = product.price !== item.priceAtAdd;
                item.available = !product.soldOut;
            });

            this.persist();
        },

        async refreshCatalog() {
            try {
                const response = await fetch(this.menuUrl, {
                    headers: { Accept: 'application/json' },
                });

                if (!response.ok) {
                    return;
                }

                const payload = await response.json();

                if (payload.catalog_version === this.catalogVersion) {
                    return;
                }

                const oldPrices = new Map(this.products.map((product) => [product.id, product.price]));
                const changed = [];

                this.products = payload.products;
                this.categories = payload.categories;
                this.catalogVersion = payload.catalog_version;

                this.cart.forEach((item) => {
                    const product = this.productById(item.productId);

                    if (!product) {
                        item.available = false;
                        return;
                    }

                    item.name = product.name;
                    item.currentPrice = product.price;
                    item.priceChanged = product.price !== item.priceAtAdd;
                    item.available = !product.soldOut;

                    if (oldPrices.has(item.productId) && oldPrices.get(item.productId) !== product.price) {
                        changed.push(product.name);
                    }
                });

                this.persist();
                this.notice = changed.length
                    ? `Menu diperbarui. Harga berubah: ${changed.join(', ')}.`
                    : 'Menu diperbarui.';

                setTimeout(() => {
                    this.notice = '';
                }, 6000);
            } catch (error) {
                // Polling gagal tidak boleh mengganggu transaksi yang sedang berjalan.
            }
        },

        submitOrder() {
            this.busy = true;
            this.errorMessage = '';
        },
    };
};

window.paymentApp = function (data) {
    const start = Number(data.initialAmount) || 0;

    return {
        total: Number(data.total) || 0,
        denominations: Array.isArray(data.denominations) ? data.denominations : [],
        method: data.oldMethod || 'tunai',
        amount: start,
        display: start ? window.formatNumber(start) : '',
        reference: data.oldReference || '',
        busy: false,

        get change() {
            return this.method === 'tunai' ? Math.max(0, this.amount - this.total) : 0;
        },

        get canSubmit() {
            return !this.busy && (this.method !== 'tunai' || this.amount >= this.total);
        },

        setMethod(value) {
            if (this.busy) {
                return;
            }

            this.method = value;

            if (value !== 'tunai') {
                this.amount = this.total;
                this.display = this.total ? window.formatNumber(this.total) : '';
            }
        },

        setAmount(value) {
            this.amount = Math.max(0, Number(value) || 0);
            this.display = this.amount ? window.formatNumber(this.amount) : '';
        },

        onInput() {
            const digits = String(this.display).replace(/\D/g, '');
            this.setAmount(digits);
        },

        press(key) {
            if (key === 'del') {
                this.setAmount(String(this.amount).slice(0, -1));
            } else {
                this.setAmount(`${this.amount}${key}`);
            }
        },

        submit() {
            this.busy = true;
        },
    };
};
window.Alpine = Alpine;
Alpine.start();
