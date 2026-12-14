import './bootstrap';
import 'leaflet/dist/leaflet.css';
import L from 'leaflet';
import Alpine from 'alpinejs';
import QRCode from 'qrcode';

window.L = L;

const rupiah = (v) => 'Rp ' + Math.round(Number(v) || 0).toLocaleString('id-ID');
window.rupiah = rupiah;

/* ---------------- Toast global ---------------- */
document.addEventListener('alpine:init', () => {
    Alpine.store('toast', {
        items: [],
        push(message, type = 'success', timeout = 4500) {
            const id = Date.now() + Math.random();
            this.items.push({ id, message, type });
            if (timeout) setTimeout(() => this.remove(id), timeout);
        },
        remove(id) {
            this.items = this.items.filter((t) => t.id !== id);
        },
    });

    Alpine.store('cart', { count: Number(document.querySelector('meta[name="cart-count"]')?.content || 0) });

    /* ---------------- Peta pemilih lokasi (Leaflet + OpenStreetMap) ---------------- */
    Alpine.data('mapPicker', (opts = {}) => ({
        lat: opts.lat ?? null,
        lng: opts.lng ?? null,
        query: '',
        searching: false,
        locating: false,
        detectedAddress: '',
        detectedComponents: null,
        results: [],
        map: null,
        marker: null,
        _searchTimer: null,
        readonly: !!opts.readonly,
        init() {
            this.$nextTick(() => {
                this.setup();
                if (!this.readonly) {
                    this.$el.closest('form')?.addEventListener('map-focus-region', (e) => {
                        if (e.detail?.query) this.focusRegion(e.detail.query);
                    });
                }
            });
        },
        setup() {
            const fallback = [-6.2, 106.816666]; // Jakarta
            const start = this.lat && this.lng ? [Number(this.lat), Number(this.lng)] : fallback;
            this.map = L.map(this.$refs.map, { scrollWheelZoom: false }).setView(start, this.lat ? 15 : 11);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(this.map);

            const icon = L.divIcon({ className: '', html: '<div class="map-pin"></div>', iconSize: [34, 34], iconAnchor: [17, 34] });
            this._icon = icon;
            if (this.lat && this.lng) this.placeMarker(start, icon, false);

            if (!this.readonly) {
                this.map.on('click', (e) => this.placeMarker([e.latlng.lat, e.latlng.lng], icon, true));
            }

            // Perbaiki ukuran peta saat berada di dalam modal / tab yang baru tampil
            const ro = new ResizeObserver(() => this.map.invalidateSize());
            ro.observe(this.$refs.map);
        },
        placeMarker(latlng, icon = this._icon, lookupAddress = true) {
            this.lat = Number(latlng[0]).toFixed(8);
            this.lng = Number(latlng[1]).toFixed(8);
            if (this.marker) {
                this.marker.setLatLng(latlng);
            } else {
                this.marker = L.marker(latlng, { icon, draggable: !this.readonly }).addTo(this.map);
                this.marker.on('dragend', () => {
                    const p = this.marker.getLatLng();
                    this.lat = p.lat.toFixed(8);
                    this.lng = p.lng.toFixed(8);
                    this.reverseGeocode(this.lat, this.lng);
                });
            }
            if (lookupAddress && !this.readonly) {
                this.reverseGeocode(this.lat, this.lng);
            }
        },
        autoFillIfEmpty(addr) {
            if (!addr) return;
            const form = this.$el.closest('form');
            const field = form?.querySelector('textarea[name="full_address"], textarea[name="address"]');
            if (field && field.value.trim() === '') {
                field.value = addr;
                field.dispatchEvent(new Event('input', { bubbles: true }));
            }
        },
        emitRegionDetected(components) {
            if (!components) return;
            if (components.postcode) this.fillPostalCode(components.postcode);
            this.$el.closest('form')?.dispatchEvent(new CustomEvent('map-region-detected', { detail: components }));
        },
        async reverseGeocode(lat, lng) {
            this.detectedAddress = '';
            this.detectedComponents = null;
            try {
                const { data } = await axios.get('/location/reverse', { params: { lat, lng } });
                if (data?.address) {
                    this.detectedAddress = data.address;
                    this.autoFillIfEmpty(data.address);
                }
                if (data?.components) {
                    this.detectedComponents = data.components;
                    this.emitRegionDetected(data.components);
                }
            } catch (e) {
                // Opsional — abaikan jika gagal
            }
        },
        applyDetectedAddress() {
            if (!this.detectedAddress) return;
            const form = this.$el.closest('form');
            const field = form?.querySelector('textarea[name="full_address"], textarea[name="address"]');
            if (field) {
                field.value = this.detectedAddress;
                field.dispatchEvent(new Event('input', { bubbles: true }));
                if (this.detectedComponents) this.emitRegionDetected(this.detectedComponents);
                Alpine.store('toast').push('Alamat & wilayah diisi otomatis dari pin peta.');
            }
        },
        jumpTo(lat, lng, label) {
            const ll = [Number(lat), Number(lng)];
            this.placeMarker(ll, this._icon, true);
            this.map.setView(ll, 14);
            this.results = [];
            if (label) Alpine.store('toast').push(`Peta dipindahkan ke ${label}. Geser pin untuk lokasi tepat.`);
        },
        fillPostalCode(postcode) {
            if (!postcode) return;
            const postalInput = this.$el.closest('form')?.querySelector('input[name="postal_code"]');
            if (postalInput) {
                postalInput.value = postcode;
                postalInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        },
        async focusRegion(query) {
            try {
                const { data } = await axios.get('/location/search', { params: { q: query } });
                if (Array.isArray(data) && data.length > 0) {
                    const top = data[0];
                    const ll = [Number(top.lat), Number(top.lon)];
                    this.placeMarker(ll, this._icon, false);
                    this.detectedAddress = top.display_name || '';
                    this.map.setView(ll, 14);

                    if (top.components?.postcode) {
                        this.fillPostalCode(top.components.postcode);
                    } else {
                        const rev = await axios.get('/location/reverse', { params: { lat: ll[0], lng: ll[1] } });
                        if (rev.data?.components?.postcode) {
                            this.fillPostalCode(rev.data.components.postcode);
                        }
                    }
                }
            } catch (e) {
                // Abaikan jika gagal fokus otomatis
            }
        },
        async locateFallback() {
            try {
                const { data } = await axios.get('/location/ip');
                if (data?.ok && data.lat && data.lon) {
                    const ll = [Number(data.lat), Number(data.lon)];
                    this.placeMarker(ll, this._icon, true);
                    this.map.setView(ll, data.source === 'ip' ? 14 : 12);
                    const msg = data.source === 'ip'
                        ? `GPS tidak tersedia — lokasi diperkirakan dari jaringan (${data.label}). Geser pin untuk lebih tepat.`
                        : `GPS tidak aktif — peta diarahkan ke ${data.label}. Cari lokasi atau klik peta untuk memilih titik.`;
                    Alpine.store('toast').push(msg, 'success', 5500);
                    return;
                }
            } catch (e) {
                // lanjut ke default
            }
            this.jumpTo(-6.175392, 106.827153, 'Jakarta Pusat');
        },
        locateMe() {
            if (this.locating) return;
            this.locating = true;

            if (!navigator.geolocation || !window.isSecureContext) {
                this.locateFallback().finally(() => (this.locating = false));
                return;
            }

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const ll = [pos.coords.latitude, pos.coords.longitude];
                    this.placeMarker(ll, this._icon, true);
                    this.map.setView(ll, 16);
                    Alpine.store('toast').push('Lokasi GPS Anda berhasil ditemukan.');
                    this.locating = false;
                },
                () => {
                    this.locateFallback().finally(() => (this.locating = false));
                },
                { enableHighAccuracy: false, timeout: 5000, maximumAge: 60000 },
            );
        },
        onQueryInput() {
            clearTimeout(this._searchTimer);
            const q = this.query.trim();
            if (q.length < 3) {
                this.results = [];
                return;
            }
            this._searchTimer = setTimeout(() => this.search(true), 400);
        },
        async search(silent = false) {
            if (this.query.trim().length < 2) return;
            this.searching = true;
            try {
                const { data } = await axios.get('/location/search', { params: { q: this.query.trim() } });
                this.results = Array.isArray(data) ? data : [];
                if (!this.results.length && !silent) {
                    Alpine.store('toast').push('Lokasi tidak ditemukan. Coba nama kecamatan atau kota.', 'error');
                }
            } catch (e) {
                if (!silent) Alpine.store('toast').push('Pencarian lokasi gagal. Coba klik langsung pada peta.', 'error');
            } finally {
                this.searching = false;
            }
        },
        pick(r) {
            const ll = [Number(r.lat), Number(r.lon)];
            this.placeMarker(ll, this._icon, false);
            this.detectedAddress = r.display_name || '';
            this.autoFillIfEmpty(this.detectedAddress);
            if (r.components) {
                this.detectedComponents = r.components;
                this.emitRegionDetected(r.components);
            } else {
                this.reverseGeocode(this.lat, this.lng);
            }
            this.map.setView(ll, 16);
            this.results = [];
        },
    }));

    /* ---------------- Pemilih wilayah Indonesia berjenjang ---------------- */
    const normRegion = (s) =>
        (s || '')
            .toLowerCase()
            .replace(/\bdaerah khusus ibukota\b/g, 'dki')
            .replace(/\bdaerah istimewa\b/g, 'di')
            .replace(/\b(kota administrasi|kabupaten administrasi|kabupaten|kota|kab\.?|kecamatan|kec\.?|kelurahan|desa)\b/g, '')
            .replace(/[^a-z0-9]+/g, ' ')
            .trim();

    const findBestRegion = (list, target) => {
        const needle = normRegion(target);
        if (!needle || !Array.isArray(list) || !list.length) return null;
        return (
            list.find((item) => normRegion(item.name) === needle) ||
            list.find((item) => normRegion(item.name).includes(needle) || needle.includes(normRegion(item.name))) ||
            null
        );
    };

    Alpine.data('regionPicker', (initial = {}) => ({
        provinces: [],
        regencies: [],
        districts: [],
        villages: [],
        provinceId: '',
        regencyId: '',
        districtId: '',
        villageId: '',
        provinceName: initial.province || '',
        cityName: initial.city || '',
        districtName: initial.district || '',
        villageName: initial.village || '',
        loaded: false,
        loading: false,
        init() {
            this.$el.closest('form')?.addEventListener('map-region-detected', (e) => {
                if (e.detail) this.applyFromMap(e.detail);
            });
        },
        async applyFromMap(c) {
            await this.ensureLoaded();
            if (c.postcode) {
                const postalInput = this.$el.closest('form')?.querySelector('input[name="postal_code"]');
                if (postalInput) postalInput.value = c.postcode;
            }
            const prov = findBestRegion(this.provinces, c.province);
            if (!prov) return;
            this.provinceId = prov.id;
            this.provinceName = prov.name;
            this.cityName = c.city || '';
            this.districtName = c.district || '';
            this.villageName = c.village || '';
            await this.loadRegencies(true);
        },
        async ensureLoaded() {
            if (this.loaded) return;
            this.loaded = true;
            this.loading = true;
            try {
                const { data } = await axios.get('/location/provinces');
                this.provinces = Array.isArray(data) ? data : [];
                if (this.provinceName) {
                    const match = findBestRegion(this.provinces, this.provinceName);
                    if (match) {
                        this.provinceId = match.id;
                        this.provinceName = match.name;
                        await this.loadRegencies(true);
                    }
                }
            } catch (e) {
                this.loaded = false;
            } finally {
                this.loading = false;
            }
        },
        async loadRegencies(hydrate = false) {
            this.regencies = [];
            this.districts = [];
            this.villages = [];
            if (!hydrate) {
                this.regencyId = '';
                this.districtId = '';
                this.villageId = '';
                this.cityName = '';
                this.districtName = '';
                this.villageName = '';
            }
            const p = this.provinces.find((x) => x.id === this.provinceId);
            this.provinceName = p ? p.name : '';
            if (!this.provinceId) return;
            try {
                const { data } = await axios.get(`/location/regencies/${this.provinceId}`);
                this.regencies = Array.isArray(data) ? data : [];
                if (hydrate && this.cityName) {
                    const match = findBestRegion(this.regencies, this.cityName);
                    if (match) {
                        this.regencyId = match.id;
                        this.cityName = match.name;
                        await this.loadDistricts(true);
                    } else {
                        this.regencyId = '';
                        this.cityName = '';
                        this.districtId = '';
                        this.districtName = '';
                        this.villageId = '';
                        this.villageName = '';
                    }
                }
            } catch (e) {}
        },
        async loadDistricts(hydrate = false) {
            this.districts = [];
            this.villages = [];
            if (!hydrate) {
                this.districtId = '';
                this.villageId = '';
                this.districtName = '';
                this.villageName = '';
            }
            const r = this.regencies.find((x) => x.id === this.regencyId);
            this.cityName = r ? r.name : '';
            if (!this.regencyId) return;
            if (!hydrate && this.cityName) this.syncMap([this.cityName, this.provinceName]);
            try {
                const { data } = await axios.get(`/location/districts/${this.regencyId}`);
                this.districts = Array.isArray(data) ? data : [];
                if (hydrate && this.districtName) {
                    const match = findBestRegion(this.districts, this.districtName);
                    if (match) {
                        this.districtId = match.id;
                        this.districtName = match.name;
                        await this.loadVillages(true);
                    } else {
                        this.districtId = '';
                        this.districtName = '';
                        this.villageId = '';
                        this.villageName = '';
                    }
                }
            } catch (e) {}
        },
        async loadVillages(hydrate = false) {
            this.villages = [];
            if (!hydrate) {
                this.villageId = '';
                this.villageName = '';
            }
            const d = this.districts.find((x) => x.id === this.districtId);
            this.districtName = d ? d.name : '';
            if (!this.districtId) return;
            if (!hydrate && this.districtName) this.syncMap([this.districtName, this.cityName, this.provinceName]);
            try {
                const { data } = await axios.get(`/location/villages/${this.districtId}`);
                this.villages = Array.isArray(data) ? data : [];
                if (hydrate && this.villageName) {
                    const match = findBestRegion(this.villages, this.villageName);
                    if (match) {
                        this.villageId = match.id;
                        this.villageName = match.name;
                    } else {
                        this.villageId = '';
                        this.villageName = '';
                    }
                }
            } catch (e) {}
        },
        onVillageChange() {
            const v = this.villages.find((x) => x.id === this.villageId);
            this.villageName = v ? v.name : '';
            if (this.villageName) this.syncMap([this.villageName, this.districtName, this.cityName]);
        },
        syncMap(parts) {
            const query = parts.filter(Boolean).join(', ');
            if (!query) return;
            this.$el.closest('form')?.dispatchEvent(new CustomEvent('map-focus-region', { detail: { query } }));
        },
    }));

    /* ---------------- Keranjang ---------------- */
    Alpine.data('cartPage', (initial) => ({
        items: initial, // [{id, store_id, price, quantity, stock, is_selected}]
        busy: false,
        get selected() {
            return this.items.filter((i) => i.is_selected);
        },
        get total() {
            return this.selected.reduce((s, i) => s + i.price * i.quantity, 0);
        },
        get selectedQty() {
            return this.selected.reduce((s, i) => s + i.quantity, 0);
        },
        get allSelected() {
            return this.items.length > 0 && this.items.every((i) => i.is_selected);
        },
        storeSelected(storeId) {
            const list = this.items.filter((i) => i.store_id === storeId);
            return list.length > 0 && list.every((i) => i.is_selected);
        },
        item(id) {
            return this.items.find((i) => i.id === id);
        },
        async patch(id, payload) {
            try {
                const { data } = await axios.patch(`/cart/${id}`, payload);
                Alpine.store('cart').count = data.cart_count;
                return true;
            } catch (e) {
                Alpine.store('toast').push(e.response?.data?.message || 'Gagal memperbarui keranjang.', 'error');
                return false;
            }
        },
        async toggle(id) {
            const it = this.item(id);
            it.is_selected = !it.is_selected;
            if (!(await this.patch(id, { is_selected: it.is_selected }))) it.is_selected = !it.is_selected;
        },
        async setQty(id, qty) {
            const it = this.item(id);
            qty = Math.max(1, Math.min(Number(qty) || 1, it.stock));
            const old = it.quantity;
            it.quantity = qty;
            if (!(await this.patch(id, { quantity: qty }))) it.quantity = old;
        },
        async toggleAll(storeId = null) {
            const target = storeId ? !this.storeSelected(storeId) : !this.allSelected;
            this.items.filter((i) => !storeId || i.store_id === storeId).forEach((i) => (i.is_selected = target));
            await axios.patch('/cart/select-all', { is_selected: target, store_id: storeId });
        },
        async remove(id) {
            try {
                const { data } = await axios.delete(`/cart/${id}`);
                this.items = this.items.filter((i) => i.id !== id);
                Alpine.store('cart').count = data.cart_count;
                document.getElementById('cart-item-' + id)?.remove();
                document.querySelectorAll('[data-store-group]').forEach((g) => {
                    if (!g.querySelector('[data-cart-item]')) g.remove();
                });
                Alpine.store('toast').push('Item dihapus dari keranjang.');
                if (!this.items.length) window.location.reload();
            } catch (e) {
                Alpine.store('toast').push('Gagal menghapus item.', 'error');
            }
        },
    }));

    /* ---------------- Checkout ---------------- */
    Alpine.data('checkoutPage', (opts) => ({
        addressId: opts.addressId,
        voucher: '',
        voucherInput: '',
        method: 'va_bca',
        notes: {},
        shippingServices: Object.fromEntries((opts.summary?.groups || []).map((g) => [g.store_id, g.shipping_service || 'reguler'])),
        summary: opts.summary,
        loading: false,
        async refresh() {
            this.loading = true;
            try {
                const { data } = await axios.post(opts.previewUrl, {
                    address_id: this.addressId,
                    voucher_code: this.voucher || null,
                    shipping_services: this.shippingServices,
                });
                this.summary = data;
                if (data.voucher_error) {
                    Alpine.store('toast').push(data.voucher_error, 'error');
                    this.voucher = '';
                }
            } catch (e) {
                Alpine.store('toast').push('Gagal menghitung ulang ringkasan.', 'error');
            } finally {
                this.loading = false;
            }
        },
        selectAddress(id) {
            this.addressId = id;
            this.refresh();
        },
        selectShipping(storeId, serviceCode) {
            this.shippingServices[storeId] = serviceCode;
            this.refresh();
        },
        async applyVoucher() {
            this.voucher = this.voucherInput.trim().toUpperCase();
            await this.refresh();
            if (this.summary.voucher) Alpine.store('toast').push('Voucher ' + this.summary.voucher.code + ' berhasil dipakai!');
        },
        removeVoucher() {
            this.voucher = '';
            this.voucherInput = '';
            this.refresh();
        },
        get canPay() {
            return this.addressId && this.method && !this.summary.errors.length && !this.loading;
        },
    }));

    /* ---------------- Countdown ---------------- */
    Alpine.data('countdown', (target) => ({
        left: '',
        init() {
            const tick = () => {
                const diff = Math.max(0, new Date(target).getTime() - Date.now());
                const h = Math.floor(diff / 3600000);
                const m = Math.floor((diff % 3600000) / 60000);
                const s = Math.floor((diff % 60000) / 1000);
                this.left = [h, m, s].map((n) => String(n).padStart(2, '0')).join(':');
            };
            tick();
            setInterval(tick, 1000);
        },
    }));

    /* ---------------- Render SVG QR Code dari qr_string ---------------- */
    Alpine.data('qrBox', (text) => ({
        svg: '',
        async init() {
            if (!text) return;
            try {
                this.svg = await QRCode.toString(text, {
                    type: 'svg',
                    margin: 1,
                    color: { dark: '#1C1917', light: '#FFFFFF' },
                });
            } catch (e) {
                this.svg = '';
            }
        },
    }));
});

window.Alpine = Alpine;
Alpine.start();
