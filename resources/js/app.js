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
        loading: true,
        catalogTimer: null,
        handleVisibility: null,

        init() {
            this.syncCartWithMenu();
            this.$nextTick(() => {
                this.loading = false;
            });

            this.handleVisibility = () => this.onCatalogVisibilityChange();
            document.addEventListener('visibilitychange', this.handleVisibility);
            this.startCatalogPolling();
        },

        destroy() {
            if (this.catalogTimer) {
                clearInterval(this.catalogTimer);
            }

            document.removeEventListener('visibilitychange', this.handleVisibility);
        },

        startCatalogPolling() {
            if (! this.catalogTimer && ! document.hidden) {
                this.catalogTimer = setInterval(() => this.refreshCatalog(), 30000);
            }
        },

        onCatalogVisibilityChange() {
            if (document.hidden) {
                if (this.catalogTimer) {
                    clearInterval(this.catalogTimer);
                    this.catalogTimer = null;
                }

                return;
            }

            this.startCatalogPolling();
            this.refreshCatalog();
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
            if (! navigator.onLine || this.busy || this.cart.length === 0) {
                return;
            }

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
            if (! navigator.onLine || ! this.canSubmit) {
                return;
            }

            this.busy = true;
        },
    };
};
window.baristaApp = function (data) {
    const ACK_KEY = 'barista-cancelled-ack';

    const readAck = () => {
        try {
            const parsed = JSON.parse(localStorage.getItem(ACK_KEY) || '{}');
            return parsed && typeof parsed === 'object' ? parsed : {};
        } catch (error) {
            return {};
        }
    };

    const pad = (value) => String(value).padStart(2, '0');

    return {
        payload: data.payload,
        canManage: Boolean(data.canManage),
        pollInterval: Math.max(1, Number(data.pollInterval) || 4),
        soundUrl: data.soundUrl,
        ordersUrl: data.ordersUrl,
        etag: data.payload.etag || '',
        startUrlTemplate: data.startUrlTemplate,
        finishUrlTemplate: data.finishUrlTemplate,
        csrfToken: data.csrfToken,

        activeTab: 'antre',
        search: '',
        now: Date.now(),
        serverOffset: 0,
        seenIds: new Set((data.payload.orders || []).map((order) => order.id)),
        acknowledged: readAck(),
        soundEnabled: localStorage.getItem('barista-sound') === '1',
        soundNotice: '',
        offline: false,
        polling: false,
        booting: true,
        busyId: null,
        conflictMessage: '',
        pollTimer: null,
        tickTimer: null,

        init() {
            this.serverOffset = Date.parse(this.payload.server_now) - Date.now();
            this.tickTimer = setInterval(() => {
                this.now = Date.now();
            }, 1000);

            this.startPolling();
            this.$nextTick(() => {
                this.booting = false;
            });
            document.addEventListener('visibilitychange', () => this.onVisibilityChange());
        },

        get counts() {
            return this.payload.counts || { antre: 0, proses: 0, selesai: 0 };
        },

        get activeOrders() {
            const query = String(this.search).trim().toLowerCase();

            return (this.payload.orders || []).filter((order) => {
                if (order.status !== this.activeTab) {
                    return false;
                }

                if (!query) {
                    return true;
                }

                return [order.order_no, order.table_label, order.customer_name]
                    .some((value) => String(value || '').toLowerCase().includes(query));
            });
        },

        get cancelledOrders() {
            return (this.payload.orders || []).filter(
                (order) => order.status === 'dibatalkan' && !this.acknowledged[order.id],
            );
        },

        startPolling() {
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
            }

            this.pollTimer = setInterval(() => this.poll(), this.pollInterval * 1000);
        },

        onVisibilityChange() {
            if (document.hidden) {
                if (this.pollTimer) {
                    clearInterval(this.pollTimer);
                    this.pollTimer = null;
                }

                return;
            }

            this.startPolling();
            this.poll();
        },

        async poll() {
            if (this.polling) {
                return;
            }

            this.polling = true;

            try {
                const response = await fetch(this.ordersUrl, {
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'If-None-Match': this.etag || '',
                    },
                });

                if (response.status === 304) {
                    this.offline = false;
                    return;
                }

                if (!response.ok) {
                    throw new Error('Polling gagal');
                }

                const payload = await response.json();
                const previousIds = new Set((this.payload.orders || []).map((order) => order.id));
                const fresh = (payload.orders || []).filter(
                    (order) => order.status === 'antre' && !previousIds.has(order.id) && !this.seenIds.has(order.id),
                );

                this.payload = payload;
                this.etag = response.headers.get('ETag') || payload.etag || '';
                this.serverOffset = Date.parse(payload.server_now) - Date.now();
                this.offline = false;

                (payload.orders || []).forEach((order) => this.seenIds.add(order.id));

                if (fresh.length > 0 && this.soundEnabled && document.visibilityState === 'visible') {
                    this.playSound();
                }
            } catch (error) {
                this.offline = true;
            } finally {
                this.polling = false;
            }
        },

        switchTab(tab) {
            this.activeTab = tab;
            this.conflictMessage = '';
        },

        elapsedSeconds(order) {
            const base = order.started_at || order.queued_at || order.done_at;
            const start = Date.parse(base || '');

            if (!Number.isFinite(start)) {
                return 0;
            }

            return Math.max(0, Math.floor((this.now + this.serverOffset - start) / 1000));
        },

        elapsedLabel(order) {
            const total = this.elapsedSeconds(order);
            const hours = Math.floor(total / 3600);
            const minutes = Math.floor((total % 3600) / 60);
            const seconds = total % 60;

            return hours > 0
                ? `${hours}:${pad(minutes)}:${pad(seconds)}`
                : `${pad(minutes)}:${pad(seconds)}`;
        },

        isLate(order) {
            if (order.status === 'selesai' || order.status === 'dibatalkan') {
                return false;
            }

            const threshold = (Number(this.payload.late_threshold_minutes) || 10) * 60;

            return this.elapsedSeconds(order) > threshold;
        },

        statusIcon(status) {
            return {
                antre: '[]',
                proses: '>>',
                selesai: 'OK',
                dibatalkan: 'XX',
            }[status] || '[]';
        },

        locationLabel(order) {
            if (order.table_label) {
                return `Meja ${order.table_label}`;
            }

            if (order.customer_name) {
                return order.customer_name;
            }

            return '-';
        },

        enableSound() {
            try {
                const audio = new Audio(this.soundUrl);

                audio.play()
                    .then(() => {
                        this.soundEnabled = true;
                        this.soundNotice = 'Suara notifikasi aktif.';
                        localStorage.setItem('barista-sound', '1');
                    })
                    .catch(() => {
                        this.soundNotice = 'Browser memblokir suara. Ketuk tombol ini sekali lagi.';
                    });
            } catch (error) {
                this.soundNotice = 'Browser tidak mendukung suara notifikasi.';
            }
        },

        disableSound() {
            this.soundEnabled = false;
            this.soundNotice = '';
            localStorage.removeItem('barista-sound');
        },

        playSound() {
            try {
                const audio = new Audio(this.soundUrl);
                audio.volume = 0.6;
                audio.play().catch(() => {});
            } catch (error) {
                // Suara bukan fitur kritis.
            }
        },

        acknowledge(order) {
            this.acknowledged = { ...this.acknowledged, [order.id]: true };
            localStorage.setItem(ACK_KEY, JSON.stringify(this.acknowledged));
        },

        async transition(order, action) {
            if (! navigator.onLine || !this.canManage || this.busyId) {
                return;
            }

            this.busyId = order.id;
            this.conflictMessage = '';

            try {
                const template = action === 'start' ? this.startUrlTemplate : this.finishUrlTemplate;
                const response = await fetch(template.replace('__ID__', String(order.id)), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: '{}',
                });
                const result = await response.json().catch(() => ({}));

                if (!response.ok) {
                    this.conflictMessage = result.message || 'Status berubah. Data akan disegarkan.';
                    await this.poll();
                    return;
                }

                await this.poll();
            } catch (error) {
                this.offline = true;
                this.conflictMessage = 'Tidak terhubung. Status belum berubah.';
            } finally {
                this.busyId = null;
            }
        },
    };
};
window.closingApp = function (data) {
    return {
        step: 1,
        denominations: data.denominations || [],
        note: data.note || '',
        confirmInProgress: Boolean(data.confirmInProgress),
        openConfirm: false,
        busy: false,

        get countedCash() {
            return this.denominations.reduce((total, row) => {
                return total + Number(row.denomination) * (Number(row.quantity) || 0);
            }, 0);
        },

        get variance() {
            return this.countedCash - Number(data.expectedCash);
        },

        get varianceLabel() {
            if (this.variance === 0) {
                return 'Sesuai';
            }

            return this.variance > 0 ? 'Lebih' : 'Kurang';
        },

        get varianceIcon() {
            if (this.variance === 0) {
                return '[=]';
            }

            return this.variance > 0 ? '[+]' : '[-]';
        },

        money(value) {
            return 'Rp ' + Number(value).toLocaleString('id-ID');
        },

        get canLeaveFirst() {
            return Number(data.pendingCount) === 0
                && (Number(data.inProgressCount) === 0 || this.confirmInProgress);
        },

        get canLeaveSecond() {
            return this.variance === 0 || this.note.trim() !== '';
        },

        increment(row) {
            row.quantity = Math.min(1000000, (Number(row.quantity) || 0) + 1);
        },

        decrement(row) {
            row.quantity = Math.max(0, (Number(row.quantity) || 0) - 1);
        },

        setQuantity(row, value) {
            const parsed = parseInt(value, 10);

            if (!Number.isFinite(parsed) || parsed < 0) {
                row.quantity = 0;
                return;
            }

            row.quantity = Math.min(1000000, parsed);
        },

        next() {
            if (this.step === 1 && !this.canLeaveFirst) {
                return;
            }

            if (this.step === 2 && !this.canLeaveSecond) {
                return;
            }

            this.step = Math.min(3, this.step + 1);
        },

        back() {
            this.step = Math.max(1, this.step - 1);
        },

        submit() {
            if (! navigator.onLine || !this.canLeaveSecond) {
                return;
            }

            this.openConfirm = true;
        },

        confirmClose() {
            if (! navigator.onLine || this.busy) {
                return;
            }

            this.busy = true;
            document.getElementById('closing-form').submit();
        },
    };
};

window.Alpine = Alpine;
Alpine.start();
