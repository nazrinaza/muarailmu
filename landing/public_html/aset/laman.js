'use strict';
const $ = (s) => document.querySelector(s);
const tenang = matchMedia('(prefers-reduced-motion: reduce)').matches;
const tetikus = matchMedia('(hover: hover) and (pointer: fine)').matches;
const tanya = new URLSearchParams(location.search);

/* ---------- Kiraan detik ----------
   Masa Malaysia, tidak kira zon waktu pelawat.
   Pratonton: tambah ?detik=10 pada alamat untuk melihat pertukaran selepas 10 saat. */
const uji = Number(tanya.get('detik'));
const TAHUN_BAHARU = uji > 0 && uji <= 3600 ? Date.now() + uji * 1000 : Date.parse('2027-01-01T00:00:00+08:00');
const TAMAT_UCAPAN = Date.parse('2027-01-08T00:00:00+08:00');

function kira() {
    const baki = TAHUN_BAHARU - Date.now();
    if (baki <= 0) {
        $('#kiraan').hidden = true;
        if (Date.now() < TAMAT_UCAPAN) ucap();
        return;
    }
    const s = Math.ceil(baki / 1000);
    const nilai = { hari: Math.floor(s / 86400), jam: Math.floor(s / 3600) % 24, minit: Math.floor(s / 60) % 60, saat: s % 60 };
    for (const [unit, n] of Object.entries(nilai)) {
        const el = $(`[data-unit=${unit}]`);
        el.hidden = unit === 'hari' && n === 0;
        el.firstElementChild.textContent = unit === 'hari' ? n : String(n).padStart(2, '0');
    }
    $('#kiraan').hidden = false;
    setTimeout(kira, baki % 1000 || 1000);
}

function ucap() {
    const h1 = document.createElement('h1'), p = document.createElement('p'), kuat = document.createElement('strong');
    kuat.textContent = 'Selamat Tahun Baharu 2027';
    h1.append(kuat);
    p.textContent = 'Semoga tahun ini dipenuhi ilmu yang bermanfaat. Laman kami sedang disiapkan. Tinggalkan emel anda, dan kami akan beritahu apabila ia dibuka.';
    $('#sebelum').hidden = true;
    $('#selepas').replaceChildren(h1, p);
    document.body.classList.add('baru');
    bulu.raikan();
}

