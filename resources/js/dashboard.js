(function () {
    const data = window.dashboardChartData;
    if (!data || typeof Chart === 'undefined') return;

    const BLUE  = '#378ADD';
    const GREEN = '#639922';
    const AMBER = '#BA7517';
    const GRAY  = '#888780';
    const RED   = '#E24B4A';

    const { evoLabels, evoVals, affLabels, affVals, finLabels, finVals,
            dossActifs, dossJuges, dossTotal, pourVal, contreVal,
            avocatPresentVal, avocatAbsentVal,
            reclamEnCoursVal, reclamTraiteesVal, reclamClotureesVal,
            reclamTypeLabels, reclamTypeVals } = data;

    const dossHifd = Math.max(0, dossTotal - dossActifs - dossJuges);

    const defaults = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
    };

    /* Configuration globale Chart.js pour RTL */
    Chart.defaults.rtl = true;

    /* Évolution mensuelle dossiers */
    new Chart(document.getElementById('chartEvo'), {
        type: 'line',
        data: {
            labels: evoLabels,
            datasets: [{
                data: evoVals,
                borderColor: BLUE,
                backgroundColor: 'rgba(55,138,221,0.08)',
                borderWidth: 2,
                pointRadius: 3,
                pointBackgroundColor: BLUE,
                fill: true,
                tension: .35,
            }]
        },
        options: {
            ...defaults,
            scales: {
                x: { ticks: { font: { size: 10 }, maxRotation: 30 }, grid: { display: false } },
                y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } }, grid: { color: 'rgba(0,0,0,0.04)' } }
            }
        }
    });

    /* Dossiers par type d'affaire */
    new Chart(document.getElementById('chartAffaires'), {
        type: 'bar',
        data: {
            labels: affLabels,
            datasets: [{
                data: affVals,
                backgroundColor: BLUE,
                borderRadius: 6,
                borderSkipped: false,
            }]
        },
        options: {
            ...defaults,
            scales: {
                x: { ticks: { font: { size: 10 } }, grid: { display: false } },
                y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } }, grid: { color: 'rgba(0,0,0,0.04)' } }
            }
        }
    });

    /* Donut statuts */
    new Chart(document.getElementById('chartStatut'), {
        type: 'doughnut',
        data: {
            labels: ['نشطة', 'محكومة', 'محفوظة'],
            datasets: [{
                data: [dossActifs, dossJuges, dossHifd],
                backgroundColor: [BLUE, GREEN, GRAY],
                borderWidth: 0,
                hoverOffset: 5,
            }]
        },
        options: {
            cutout: '72%',
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
        }
    });

    /* Donut pour/contre */
    new Chart(document.getElementById('chartPourContre'), {
        type: 'doughnut',
        data: {
            labels: ['لصالح المؤسسة (مع)', 'ضد المؤسسة'],
            datasets: [{
                data: [pourVal, contreVal],
                backgroundColor: [GREEN, RED],
                borderWidth: 0,
                hoverOffset: 5,
            }]
        },
        options: {
            cutout: '72%',
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
        }
    });

    /* Donut présence de l'avocat dans les audiences */
    new Chart(document.getElementById('chartAvocatPresence'), {
        type: 'doughnut',
        data: {
            labels: ['حاضر', 'غائب'],
            datasets: [{
                data: [avocatPresentVal, avocatAbsentVal],
                backgroundColor: [GREEN, RED],
                borderWidth: 0,
                hoverOffset: 5,
            }]
        },
        options: {
            cutout: '72%',
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
        }
    });

    /* Donut réclamations par statut */
    new Chart(document.getElementById('chartReclamationsStatut'), {
        type: 'doughnut',
        data: {
            labels: ['قيد المعالجة', 'تمت المعالجة', 'مغلقة'],
            datasets: [{
                data: [reclamEnCoursVal, reclamTraiteesVal, reclamClotureesVal],
                backgroundColor: [AMBER, GREEN, GRAY],
                borderWidth: 0,
                hoverOffset: 5,
            }]
        },
        options: {
            cutout: '72%',
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
        }
    });

    /* Réclamations par type */
    new Chart(document.getElementById('chartReclamationsType'), {
        type: 'bar',
        data: {
            labels: reclamTypeLabels,
            datasets: [{
                data: reclamTypeVals,
                backgroundColor: BLUE,
                borderRadius: 6,
                borderSkipped: false,
            }]
        },
        options: {
            ...defaults,
            indexAxis: 'y',
            scales: {
                x: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } }, grid: { color: 'rgba(0,0,0,0.04)' } },
                y: { ticks: { font: { size: 10 } }, grid: { display: false } }
            }
        }
    });

    /* Évolution financière mensuelle */
    new Chart(document.getElementById('chartFinancesMensuel'), {
        type: 'line',
        data: {
            labels: finLabels,
            datasets: [{
                data: finVals,
                borderColor: GREEN,
                backgroundColor: 'rgba(99,153,34,0.08)',
                borderWidth: 2,
                pointRadius: 3,
                pointBackgroundColor: GREEN,
                fill: true,
                tension: .35,
            }]
        },
        options: {
            ...defaults,
            scales: {
                x: { ticks: { font: { size: 10 }, maxRotation: 30 }, grid: { display: false } },
                y: {
                    beginAtZero: true,
                    ticks: {
                        font: { size: 10 },
                        callback: v => v >= 1000000 ? (v / 1000000).toFixed(1) + 'M' : (v >= 1000 ? (v / 1000).toFixed(0) + 'K' : v)
                    },
                    grid: { color: 'rgba(0,0,0,0.04)' }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: c => ` ${Number(c.raw).toLocaleString('fr-MA')} درهم` } }
            }
        }
    });
})();

