/* Graphes du tableau de bord — un seul moteur, un seul style.
   - canvas[data-donut]  : anneaux (même découpe, mêmes couleurs, légende HTML dans la carte)
   - canvas[data-chart]  : line | bar (vertical) | grouped (barres groupées)
   Les données viennent des attributs data-* posés par les partials _donut / _chart. */
(function () {
    if (typeof Chart === 'undefined') return;

    Chart.defaults.font.family = "'Segoe UI', Tahoma, Arial, sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#6b7280';

    const GRID = 'rgba(0,0,0,0.05)';
    const json = (el, k, d) => { try { return JSON.parse(el.dataset[k]); } catch (e) { return d; } };
    const somme = (a) => a.reduce((x, y) => x + (Number(y) || 0), 0);
    const hex2rgba = (h, a) => {
        const n = parseInt(h.replace('#', ''), 16);
        return `rgba(${n >> 16},${(n >> 8) & 255},${n & 255},${a})`;
    };
    const vide = (el) => {
        el.parentElement.innerHTML =
            '<div class="d-flex h-100 align-items-center justify-content-center text-muted small">لا توجد بيانات</div>';
    };
    /* coupe une étiquette longue en lignes de ~14 caractères (axe vertical) */
    const envelopper = (txt, max = 14) => {
        const mots = String(txt).split(' '), lignes = [];
        let cur = '';
        mots.forEach((m) => {
            if ((cur + ' ' + m).trim().length > max && cur) { lignes.push(cur); cur = m; }
            else cur = (cur + ' ' + m).trim();
        });
        if (cur) lignes.push(cur);
        return lignes;
    };
    const tooltip = { rtl: true, textDirection: 'rtl', padding: 10, cornerRadius: 8, boxPadding: 4 };
    const nombre = (v) => Number(v).toLocaleString('en-US');

    /* ───── Filtre par année des graphes d'évolution ─────
       Données : window.dashboardEvolution[nom] = { 'YYYY-MM-DD': total }.
       Affiche janvier → décembre ; année par défaut = la dernière année trouvée dans les données. */
    const MOIS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'ماي', 'يونيو', 'يوليوز', 'غشت', 'شتنبر', 'أكتوبر', 'نونبر', 'دجنبر'];
    const pad = (n) => String(n).padStart(2, '0');

    function brancherFiltres(canvas, chart) {
        const jours = (window.dashboardEvolution || {})[canvas.dataset.evolution] || {};
        const selAn = canvas.closest('.card-modern').querySelector('.evo-year');
        if (!selAn) return;

        const annees = new Set();
        Object.keys(jours).forEach((j) => annees.add(parseInt(j.slice(0, 4), 10)));
        if (!annees.size) annees.add(new Date().getFullYear());
        const liste = [...annees].sort((a, b) => b - a);

        selAn.innerHTML = liste.map((a) => `<option value="${a}">${a}</option>`).join('');
        selAn.value = String(liste[0]); // dernière année trouvée

        const sommeMois = (a, m) => {
            const pref = `${a}-${pad(m)}-`;
            let t = 0;
            for (const k in jours) if (k.startsWith(pref)) t += Number(jours[k]);
            return Math.round(t * 100) / 100;
        };

        const dessiner = () => {
            const an = parseInt(selAn.value, 10);
            chart.data.labels = MOIS;
            chart.data.datasets[0].data = MOIS.map((_, i) => sommeMois(an, i + 1));
            chart.update();
        };

        selAn.addEventListener('change', dessiner);
        dessiner();
    }

    /* ───── Filtre par année des graphes de répartition ─────
       data-par-annee = { année: valeurs } (barres) ou { année: [valeurs de chaque série] } (groupé).
       Valeur par défaut « الكل » = totaux d'origine du graphe. */
    function brancherAnnee(canvas, chart) {
        const parAnnee = json(canvas, 'parAnnee', {});
        const sel = canvas.closest('.card-modern').querySelector('.an-year');
        if (!sel) return;
        const totaux = chart.data.datasets.map((d) => d.data.slice());
        const annees = Object.keys(parAnnee).sort((a, b) => b - a);

        sel.innerHTML = '<option value="">الكل</option>' + annees.map((a) => `<option value="${a}">${a}</option>`).join('');
        sel.addEventListener('change', () => {
            const donnees = sel.value ? parAnnee[sel.value] : null;
            chart.data.datasets.forEach((d, i) => {
                d.data = !donnees ? totaux[i] : (chart.config.type === 'bar' && chart.data.datasets.length === 1 ? donnees : donnees[i]);
            });
            chart.update();
        });
    }

    /* ───── Anneaux ───── */
    document.querySelectorAll('canvas[data-donut]').forEach((canvas) => {
        const labels = json(canvas, 'labels', []);
        const values = json(canvas, 'values', []).map(Number);
        const colors = json(canvas, 'colors', []);
        if (!labels.length || somme(values) === 0) { vide(canvas); return; }

        new Chart(canvas, {
            type: 'doughnut',
            data: { labels, datasets: [{ data: values, backgroundColor: colors, borderWidth: 2, borderColor: '#fff', hoverOffset: 4 }] },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '68%',
                plugins: {
                    legend: { display: false },
                    tooltip: { ...tooltip, callbacks: { label: (c) => ` ${c.label} : ${nombre(c.parsed)} (${Math.round(c.parsed / somme(values) * 100)}%)` } },
                },
            },
        });
    });

    /* ───── Courbes / barres ───── */
    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        const type = canvas.dataset.chart;
        const couleur = canvas.dataset.color || '#378ADD';
        const money = canvas.dataset.format === 'money';
        const labels = json(canvas, 'labels', []);
        const series = json(canvas, 'series', null);
        const values = json(canvas, 'values', []).map(Number);
        const all = series ? series.flatMap((s) => s.values) : values;
        if (!canvas.dataset.evolution && (!labels.length || somme(all) === 0)) { vide(canvas); return; }

        const fmt = (v) => nombre(v) + (money ? ' د.م' : '');
        const scaleY = { beginAtZero: true, grid: { color: GRID }, border: { display: false },
            ticks: { precision: 0, callback: (v) => (money && v >= 1000 ? nombre(v / 1000) + 'k' : nombre(v)) } };
        const scaleX = { grid: { display: false }, border: { display: false } };
        let config;

        if (type === 'line') {
            config = {
                type: 'line',
                data: { labels, datasets: [{ data: values, borderColor: couleur, backgroundColor: hex2rgba(couleur, 0.12),
                    fill: true, tension: 0.35, borderWidth: 2.5, pointRadius: 3, pointHoverRadius: 5,
                    pointBackgroundColor: '#fff', pointBorderColor: couleur, pointBorderWidth: 2 }] },
                options: { scales: { x: scaleX, y: scaleY },
                    plugins: { legend: { display: false }, tooltip: { ...tooltip, callbacks: { label: (c) => ' ' + fmt(c.parsed.y) } } } },
            };
        } else if (type === 'bar') {
            /* barres verticales, étiquettes longues sur plusieurs lignes */
            config = {
                type: 'bar',
                data: { labels: labels.map((l) => envelopper(l)), datasets: [{ data: values, backgroundColor: hex2rgba(couleur, 0.85),
                    hoverBackgroundColor: couleur, borderRadius: 6, maxBarThickness: 44 }] },
                options: { indexAxis: 'x', scales: { x: { ...scaleX, ticks: { maxRotation: 0, autoSkip: false } }, y: scaleY },
                    plugins: { legend: { display: false }, tooltip: { ...tooltip, callbacks: {
                        title: (c) => labels[c[0].dataIndex], label: (c) => ' ' + fmt(c.parsed.y) } } } },
            };
        } else { /* grouped */
            const couls = json(canvas, 'colors', []);
            config = {
                type: 'bar',
                data: { labels: labels.map((l) => envelopper(l, 16)), datasets: series.map((s, i) => ({
                    label: s.name, data: s.values, backgroundColor: hex2rgba(couls[i] || couleur, 0.85),
                    hoverBackgroundColor: couls[i] || couleur, borderRadius: 5, maxBarThickness: 28 })) },
                options: { scales: { x: { ...scaleX, ticks: { maxRotation: 0, autoSkip: false } }, y: scaleY },
                    plugins: { legend: { position: 'top', rtl: true, labels: { usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 8, padding: 16 } },
                        tooltip: { ...tooltip, callbacks: { title: (c) => labels[c[0].dataIndex] } } } },
            };
        }

        config.options.responsive = true;
        config.options.maintainAspectRatio = false;
        config.options.interaction = { mode: 'index', intersect: false };
        const chart = new Chart(canvas, config);
        if (canvas.dataset.evolution) brancherFiltres(canvas, chart);
        if (canvas.dataset.parAnnee) brancherAnnee(canvas, chart);
    });
})();

