const $ = (selector, root = document) => root.querySelector(selector);

// Menu telefon
const toggle = $('[data-menu-toggle]');
const menu = $('#menu');
const setMenu = (open) => {
    toggle.setAttribute('aria-expanded', String(open));
    menu.classList.toggle('hidden', !open);
};
toggle?.addEventListener('click', () => setMenu(toggle.getAttribute('aria-expanded') !== 'true'));
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && toggle?.getAttribute('aria-expanded') === 'true') {
        setMenu(false);
        toggle.focus();
    }
});

// Troli: hantar apabila kuantiti ditukar
document.querySelectorAll('[data-autosubmit]').forEach((input) => {
    input.addEventListener('change', () => input.form.requestSubmit());
});

// Checkout: papar harga ikut negeri. Server tetap mengira semula semasa pesanan dibuat.
const checkout = $('[data-checkout]');
if (checkout) {
    const quotes = JSON.parse(checkout.dataset.quotes);
    const east = ['Sabah', 'Sarawak', 'Labuan'];
    const rm = (sen) => `RM${(sen / 100).toFixed(2)}`;

    const refresh = () => {
        const pickup = checkout.elements.delivery_method?.value === 'ambil';
        const state = checkout.elements.state.value;
        const region = !pickup && east.includes(state) ? 'timur' : 'barat';
        const { subtotal, shipping: rate } = quotes[region];
        const shipping = pickup ? 0 : rate;
        const known = pickup || state !== '';

        $('[data-address]').hidden = pickup;
        document.querySelectorAll('[data-line]').forEach((line) => {
            line.textContent = rm(line.dataset[region]);
        });
        $('[data-subtotal]').textContent = rm(subtotal);
        $('[data-shipping]').textContent = !known ? 'Pilih negeri' : shipping === null ? 'Belum ditetapkan' : shipping === 0 ? 'Percuma' : rm(shipping);
        $('[data-total]').textContent = known && shipping !== null ? rm(subtotal + shipping) : rm(subtotal);
        $('[data-pay]').textContent = known && shipping !== null ? `Bayar ${rm(subtotal + shipping)}` : 'Teruskan ke bayaran';
        $('[data-region-note]').hidden = !(region === 'timur' && quotes.timur.subtotal !== quotes.barat.subtotal);
    };

    checkout.addEventListener('change', refresh);
    checkout.addEventListener('submit', () => {
        $('[data-pay]').disabled = true;
        $('[data-pay]').textContent = 'Membuka halaman bayaran...';
    });
    window.addEventListener('pageshow', () => {
        $('[data-pay]').disabled = !('ready' in checkout.dataset);
        refresh();
    });
    $('[aria-invalid="true"]')?.focus();
}

// Pendaftaran program: elak hantar dua kali, dan sahkan sebelum batal
$('[data-once]')?.addEventListener('submit', (event) => {
    const button = $('[type="submit"]', event.target);
    button.disabled = true;
    window.addEventListener('pageshow', () => (button.disabled = false), { once: true });
});
$('[data-confirm]')?.addEventListener('submit', (event) => {
    if (!window.confirm(event.target.dataset.confirm)) event.preventDefault();
});
if (location.hash === '#daftar') $('#daftar [aria-invalid="true"]')?.focus();

// Hantar pelanggan ke SecurePay
$('[data-pay-form]')?.requestSubmit();

// Status pesanan: semak semula setiap 5 saat, maksimum 12 kali
const pending = $('[data-pending]');
if (pending) {
    const key = `semak-${pending.dataset.pending}`;
    const count = Number(sessionStorage.getItem(key) ?? 0);
    if (count < 12) {
        sessionStorage.setItem(key, String(count + 1));
        setTimeout(() => location.reload(), 5000);
    }
}

$('[data-print]')?.addEventListener('click', () => window.print());
