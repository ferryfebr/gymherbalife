import './bootstrap';
import './pos';

import Alpine from 'alpinejs';

window.formatMoney = (value) => `Rp ${new Intl.NumberFormat('id-ID').format(Math.round(Number(value) || 0))}`;


window.menuOptionsForm = (variants = [], addons = []) => ({
    variants: variants.length > 0
        ? variants
        : [{ id: null, name: '', price: 0, cost: 0, is_active: true }],
    addons: Array.isArray(addons) ? addons : [],

    addVariant() {
        this.variants.push({ id: null, name: '', price: 0, cost: 0, is_active: true });
    },

    removeVariant(index) {
        if (this.variants.length > 1) {
            this.variants.splice(index, 1);
        }
    },

    addAddon() {
        this.addons.push({ id: null, name: '', price: 0, cost: 0, is_active: true });
    },

    removeAddon(index) {
        this.addons.splice(index, 1);
    },
});

window.Alpine = Alpine;

Alpine.start();