/* Animation des chiffres dans les cartes statistiques.
   - 1er affichage de la carte : fondu + comptage progressif (opacité/translation + odomètre).
   - Une fois le comptage terminé : la carte rejoue automatiquement, toutes les
     FLIP_INTERVAL ms, l'effet "ساعة قلاّبة" (flip clock / panneau d'aéroport),
     chiffre par chiffre, tant qu'elle est visible à l'écran et que l'onglet est actif. */
(function () {
    const COUNT_DURATION = 1200; // ms
    const FLIP_INTERVAL = 10000; // ms 
    const els = document.querySelectorAll('.js-counter[data-count-to]');
    if (!els.length) return;

    /* ---- 1) Fondu + comptage ---- */
    function playFadeCount(wrapper, onDone) {
        const target = Number(wrapper.dataset.countTo) || 0;
        const numEl = wrapper.querySelector('.counter-num');
        wrapper.classList.remove('is-flipping');
        numEl.classList.remove('in');
        numEl.textContent = '0';
        void numEl.offsetWidth; // force reflow pour rejouer la transition CSS

        const start = performance.now();
        function frame(now) {
            const progress = Math.min((now - start) / COUNT_DURATION, 1);
            const eased = 1 - Math.pow(1 - progress, 3); // easeOutCubic
            numEl.textContent = Math.round(target * eased);
            if (progress < 1) {
                requestAnimationFrame(frame);
            } else {
                numEl.textContent = target;
                if (typeof onDone === 'function') onDone();
            }
        }
        numEl.classList.add('in');
        requestAnimationFrame(frame);
    }

    /* ---- 2) ساعة قلاّبة (flip clock) ---- */
    function playFlip(wrapper) {
        const target = String(Number(wrapper.dataset.countTo) || 0);
        const flipEl = wrapper.querySelector('.flip-num');
        wrapper.classList.add('is-flipping');

        // Construit les digits, tous partant de "0"
        flipEl.innerHTML = '';
        for (let i = 0; i < target.length; i++) {
            const box = document.createElement('span');
            box.className = 'flip-digit';
            box.innerHTML = '<span class="old">0</span><span class="new">0</span>';
            flipEl.appendChild(box);
        }

        const boxes = flipEl.querySelectorAll('.flip-digit');
        const steps = 6;
        let step = 0;
        const iv = setInterval(() => {
            step++;
            const progress = step / steps;
            const shown = Math.round(Number(target) * progress)
                .toString()
                .padStart(target.length, '0');

            shown.split('').forEach((d, i) => {
                const box = boxes[i];
                const oldEl = box.querySelector('.old');
                const newEl = box.querySelector('.new');
                if (oldEl.textContent !== d) {
                    newEl.textContent = d;
                    box.classList.remove('flipping');
                    void box.offsetWidth;
                    box.classList.add('flipping');
                    setTimeout(() => {
                        oldEl.textContent = d;
                        box.classList.remove('flipping');
                    }, 430);
                }
            });

            if (step >= steps) clearInterval(iv);
        }, 230);
    }

    /* ---- 3) Boucle automatique : rejoue le flip toutes les FLIP_INTERVAL ms ---- */
    function startAutoFlip(wrapper) {
        if (wrapper._flipTimer) return; // déjà démarrée pour cette carte

        wrapper._flipTimer = setInterval(() => {
            if (document.hidden) return; // onglet en arrière-plan : on économise le CPU

            const rect = wrapper.getBoundingClientRect();
            const viewportH = window.innerHeight || document.documentElement.clientHeight;
            const inView = rect.bottom > 0 && rect.top < viewportH;
            if (inView) playFlip(wrapper);
        }, FLIP_INTERVAL);
    }

    function playInitialAnimation(wrapper) {
        if (wrapper.dataset.played === '1') return;
        wrapper.dataset.played = '1';
        // Une fois le comptage terminé, on lance la boucle de rejeu automatique.
        playFadeCount(wrapper, () => startAutoFlip(wrapper));
    }

    if (!('IntersectionObserver' in window)) {
        // Repli : anime au chargement si l'API n'est pas dispo
        els.forEach((el) => playInitialAnimation(el));
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                playInitialAnimation(entry.target);
                observer.unobserve(entry.target); // le setInterval prend le relais
            }
        });
    }, { threshold: 0.4 });

    els.forEach((el) => observer.observe(el));
})();