import './bootstrap';
import './pos';

import Alpine from 'alpinejs';

window.formatMoney = (value) => `Rp ${new Intl.NumberFormat('id-ID').format(Math.round(Number(value) || 0))}`;

const moneyDigits = (value) => String(value ?? '').replace(/\D/g, '');

const caretForDigits = (formatted, digitsBefore) => {
    if (digitsBefore <= 0) {
        return 0;
    }

    let seen = 0;

    for (let index = 0; index < formatted.length; index++) {
        if (/\d/.test(formatted[index])) {
            seen++;

            if (seen === digitsBefore) {
                return index + 1;
            }
        }
    }

    return formatted.length;
};

window.formatRupiahInput = (value) => {
    const digits = moneyDigits(value);

    return digits === '' ? '' : new Intl.NumberFormat('id-ID').format(Number(digits));
};

const formatMoneyField = (el) => {
    const caret = el.selectionStart ?? el.value.length;
    const digitsBefore = el.value.slice(0, caret).replace(/\D/g, '').length;

    el.value = window.formatRupiahInput(el.value);

    const position = caretForDigits(el.value, digitsBefore);
    el.setSelectionRange(position, position);
};

document.addEventListener('input', (event) => {
    const el = event.target;

    if (!(el instanceof HTMLInputElement) || !el.matches('[data-money]') || el.hasAttribute('x-money')) {
        return;
    }

    formatMoneyField(el);
});

document.addEventListener('submit', (event) => {
    if (!(event.target instanceof HTMLFormElement)) {
        return;
    }

    event.target.querySelectorAll('[data-money]').forEach((el) => {
        el.value = moneyDigits(el.value);
    });
}, true);

const initMoneyInputs = () => {
    document.querySelectorAll('[data-money]:not([x-money])').forEach((el) => {
        el.value = window.formatRupiahInput(el.value);
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMoneyInputs);
} else {
    initMoneyInputs();
}

Alpine.directive('money', (el, { expression }, { evaluate, effect }) => {
    el.type = 'text';
    el.setAttribute('inputmode', 'numeric');
    el.setAttribute('autocomplete', 'off');

    el.value = window.formatRupiahInput(evaluate(expression));

    el.addEventListener('input', () => {
        const caret = el.selectionStart ?? el.value.length;
        const digitsBefore = el.value.slice(0, caret).replace(/\D/g, '').length;
        const digits = moneyDigits(el.value);

        el.value = window.formatRupiahInput(digits);

        const position = caretForDigits(el.value, digitsBefore);
        el.setSelectionRange(position, position);

        Alpine.evaluate(el, `${expression} = ${digits === '' ? "''" : Number(digits)}`);
    });

    effect(() => {
        if (document.activeElement !== el) {
            el.value = window.formatRupiahInput(evaluate(expression));
        }
    });
});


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