/* ---------- Bulu, angin dan dakwat ---------- */
const bulu = (() => {
    const hero = $('#hero');
    const kanvas = [$('#belakang'), $('#depan')];
    const ctx = kanvas.map((k) => k.getContext('2d'));
    const lapisan = [...document.querySelectorAll('[data-dalam]')];
    const rawak = (a, b) => a + Math.random() * (b - a);
    let L = 0, T = 0, kawanan = [], jejak = [], nampak = true, bingkai = 0, dahulu = 0;
    const kursor = { x: 0, y: 0, vx: 0, vy: 0, px: 0, py: 0, sx: 0, sy: 0 };

    /* Satu bulu: tangkai melengkung dan beratus helai halus, dengan beberapa belahan.
       Resolusi rendah (skala kecil) menjadikannya kabur, seperti di luar fokus kamera. */
    function lukis(skala, warna, lengkung) {
        const k = document.createElement('canvas');
        k.width = 200 * skala; k.height = 460 * skala;
        const c = k.getContext('2d');
        c.scale(skala, skala);
        const titik = (t) => [100 + lengkung * Math.sin(t * Math.PI * 0.55) - lengkung * 0.4, 445 - 425 * t];
        c.lineCap = 'round';
        for (const sisi of [-1, 1]) {
            let belah = 0;
            for (let i = 0; i < 330; i++) {
                const t = 0.16 + (i / 330) * 0.84;
                if (Math.random() < 0.02) belah = rawak(5, 15);
                belah *= 0.93;
                const lebar = (sisi < 0 ? 50 : 64) * Math.pow(Math.sin(Math.PI * Math.pow((t - 0.12) / 0.9, 0.72)), 0.7) || 0;
                const [x, y] = titik(t);
                const h = lebar * rawak(0.93, 1.03) - belah;
                if (h <= 1) continue;
                c.beginPath();
                c.moveTo(x, y);
                c.quadraticCurveTo(x + sisi * h * 0.55, y - h * 0.2, x + sisi * h, y - h * 0.85 + belah);
                c.strokeStyle = warna[i % warna.length];
                c.globalAlpha = rawak(0.42, 0.78);
                c.lineWidth = 1.5;
                c.stroke();
            }
        }
        c.globalAlpha = 0.95; c.strokeStyle = '#8C6D2C'; c.lineWidth = 2.4;
        c.beginPath();
        for (let t = 0; t <= 1; t += 0.05) c.lineTo(...titik(t));
        c.stroke();
        return k;
    }
    const krim = ['#E9D7AF', '#F7E7B6', '#DCC48E'], emas = ['#C8A241', '#E3C777', '#F7E7B6'];
    const gambar = [0.16, 0.8, 0.2].map((s, z) => [lukis(s, krim, 34), lukis(s, krim, -26), lukis(s, z ? emas : krim, 18)]);

    /* z: 0 jauh, 1 tengah, 2 dekat. Lebih dekat, lebih besar, laju dan peka. */
    const jenis = [{ tinggi: [46, 90], alfa: 0.3, laju: 9, dalam: 10 }, { tinggi: [105, 190], alfa: 0.62, laju: 17, dalam: 34 }, { tinggi: [260, 400], alfa: 0.2, laju: 30, dalam: 90 }];
    function cipta(z, y = rawak(-0.15, 1.1) * T) {
        const j = jenis[z];
        return { z, y, x: rawak(-0.05, 1.05) * L, h: rawak(...j.tinggi) * (L < 700 ? 0.7 : 1), g: gambar[z][Math.floor(rawak(0, 3))],
            sudut: rawak(0, 6.3), putar: rawak(-0.12, 0.12), fasa: rawak(0, 6.3), rentak: rawak(0.35, 0.7), vx: 0, vy: 0, vs: 0 };
    }

    function ukur() {
        const r = Math.min(devicePixelRatio || 1, 1.75), l = hero.clientWidth, t = hero.clientHeight;
        if (l === L && t === T) return;
        const baharu = l !== L;
        L = l; T = t;
        kanvas.forEach((k, i) => { k.width = L * r; k.height = T * r; ctx[i].setTransform(r, 0, 0, r, 0, 0); });
        if (baharu) {
            const n = L < 700 ? [9, 5, 1] : [20, 11, 3];
            kawanan = n.flatMap((bil, z) => Array.from({ length: bil }, () => cipta(z)));
        }
        if (tenang) lukisSemua(0);
    }

    function gerak(b, dt, masa) {
        const j = jenis[b.z];
        if (tetikus) { // Angin: gerakan kursor menolak bulu yang berhampiran
            const dx = b.x - kursor.x, dy = b.y - kursor.y, kuasa = Math.exp(-(dx * dx + dy * dy) / 42000) * (0.5 + b.z * 0.35);
            b.vx += kursor.vx * kuasa * 0.055; b.vy += kursor.vy * kuasa * 0.055; b.vs += kursor.vx * kuasa * 0.0007;
        }
        const seret = Math.exp(-1.5 * dt);
        b.vx *= seret; b.vy *= seret; b.vs *= seret;
        b.x += (Math.sin(masa * b.rentak + b.fasa) * j.laju * 1.3 + b.vx) * dt;
        b.y += (j.laju + b.vy) * dt;
        b.sudut += (b.putar + b.vs) * dt;
        const m = b.h;
        if (b.y > T + m && !(b.sekali && b.vy < 0)) { if (b.sekali) return false; b.y = -m; b.x = rawak(0, L); }
        if (b.y < -m * 3) b.y = -m;
        if (b.x < -m) b.x = L + m; else if (b.x > L + m) b.x = -m;
        return true;
    }

    /* Bulu di belakang teks dimalapkan beransur-ansur, supaya tulisan sentiasa jelas. */
    const terang = (b) => {
        const jarak = L > 860 ? b.x / L - 0.44 : 0.4 - b.y / T;
        return 0.3 + 0.7 * Math.min(1, Math.max(0, jarak * 8));
    };

    function lukisSemua(masa) {
        const skrol = scrollY;
        ctx.forEach((c) => c.clearRect(0, 0, L, T));
        for (const b of kawanan) {
            const c = ctx[b.z === 2 ? 1 : 0], j = jenis[b.z];
            c.save();
            c.translate(b.x - kursor.sx * j.dalam, b.y - kursor.sy * j.dalam + skrol * (0.42 - b.z * 0.3));
            c.rotate(b.sudut + Math.sin(masa * b.rentak + b.fasa) * 0.28);
            c.scale(0.55 + 0.45 * Math.cos(masa * b.rentak * 0.8 + b.fasa), 1); // berpusing pada tangkai
            c.globalAlpha = j.alfa * terang(b);
            const w = b.h * 200 / 460;
            c.drawImage(b.g, -w / 2, -b.h / 2, w, b.h);
            c.restore();
        }
        dakwat(ctx[1]);
        for (const el of lapisan) {
            const d = Number(el.dataset.dalam);
            el.style.transform = `translate3d(${-kursor.sx * d}px, ${-kursor.sy * d + skrol * el.dataset.skrol}px, 0)`;
        }
    }

    /* Kursor ialah mata pena: jejak dakwat emas yang menipis lalu hilang. */
    function dakwat(c) {
        const kini = performance.now();
        jejak = jejak.filter((p) => kini - p.t < 850);
        c.lineCap = 'round'; c.strokeStyle = '#E3C777';
        for (let i = 2; i < jejak.length; i++) {
            const a = jejak[i - 2], b = jejak[i - 1], d = jejak[i], umur = 1 - (kini - d.t) / 850;
            c.globalAlpha = umur * 0.75;
            c.lineWidth = 0.4 + umur * Math.max(1.8, 6 - Math.hypot(d.x - b.x, d.y - b.y) * 0.07);
            c.beginPath();
            c.moveTo((a.x + b.x) / 2, (a.y + b.y) / 2);
            c.quadraticCurveTo(b.x, b.y, (b.x + d.x) / 2, (b.y + d.y) / 2);
            c.stroke();
        }
        c.globalAlpha = 1;
    }

    function pusing(kini) {
        bingkai = requestAnimationFrame(pusing);
        const dt = Math.min((kini - dahulu) / 1000, 0.05);
        dahulu = kini;
        kursor.sx += (kursor.px - kursor.sx) * Math.min(1, dt * 3.5);
        kursor.sy += (kursor.py - kursor.sy) * Math.min(1, dt * 3.5);
        kawanan = kawanan.filter((b) => gerak(b, dt, kini / 1000));
        kursor.vx *= 0.8; kursor.vy *= 0.8;
        lukisSemua(kini / 1000);
    }
    function hidup() {
        cancelAnimationFrame(bingkai);
        if (tenang || !nampak || document.hidden) return;
        dahulu = performance.now();
        bingkai = requestAnimationFrame(pusing);
    }

    ukur();
    new ResizeObserver(ukur).observe(hero);
    new IntersectionObserver(([e]) => { nampak = e.isIntersecting; hidup(); }).observe(hero);
    document.addEventListener('visibilitychange', hidup);
    if (tetikus && !tenang) {
        hero.addEventListener('pointermove', (e) => {
            const x = e.clientX, y = e.clientY + scrollY;
            kursor.vx = x - kursor.x; kursor.vy = y - kursor.y;
            if (Math.hypot(kursor.vx, kursor.vy) > 300) { kursor.vx = kursor.vy = 0; jejak = []; } // baru masuk semula
            kursor.x = x; kursor.y = y;
            kursor.px = x / L - 0.5; kursor.py = y / T - 0.5;
            jejak.push({ x, y, t: performance.now() });
        });
        hero.addEventListener('pointerleave', () => { kursor.px = kursor.py = 0; });
    }

    /** Bulu emas naik dari bawah, kemudian gugur perlahan. */
    function raikan() {
        if (tenang) return;
        const n = L < 700 ? 26 : 60;
        for (let i = 0; i < n; i++) {
            const b = cipta(1, T + rawak(20, 160));
            kawanan.push(Object.assign(b, { g: gambar[1][2], h: b.h * rawak(0.55, 1), sekali: true, vy: -rawak(0.75, 1.75) * T, vx: rawak(-90, 90), vs: rawak(-3, 3) }));
        }
    }
    return { raikan };
})();

kira();

/* ---------- Newsletter ---------- */
const borang = $('#berita'), hasil = $('#hasil');
function papar(ok, mesej) {
    hasil.textContent = mesej;
    hasil.classList.toggle('ralat', !ok);
    borang.classList.toggle('siap', ok);
}
if (tanya.has('langgan')) {
    papar(tanya.get('langgan') === 'ok', tanya.get('langgan') === 'ok' ? 'Terima kasih. Emel anda sudah disimpan.' : 'Emel tidak dapat disimpan. Semak ejaan emel dan cuba lagi.');
}
borang.addEventListener('submit', async (e) => {
    e.preventDefault();
    const butang = borang.querySelector('button');
    butang.disabled = true;
    try {
        const r = await fetch(borang.action, { method: 'POST', body: new FormData(borang), headers: { Accept: 'application/json' } });
        const j = await r.json();
        papar(r.ok && j.ok, j.mesej);
    } catch {
        papar(false, 'Tiada sambungan ke laman. Sila cuba lagi.');
    }
    butang.disabled = false;
});