/* Graphes détaillés : générés à partir de <canvas data-detail data-type> et window.dashboardDetail */
(function () {
    const detail = window.dashboardDetail;
    if (!detail || typeof Chart === 'undefined') return;

    const PALETTE = ['#378ADD', '#639922', '#BA7517', '#E24B4A', '#7e22ce', '#0e9aa7', '#c2410c', '#888780', '#d946ef', '#0891b2'];
    const grid = { color: 'rgba(0,0,0,0.04)' };

    document.querySelectorAll('canvas[data-detail]').forEach((canvas) => {
        const serie = detail[canvas.dataset.detail];
        const type = canvas.dataset.type;
        const couleur = canvas.dataset.color || '#378ADD';
        const valeurs = serie ? (serie.series ? serie.series.flatMap((x) => x.values) : serie.values) : [];
        const total = valeurs.reduce((a, b) => a + b, 0);

        if (!serie || !serie.labels.length || total === 0) {
            canvas.parentElement.innerHTML =
                '<div class="d-flex h-100 align-items-center justify-content-center text-muted small">لا توجد بيانات</div>';
            return;
        }

        const base = { responsive: true, maintainAspectRatio: false };

        if (type === 'doughnut') {
            new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: serie.labels,
                    datasets: [{
                        data: serie.values,
                        backgroundColor: serie.labels.map((_, i) => PALETTE[i % PALETTE.length]),
                        borderWidth: 0,
                        hoverOffset: 5,
                    }],
                },
                options: {
                    ...base,
                    cutout: '62%',
                    plugins: {
                        legend: { display: true, position: 'bottom', rtl: true, labels: { boxWidth: 10, font: { size: 11 } } },
                        tooltip: {
                            callbacks: {
                                label: (c) => ` ${c.label} : ${c.raw} (${Math.round(c.raw / total * 100)}%)`,
                            },
                        },
                    },
                },
            });
            return;
        }

        if (type === 'grouped') {
            const couleurs = ['#0369a1', '#9d174d', '#c2410c'];
            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: serie.labels,
                    datasets: serie.series.map((x, i) => ({
                        label: x.name,
                        data: x.values,
                        backgroundColor: couleurs[i % couleurs.length],
                        borderRadius: 6,
                        borderSkipped: false,
                    })),
                },
                options: {
                    ...base,
                    plugins: { legend: { display: true, position: 'bottom', rtl: true, labels: { boxWidth: 10, font: { size: 11 } } } },
                    scales: {
                        x: { ticks: { font: { size: 10 } }, grid: { display: false } },
                        y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } }, grid },
                    },
                },
            });
            return;
        }

        const horizontal = type === 'hbar';
        const isLine = type === 'line';
        new Chart(canvas, {
            type: isLine ? 'line' : 'bar',
            data: {
                labels: serie.labels,
                datasets: [{
                    data: serie.values,
                    borderColor: couleur,
                    backgroundColor: isLine ? couleur + '14' : couleur,
                    borderWidth: isLine ? 2 : 0,
                    pointRadius: isLine ? 3 : 0,
                    pointBackgroundColor: couleur,
                    fill: isLine,
                    tension: .35,
                    borderRadius: isLine ? 0 : 6,
                    borderSkipped: false,
                }],
            },
            options: {
                ...base,
                indexAxis: horizontal ? 'y' : 'x',
                plugins: { legend: { display: false } },
                scales: horizontal
                    ? {
                        x: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } }, grid },
                        y: { ticks: { font: { size: 10 } }, grid: { display: false } },
                    }
                    : {
                        x: { ticks: { font: { size: 10 }, maxRotation: 30 }, grid: { display: false } },
                        y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } }, grid },
                    },
            },
        });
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