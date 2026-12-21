{{--
    Aide interactive à la saisie d'un mot de passe : règles cochées en direct, jauge de robustesse,
    correspondance avec la confirmation, générateur, bouton d'envoi bloqué tant que tout n'est pas valide.
    Variables : $reglesDans (id d'un conteneur où déplacer la liste des règles, facultatif), $optionnel (true = champ facultatif, ex. modification d'un utilisateur), $pwd (id du champ nouveau mot de passe), $confirm (id de la confirmation),
                $current (id du mot de passe actuel, facultatif), $email / $nom (facultatifs : interdits dans le mot de passe)
    Les règles doivent rester identiques à App\Rules\StrongPassword.
--}}
@php $uid = 'pwc-' . $pwd; @endphp
<style>
    /* Un seul bouton « afficher/masquer » : on masque celui du navigateur (Edge/IE) */
    input[type=password]::-ms-reveal, input[type=password]::-ms-clear { display: none !important; }
    .pwc{margin-top:.4rem;font-family:inherit;font-size:.8rem}
    .pwc-bars{display:flex;gap:4px;margin-bottom:.35rem}
    .pwc-bars i{flex:1;height:5px;border-radius:3px;background:#e2e8f0;transition:background .2s}
    .pwc-label{font-weight:600;font-size:.76rem;margin-bottom:.25rem;color:#94a3b8}
    .pwc-list{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:1fr 1fr;gap:.05rem .75rem;font-size:.76rem}
    .pwc-list li{color:#94a3b8;transition:color .2s;white-space:nowrap}
    .pwc-list li i{margin-inline-end:.35rem}
    .pwc-list li.ok{color:#198754}
    .pwc-match{margin-top:.35rem;font-size:.78rem;min-height:1.1rem}
    .pwc-tools{margin-top:.35rem;display:flex;gap:.5rem;flex-wrap:wrap}
    .pwc-tools button{border:1px solid #cbd5e1;background:#fff;border-radius:6px;padding:.2rem .6rem;font-size:.75rem;color:#475569;cursor:pointer}
    .pwc-tools button:hover{background:#f1f5f9}
    @media (max-width:420px){.pwc-list{grid-template-columns:1fr}}
</style>

<div class="pwc" id="{{ $uid }}" dir="rtl">
    <div class="pwc-bars"><i></i><i></i><i></i><i></i></div>
    <div class="pwc-label" data-role="label">أدخل كلمة المرور</div>
    <ul class="pwc-list">
        <li data-rule="len"><i class="bi bi-circle"></i>12 حرفاً على الأقل</li>
        <li data-rule="lower"><i class="bi bi-circle"></i>حرف صغير (a-z)</li>
        <li data-rule="upper"><i class="bi bi-circle"></i>حرف كبير (A-Z)</li>
        <li data-rule="digit"><i class="bi bi-circle"></i>رقم (0-9)</li>
        <li data-rule="symbol"><i class="bi bi-circle"></i>رمز خاص (! @ # $ …)</li>
        <li data-rule="space"><i class="bi bi-circle"></i>بدون مسافات</li>
        <li data-rule="ident"><i class="bi bi-circle"></i>لا تحتوي على اسمك أو بريدك</li>
        <li data-rule="interdit"><i class="bi bi-circle"></i>لا تحتوي على « Entraide » أو اسم إقليم</li>
        @if(!empty($current))
            <li data-rule="diff"><i class="bi bi-circle"></i>مختلفة عن آخر كلمة مرور</li>
        @endif
    </ul>
    <div class="pwc-tools">
        <button type="button" data-role="generer"><i class="bi bi-magic me-1"></i>اقتراح كلمة مرور قوية</button>
        <button type="button" data-role="copier" style="display:none"><i class="bi bi-clipboard me-1"></i>نسخ</button>
    </div>
</div>

<script>
// Bouton œil (utilisé par onclick="togglePwd('id', this)")
window.togglePwd = window.togglePwd || function (id, btn) {
    const input = document.getElementById(id);
    if (!input) return;
    const montrer = input.type === 'password';
    input.type = montrer ? 'text' : 'password';
    const icone = btn && btn.querySelector('i');
    if (icone) icone.className = montrer ? 'bi bi-eye-slash' : 'bi bi-eye';
};

document.addEventListener('DOMContentLoaded', function () {
    const racine = document.getElementById(@json($uid));
    const pwd = document.getElementById(@json($pwd));
    const conf = document.getElementById(@json($confirm));
    const cur = @json(!empty($current)) ? document.getElementById(@json($current ?? '')) : null;
    const provinces = @json(\App\Rules\StrongPassword::provinces());
    const optionnel = @json(!empty($optionnel));
    const email = @json(strtolower((string) ($email ?? '')));
    const nom = @json(mb_strtolower((string) ($nom ?? '')));
    if (!racine || !pwd) return;

    // Liste des règles déplacée dans un autre bloc de la page (ex. « نصائح الأمان »)
    const cibleRegles = @json($reglesDans ?? null);
    const liste = racine.querySelector('.pwc-list');   // référence gardée : la liste peut quitter le conteneur
    if (cibleRegles) {
        const cible = document.getElementById(cibleRegles);
        if (cible && liste) {
            liste.style.gridTemplateColumns = '1fr';
            liste.style.gap = '.45rem';
            liste.style.fontSize = '.85rem';
            cible.appendChild(liste);
        }
    }

    const form = pwd.closest('form');
    const submit = form ? form.querySelector('[type=submit]') : null;
    const barres = racine.querySelectorAll('.pwc-bars i');
    const label = racine.querySelector('[data-role=label]');
    const local = email.split('@')[0];
    const COULEURS = ['#dc3545', '#fd7e14', '#ffc107', '#198754'];
    const NIVEAUX = ['ضعيفة جدًا', 'ضعيفة', 'متوسطة', 'قوية'];

    // Message de correspondance placé sous le champ de confirmation
    let match = null;
    if (conf) {
        match = document.createElement('div');
        match.className = 'pwc-match';
        const champ = conf.closest('.input-group, .input-wrap') || conf;
        champ.parentNode.insertBefore(match, champ.nextSibling);
    }

    function evaluer(v) {
        const vl = v.toLowerCase();
        return {
            len:    v.length >= 12,
            lower:  /[a-z]/.test(v),
            upper:  /[A-Z]/.test(v),
            digit:  /\d/.test(v),
            symbol: /[^A-Za-z0-9\s]/.test(v),
            space:  v.length > 0 && !/\s/.test(v),
            ident:  v.length > 0 && !(email && vl.includes(email)) && !(local.length >= 3 && vl.includes(local)) && !(nom.trim().length >= 3 && vl.includes(nom.trim())),
            interdit: v.length > 0 && !vl.includes('entraide') && !provinces.some(p => vl.includes(p)),
            diff:   !cur || (v.length > 0 && v !== cur.value),
        };
    }

    function maj() {
        const v = pwd.value;
        const r = evaluer(v);
        liste.querySelectorAll('[data-rule]').forEach(li => {
            const ok = !!r[li.dataset.rule];
            li.classList.toggle('ok', ok);
            li.querySelector('i').className = ok ? 'bi bi-check-circle-fill' : 'bi bi-circle';
        });

        // Robustesse : 4 critères de composition + longueur
        const compo = ['lower', 'upper', 'digit', 'symbol'].filter(k => r[k]).length;
        let score = 0;
        if (v.length) {
            score = Math.min(compo, 3) + (v.length >= 16 && compo === 4 ? 1 : 0);
            if (v.length < 12) score = Math.min(score, 1);
            score = Math.max(score, 1);
        }
        barres.forEach((b, i) => b.style.background = i < score ? COULEURS[score - 1] : '#e2e8f0');
        label.textContent = v.length ? 'قوة كلمة المرور : ' + NIVEAUX[score - 1] : 'أدخل كلمة المرور';
        label.style.color = v.length ? COULEURS[score - 1] : '#94a3b8';

        const reglesOk = ['len', 'lower', 'upper', 'digit', 'symbol', 'space', 'ident', 'interdit', 'diff'].every(k => r[k]);
        let confOk = true;
        if (conf) {
            if (!conf.value) {
                match.textContent = ''; confOk = false;
            } else if (conf.value === v) {
                match.innerHTML = '<span style="color:#198754"><i class="bi bi-check-circle-fill me-1"></i>كلمتا المرور متطابقتان</span>';
            } else {
                match.innerHTML = '<span style="color:#dc3545"><i class="bi bi-x-circle-fill me-1"></i>كلمتا المرور غير متطابقتين</span>';
                confOk = false;
            }
        }
        const curOk = !cur || cur.value.length > 0;
        const vide = optionnel && !v && !(conf && conf.value);   // champ facultatif laissé vide : rien à valider
        if (submit) {
            submit.disabled = vide ? false : !(reglesOk && confOk && curOk);
            submit.title = submit.disabled ? 'أكمل جميع الشروط لتفعيل الزر' : '';
        }
    }

    // Générateur : 16 caractères, au moins un de chaque catégorie, tirage cryptographique
    function aleatoire(n) {
        const a = new Uint32Array(1); let x;
        do { crypto.getRandomValues(a); x = a[0]; } while (x >= Math.floor(4294967296 / n) * n);
        return x % n;
    }
    function generer() {
        const jeux = ['abcdefghijkmnpqrstuvwxyz', 'ABCDEFGHJKLMNPQRSTUVWXYZ', '23456789', '!@#$%&*?-_+='];
        const tout = jeux.join('');
        const c = jeux.map(j => j[aleatoire(j.length)]);
        while (c.length < 16) c.push(tout[aleatoire(tout.length)]);
        for (let i = c.length - 1; i > 0; i--) { const j = aleatoire(i + 1); [c[i], c[j]] = [c[j], c[i]]; }
        return c.join('');
    }
    const btnCopier = racine.querySelector('[data-role=copier]');
    racine.querySelector('[data-role=generer]').addEventListener('click', () => {
        const mdp = generer();
        pwd.value = mdp; if (conf) conf.value = mdp;
        pwd.type = 'text'; if (conf) conf.type = 'text';      // visible pour pouvoir la noter
        document.querySelectorAll('button[onclick*="togglePwd"] i, .toggle-password i').forEach(i => {
            if (i.closest('.input-group, .input-wrap') && [pwd, conf].includes(i.closest('.input-group, .input-wrap').querySelector('input'))) i.className = 'bi bi-eye-slash';
        });
        btnCopier.style.display = '';
        maj();
    });
    btnCopier.addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(pwd.value); btnCopier.innerHTML = '<i class="bi bi-check2 me-1"></i>تم النسخ'; } catch (e) {}
    });

    [pwd, conf, cur].forEach(el => el && el.addEventListener('input', maj));
    maj();
});
</script>
