(() => {
    'use strict';

    // ---------------------------------------------------------------
    // Tela: 128x128, duas cores. Tudo é desenhado pixel a pixel com
    // fillRect em coordenadas inteiras, então nunca aparece meio-tom.
    // ---------------------------------------------------------------
    const SIZE = 128;
    const canvas = document.getElementById('screen');
    const ctx = canvas.getContext('2d');
    const css = getComputedStyle(document.documentElement);
    const BG = css.getPropertyValue('--lcd-bg').trim();
    const FG = css.getPropertyValue('--lcd-fg').trim();

    const rect = (x, y, w, h, color = FG) => {
        ctx.fillStyle = color;
        ctx.fillRect(x, y, w, h);
    };

    /** Desenha uma matriz de strings ('#' = pixel ligado). */
    const sprite = (rows, x, y, scale = 1) => {
        rows.forEach((row, j) => {
            for (let i = 0; i < row.length; i++) {
                if (row[i] === '#') rect(x + i * scale, y + j * scale, scale, scale);
            }
        });
    };

    // ---------------------------------------------------------------
    // Fonte 3x5 (maiúsculas, números e alguns sinais)
    // ---------------------------------------------------------------
    const G = (...r) => r;
    const FONT = {
        A: G('.#.', '#.#', '###', '#.#', '#.#'), B: G('##.', '#.#', '##.', '#.#', '##.'),
        C: G('.##', '#..', '#..', '#..', '.##'), D: G('##.', '#.#', '#.#', '#.#', '##.'),
        E: G('###', '#..', '##.', '#..', '###'), F: G('###', '#..', '##.', '#..', '#..'),
        G: G('.##', '#..', '#.#', '#.#', '.##'), H: G('#.#', '#.#', '###', '#.#', '#.#'),
        I: G('###', '.#.', '.#.', '.#.', '###'), J: G('..#', '..#', '..#', '#.#', '.#.'),
        K: G('#.#', '#.#', '##.', '#.#', '#.#'), L: G('#..', '#..', '#..', '#..', '###'),
        M: G('#.#', '###', '###', '#.#', '#.#'), N: G('##.', '#.#', '#.#', '#.#', '#.#'),
        O: G('.#.', '#.#', '#.#', '#.#', '.#.'), P: G('##.', '#.#', '##.', '#..', '#..'),
        Q: G('.#.', '#.#', '#.#', '##.', '.##'), R: G('##.', '#.#', '##.', '#.#', '#.#'),
        S: G('.##', '#..', '.#.', '..#', '##.'), T: G('###', '.#.', '.#.', '.#.', '.#.'),
        U: G('#.#', '#.#', '#.#', '#.#', '###'), V: G('#.#', '#.#', '#.#', '#.#', '.#.'),
        W: G('#.#', '#.#', '###', '###', '#.#'), X: G('#.#', '#.#', '.#.', '#.#', '#.#'),
        Y: G('#.#', '#.#', '.#.', '.#.', '.#.'), Z: G('###', '..#', '.#.', '#..', '###'),
        0: G('###', '#.#', '#.#', '#.#', '###'), 1: G('.#.', '##.', '.#.', '.#.', '###'),
        2: G('##.', '..#', '.#.', '#..', '###'), 3: G('##.', '..#', '.##', '..#', '##.'),
        4: G('#.#', '#.#', '###', '..#', '..#'), 5: G('###', '#..', '##.', '..#', '##.'),
        6: G('.##', '#..', '###', '#.#', '###'), 7: G('###', '..#', '.#.', '.#.', '.#.'),
        8: G('###', '#.#', '###', '#.#', '###'), 9: G('###', '#.#', '###', '..#', '##.'),
        '!': G('.#.', '.#.', '.#.', '...', '.#.'), '?': G('##.', '..#', '.#.', '...', '.#.'),
        '.': G('...', '...', '...', '...', '.#.'), ',': G('...', '...', '...', '.#.', '#..'),
        '-': G('...', '...', '###', '...', '...'), ':': G('...', '.#.', '...', '.#.', '...'),
        '/': G('..#', '..#', '.#.', '#..', '#..'),
        ' ': G('...', '...', '...', '...', '...'),
    };

    const normalize = (s) =>
        s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toUpperCase();

    const textWidth = (s, scale = 1) => normalize(s).length * 4 * scale - scale;

    const text = (s, x, y, scale = 1) => {
        let cx = x;
        for (const ch of normalize(s)) {
            sprite(FONT[ch] || FONT['?'], cx, y, scale);
            cx += 4 * scale;
        }
    };

    /** Quebra em linhas de no máximo `max` caracteres. */
    const wrap = (s, max) => {
        const lines = [];
        let line = '';
        for (const word of normalize(s).split(' ')) {
            const next = line ? `${line} ${word}` : word;
            if (next.length > max && line) { lines.push(line); line = word; }
            else line = next;
        }
        if (line) lines.push(line);
        return lines;
    };

    // ---------------------------------------------------------------
    // Sprites
    // ---------------------------------------------------------------
    const PET = [
        '................',
        '....#.#..#.#....',
        '...##########...',
        '...#........#...',
        '...#.##..##.#...',
        '...#.##..##.#...',
        '...#........#...',
        '...#..####..#...',
        '....#......#....',
        '.....######.....',
        '...##########...',
        '..#.########.#..',
        '..#.########.#..',
        '..#.########.#..',
        '....###..###....',
        '....###..###....',
    ];
    const EYES_CLOSED = ['...#........#...', '...#.##..##.#...'];
    const MOUTH = {
        neutral: ['...#..####..#...', '....#......#....'],
        happy:   ['...#.#....#.#...', '....#.####.#....'],
        sad:     ['...#..####..#...', '....#.#..#.#....'],
    };

    const ICONS = {
        food: [
            '...##...', '....#...', '.######.', '########',
            '########', '########', '.######.', '..#..#..',
        ],
        poop: [
            '...##...', '..####..', '..####..', '.######.',
            '.######.', '########', '########', '........',
        ],
        heart: [
            '.##..##.', '########', '########', '########',
            '.######.', '..####..', '...##...', '........',
        ],
        zzz: [
            '######..', '....#...', '...#....', '..#.....',
            '######..', '........', '........', '........',
        ],
        sparkle: [
            '...##...', '...##...', '...##...', '########',
            '########', '...##...', '...##...', '...##...',
        ],
    };

    const petRows = (mood, blink) => {
        const rows = [...PET];
        const eyesClosed = blink || mood === 'sleepy';
        if (eyesClosed) { rows[4] = EYES_CLOSED[0]; rows[5] = EYES_CLOSED[1]; }
        const mouth = MOUTH[mood === 'happy' ? 'happy' : (mood === 'sad' || mood === 'hungry') ? 'sad' : 'neutral'];
        rows[7] = mouth[0];
        rows[8] = mouth[1];
        return rows;
    };

    // ---------------------------------------------------------------
    // Estado e telas
    // ---------------------------------------------------------------
    let state = null;
    let view = 'home';           // 'home' | 'status'
    let frame = 0;
    let message = null;          // { text, until }
    let effect = null;           // { icon, until }
    let busy = false;

    const say = (t, ms = 3000) => { if (t) message = { text: t, until: Date.now() + ms }; };

    const alerts = () => {
        const s = state.stats;
        const list = [];
        if (s.hunger <= 20) list.push('food');
        if (s.bathroom >= 80) list.push('poop');
        if (s.tiredness >= 80) list.push('zzz');
        if (s.happiness <= 25) list.push('heart');
        return list;
    };

    const bar = (x, y, w, h, ratio) => {
        rect(x, y, w, h);
        rect(x + 1, y + 1, w - 2, h - 2, BG);
        const fill = Math.round((w - 4) * Math.max(0, Math.min(1, ratio)));
        if (fill > 0) rect(x + 2, y + 2, fill, h - 4);
    };

    const renderHome = () => {
        // alertas no canto superior esquerdo (piscam)
        if (frame % 2 === 0) {
            alerts().forEach((icon, i) => sprite(ICONS[icon], 3 + i * 10, 3));
        }
        text(`LV${state.level}`, SIZE - 3 - textWidth(`LV${state.level}`, 2), 3, 2);

        // bichinho
        const bob = frame % 2 === 0 ? 0 : 4;
        const blink = frame % 9 === 0;
        sprite(petRows(state.mood, blink), 32, 34 + bob, 4);
        rect(24, 102, 80, 1);

        if (state.mood === 'sleepy') sprite(ICONS.zzz, 94, 28 - bob, 3);

        // efeito da última ação
        if (effect && effect.until > Date.now()) {
            sprite(ICONS[effect.icon], 92, 38, 4);
        }

        // mensagem
        if (message && message.until > Date.now()) {
            const lines = wrap(message.text, 31).slice(0, 2);
            lines.forEach((l, i) => text(l, Math.floor((SIZE - textWidth(l)) / 2), 108 + i * 7));
        }
    };

    const renderStatus = () => {
        text(`NIVEL ${state.level}`, 4, 4, 2);
        bar(4, 20, SIZE - 8, 8, state.xp / state.xp_next);

        const rows = [
            ['FOME', state.stats.hunger],
            ['WC', state.stats.bathroom],
            ['FELIZ', state.stats.happiness],
            ['SONO', state.stats.tiredness],
        ];
        rows.forEach(([label, value], i) => {
            const y = 38 + i * 17;
            text(label, 4, y, 2);
            bar(48, y - 1, SIZE - 52, 12, value / 100);
        });

        text(state.name, 4, 118);
    };

    const render = () => {
        rect(0, 0, SIZE, SIZE, BG);
        if (!state) { text('CARREGANDO', 44, 60); return; }
        view === 'status' ? renderStatus() : renderHome();
    };

    // ---------------------------------------------------------------
    // Rede
    // ---------------------------------------------------------------
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    const request = async (method, url) => {
        const res = await fetch(url, {
            method,
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            credentials: 'same-origin',
        });
        if (!res.ok) throw new Error(res.status);
        return res.json();
    };

    const apply = (data) => {
        state = data;
        if (data.effect) effect = { icon: data.effect, until: Date.now() + 1500 };
        say(data.message);
    };

    const load = async () => {
        try { apply(await request('GET', '/pet')); }
        catch { say('Sem conexao...'); }
        render();
    };

    const act = async (action) => {
        if (!state || busy) return;

        if (action === 'status') {
            view = view === 'status' ? 'home' : 'status';
            if (view === 'status') await load();
            render();
            return;
        }

        view = 'home';
        busy = true;
        document.querySelectorAll('.btn').forEach((b) => (b.disabled = true));
        try { apply(await request('POST', `/pet/${action}`)); }
        catch { say('Algo deu errado.'); }
        busy = false;
        document.querySelectorAll('.btn').forEach((b) => (b.disabled = false));
        render();
    };

    // ---------------------------------------------------------------
    // Entrada
    // ---------------------------------------------------------------
    document.querySelectorAll('.btn').forEach((b) =>
        b.addEventListener('click', () => act(b.dataset.action)));

    document.addEventListener('keydown', (e) => {
        const btn = document.querySelector(`.btn[data-key="${e.key}"]`);
        if (btn && !e.repeat) act(btn.dataset.action);
    });

    // ---------------------------------------------------------------
    // Loop
    // ---------------------------------------------------------------
    setInterval(() => { frame++; render(); }, 500);
    setInterval(() => { if (!busy && view === 'home') load(); }, 30000);

    render();
    load();
})();
