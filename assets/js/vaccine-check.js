/* Vaccine check screens. Spec: VACCINE-CHECK-SPEC.md §3 and §7. The date rules are in vaccine-check-engine.js. */
(function () {
    var $ = function (id) { return document.getElementById(id); };
    if (!$('vkData')) return;
    var D = JSON.parse($('vkData').textContent), C = vpkCheck, box = $('vk');
    C.load(D.doses);

    var MON = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    var ONCE = { bcg: 1, opv0: 1, hepb0: 1, hpv: 1 }; // no later dose depends on the date
    var MAX_BOOK = 10; // the booking form's limit
    var now = new Date(), T = utc(now.getFullYear(), now.getMonth(), now.getDate()); // today on the parent's phone
    // cal: the one open date picker { id, pg: years page, y, m }
    var S = { step: 1, dob: null, girl: null, a: {}, epi: false, cal: { id: 'dob' } };

    function utc(y, m, d) { return new Date(Date.UTC(y, m, d)); }
    function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); }
    function my(x) { return MON[x.getUTCMonth()].slice(0, 3) + ' ' + x.getUTCFullYear(); }
    function fmt(x) { return x.getUTCDate() + ' ' + my(x); }
    function pl(n, w) { return n + ' ' + w + (n === 1 ? '' : 's'); }
    function tooOld() { return !!S.dob && C.add(S.dob, 3010) <= T; }
    function age() {
        var b = S.dob, m = (T.getUTCFullYear() - b.getUTCFullYear()) * 12 + T.getUTCMonth() - b.getUTCMonth();
        if (T.getUTCDate() < b.getUTCDate()) m--;
        if (m < 4) { var d = Math.round((T - b) / 864e5); return (d < 14 ? pl(d, 'day') : pl(Math.floor(d / 7), 'week')) + ' old'; }
        return (m < 24 ? pl(m, 'month') : pl(Math.floor(m / 12), 'year') + (m % 12 ? ' ' + pl(m % 12, 'month') : '')) + ' old';
    }
    function questions() { return C.questions(S.dob, S.girl, T); }
    function left() { return questions().filter(function (q) { return !S.a[q.v.k]; }).length; }

    // ---- date picker: year, month, then a month calendar ----
    function minOf(id) { return id === 'dob' ? utc(T.getUTCFullYear() - 95, 0, 1) : S.dob; }
    function valueOf(id) { return id === 'dob' ? S.dob : (S.a[id] || {}).last || null; }
    function btn(cls, id, act, label, o) { // o: { off, on, aria, press }
        o = o || {};
        return '<button type="button"' + (cls ? ' class="' + cls + (o.on ? ' on' : '') + '"' : o.on ? ' class="on"' : '') + ' id="' + id + '" data-act="' + act + '"'
            + (o.off ? ' disabled' : '') + (o.aria ? ' aria-label="' + esc(o.aria) + '"' : '') + (o.press === undefined ? '' : ' aria-pressed="' + !!o.press + '"') + '>' + label + '</button>';
    }
    function calendar(id, what) {
        var v = valueOf(id), c = S.cal, lo = minOf(id), h = '', g = '', cls = 'vk-g', i, x;
        if (!c || c.id !== id) return btn('vk-d', 'd_' + id, 'open|' + id, (v ? fmt(v) : 'Not chosen') + '<span>' + (v ? 'Change' : 'Choose') + '</span>', { aria: what + ': ' + (v ? fmt(v) + ', change' : 'choose') });
        var y0 = lo.getUTCFullYear(), y1 = T.getUTCFullYear(), y = c.y || (y0 === y1 ? y0 : 0);
        if (!y) {
            var hi = y1 - (c.pg || 0) * 12, from = Math.max(y0, hi - 11);
            h = '<b>' + (from === hi ? hi : from + ' to ' + hi) + '</b>';
            if (y1 - y0 > 11) h += btn('', 'cEarlier', 'pg|1', 'Earlier', { off: from <= y0, aria: 'Earlier years' }) + btn('', 'cLater', 'pg|-1', 'Later', { off: !c.pg, aria: 'Later years' });
            for (i = from; i <= hi; i++) g += btn('', 'cY' + i, 'y|' + i, i, { on: v && v.getUTCFullYear() === i });
        } else if (c.m === undefined) {
            h = '<b>Month</b>' + btn('', 'cYear', 'years|' + y, y, { aria: 'Change year, ' + y });
            for (i = 0; i < 12; i++) g += btn('', 'cM' + i, 'm|' + y + '|' + i, MON[i].slice(0, 3), { off: utc(y, i + 1, 0) < lo || utc(y, i, 1) > T, aria: MON[i], on: v && v.getUTCFullYear() === y && v.getUTCMonth() === i });
        } else {
            var m = c.m, first = utc(y, m, 1), last = utc(y, m + 1, 0), pad = (first.getUTCDay() + 6) % 7;
            cls += ' days';
            h = btn('', 'cPrev', 'mv|-1', '&lsaquo;', { off: first <= lo, aria: 'Previous month' }) + btn('', 'cMonth', 'y|' + y, MON[m].slice(0, 3), { aria: 'Change month, ' + MON[m] })
                + btn('', 'cYear', 'years|' + y, y, { aria: 'Change year, ' + y }) + btn('', 'cNext', 'mv|1', '&rsaquo;', { off: last >= T, aria: 'Next month' });
            g = ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'].map(function (d) { return '<span aria-hidden="true">' + d + '</span>'; }).join('');
            for (i = 0; i < pad; i++) g += '<span></span>';
            for (i = 1; i <= last.getUTCDate(); i++) {
                x = utc(y, m, i);
                g += btn('', 'cD' + i, 'day|' + (+x), i, { off: x < lo || x > T, aria: fmt(x), on: v && +v === +x });
            }
        }
        return '<div class="vk-cal" role="group" aria-label="' + esc(what) + '"><div class="vk-ch">' + h + '</div><div class="' + cls + '">' + g + '</div></div>';
    }

    // ---- step 1 ----
    function step1() {
        var o = tooOld();
        return '<div><p class="vk-step">Step 1 of 3</p><h1 tabindex="-1" id="vkH">Is your child missing any vaccines?</h1></div>'
            + '<p>Answer a few questions from the vaccine card and see what\'s overdue, what\'s due now and what comes next.</p>'
            + '<div class="vk-card"><h2>Child\'s date of birth</h2>' + calendar('dob', 'Child\'s date of birth')
            + (S.dob && !S.cal ? '<p class="vk-sm" role="status">' + age() + (o ? '. This check is for children under 10. For anyone older, <a href="https://wa.me/' + esc(D.wa) + '">message us on WhatsApp</a> or <a href="' + esc(D.adult) + '">book an adult visit</a>.' : '') + '</p>' : '')
            + '<h2>Girl or boy?</h2><div class="vk-two">' + btn('vk-o', 'sG', 'girl|1', 'Girl', { press: S.girl === true }) + btn('vk-o', 'sB', 'girl|0', 'Boy', { press: S.girl === false }) + '</div>'
            + '<p class="vk-sm">HPV vaccine is given to girls from age 9.</p></div>'
            + '<p class="vk-sm">For children up to 10 years. We don\'t ask for a name or number here. Your answers reach us only if you book or message us.</p>';
    }

    // ---- step 2 ----
    function step2() {
        var qs = questions(), n = left();
        return '<div><p class="vk-step">Step 2 of 3</p><h1 tabindex="-1" id="vkH">How many doses so far?</h1><p>' + age() + '. Only vaccines that matter at this age are listed.</p></div>'
            + btn('vk-epi', 'epi', 'epi', '<b>' + (S.epi ? 'All EPI vaccines done. Tap to undo.' : 'Had all the EPI vaccines? Tap here') + '</b><span class="vk-sm">Fills in the free government vaccines for this age</span>', { press: S.epi })
            + qs.map(function (q) {
                var v = q.v, k = v.k, a = S.a[k] || {}, i, o = [];
                if (v.rep) o = [[1, 'Yes'], [0, 'No']];
                else if (q.max === 1) o = [[1, 'Given'], [0, 'Not given']];
                else for (i = 0; i <= q.max; i++) o.push([i, String(i)]);
                if (v.had) o.push(['had', v.had]);
                o.push(['unsure', 'Not sure']);
                return '<div class="vk-card" role="group" aria-labelledby="q_' + k + '"><div><h2 id="q_' + k + '">' + esc(v.q || v.n) + '</h2><p class="vk-sm">'
                    + esc(v.rep ? 'Had it ' + v.rep + '?' : v.h ? v.p + '. ' + v.h : v.p === v.n ? 'Doses given' : v.p) + '</p></div><div class="vk-opts">'
                    + o.map(function (x) { return btn('vk-o', 'o_' + k + '_' + x[0], 'n|' + k + '|' + x[0], esc(x[1]), { press: a.n === x[0] }); }).join('') + '</div>'
                    + (a.n > 0 && !ONCE[k] ? '<p class="vk-sm">' + (a.about ? 'Last dose: usual EPI date used. Change it if the card is different.' : 'Date of last dose, if you know it') + '</p>' + calendar(k, v.n + ', date of last dose') : '')
                    + '</div>';
            }).join('')
            + (n && n < qs.length ? btn('vk-line dash', 'zero', 'zero', 'Had none of the rest') : '');
    }

    // ---- step 3 ----
    function five(i) { return i.v.k === 'combo' && i.no === 5; }
    function name(i) { return five(i) ? 'DTaP booster (5 years)' : i.v.n; }
    function dose(i) { return i.of > 1 && !five(i) ? 'dose ' + i.no + ' of ' + (i.v.k === 'combo' ? 4 : i.of) : ''; }
    function due(r) { return r.overdue.concat(r.due); }
    /** [ title, colour, note, [ [name, when, small text, dose] ] ] */
    function groups(r) {
        var yr = C.add(T, 412), out = [];
        function add(title, col, note, items) { if (items.length) out.push([title, col, note, items]); }
        function row(i, when) {
            var d = dose(i), p = five(i) ? 'Diphtheria, tetanus, whooping cough' : i.v.p === i.v.n ? '' : i.v.p;
            return [name(i), when, [d && d.charAt(0).toUpperCase() + d.slice(1), p].filter(Boolean).join('. '), d];
        }
        add('Overdue', 'red', '', r.overdue.map(function (i) { return row(i, 'since ' + my(i.date)); }));
        add('Due now', 'gold', '', r.due.map(function (i) { return row(i, 'now'); }));
        add('Coming up', 'blue', due(r).length ? 'If the vaccines above are given today.' : '', r.coming.filter(function (i) { return !i.date || i.date <= yr; })
            .map(function (i) { return row(i, i.date ? (i.about ? 'about ' : '') + fmt(i.date) : 'date to confirm'); }));
        add('Check the card', '', '', r.unsure.map(function (i) {
            return i.brand ? [i.v.n, '1 dose given', 'You may need 1 more dose. It depends on the brand and the age it was given.', ''] : [i.v.n, 'not sure', 'Send us a photo of the card and we\'ll tell you.', ''];
        }));
        add('Ask our doctor', '', '', r.ask.map(function (i) { return [i.v.n, 'not given', 'Usually given at birth. Our doctor will advise.', '']; }));
        add('Too old for this one', '', '', r.late.filter(function (i) { return C.add(i.end, 406) > T; }).map(function (i) { return [i.v.n, 'until ' + fmt(i.end), 'It can\'t be started after this age.', '']; }));
        add('Later', 'blue', '', r.coming.filter(function (i) { return i.date && i.date > yr; }).map(function (i) { return row(i, (i.about ? 'about ' : '') + my(i.date)); }));
        return out;
    }
    function result() { return C.check(S.dob, S.girl, T, S.a); }
    function step3() {
        var r = result(), n = due(r).length;
        return '<div><p class="vk-step">Step 3 of 3</p><h1 tabindex="-1" id="vkH">' + (n ? pl(n, 'vaccine') + (n === 1 ? ' is' : ' are') + ' due' : r.unsure.length || r.ask.length ? 'Nothing due from what you told us' : 'Your child is up to date')
            + '</h1><p>' + age() + '. Our doctor confirms every vaccine before it\'s given.</p></div>'
            + groups(r).map(function (g) {
                return '<section class="vk-grp ' + g[1] + '"><h2>' + g[0] + ' <span>' + g[3].length + '</span></h2>' + (g[2] ? '<p class="vk-sm">' + g[2] + '</p>' : '') + '<ul>'
                    + g[3].map(function (i) { return '<li><b>' + esc(i[0]) + '</b><em>' + esc(i[1]) + '</em>' + (i[2] ? '<span>' + esc(i[2]) + '</span>' : '') + '</li>'; }).join('') + '</ul></section>';
            }).join('')
            + (n > 2 ? '<p class="vk-sm">These don\'t all go in one visit. We usually give up to 2 injections and 1 oral vaccine at a time, and plan the rest with you.</p>' : '')
            + (n > MAX_BOOK ? '<p class="vk-sm">The booking form takes ' + MAX_BOOK + ' vaccines, so it opens with the ' + MAX_BOOK + ' most overdue.</p>' : '')
            + '<p class="vk-note">Tell us before booking if your child was born early, has allergies or weak immunity, or had a bad reaction to a vaccine. Their plan may be different.</p>'
            + btn('vk-line', 'wa', 'wa', 'Send this result on WhatsApp');
    }

    function message() {
        return 'Hi! I used the vaccine check for my ' + (S.girl ? 'daughter' : 'son') + ', born ' + fmt(S.dob) + '.\n\n' + groups(result()).filter(function (g) { return g[0] !== 'Later'; }).map(function (g) {
            return g[0] + ':\n' + g[3].map(function (i) { return '- ' + i[0] + (i[3] ? ', ' + i[3] : '') + ' (' + i[1] + ')'; }).join('\n');
        }).join('\n\n');
    }
    /** Codes and dates only: inc/vaccine-check.php checks them and writes the email wording. */
    function forEmail() {
        var r = result(), a = {}, rows = [];
        function iso(x) { return x ? x.toISOString().slice(0, 10) : ''; }
        questions().forEach(function (q) {
            var x = S.a[q.v.k];
            if (x) a[q.v.k] = [x.n, iso(x.last), x.about ? 1 : 0];
        });
        ['overdue', 'due', 'coming', 'unsure', 'ask', 'late'].forEach(function (g) {
            r[g].forEach(function (i) {
                if (g === 'late' && C.add(i.end, 406) <= T) return; // same as the page
                rows.push([g, i.v.k, i.no || 0, i.of || 0, iso(g === 'late' ? i.end : i.date), i.about || i.brand ? 1 : 0]);
            });
        });
        return { dob: iso(S.dob), g: S.girl ? 'Female' : 'Male', a: a, r: rows };
    }
    function book() { // same one-use hand-off as the /pricing calculator
        var items = due(result()).slice(0, MAX_BOOK).map(function (i) {
            var b = !five(i) && D.book[i.v.k];
            return b ? { vid: b[0], b: b[1] } : { text: name(i) };
        });
        try { sessionStorage.setItem('vpkBookCarry', JSON.stringify({ items: items, dob: S.dob.toISOString().slice(0, 10), gender: S.girl ? 'Female' : 'Male', check: forEmail() })); } catch (x) {}
        window.location.href = D.child;
    }

    // ---- drawing ----
    function draw(focus) {
        var act = document.activeElement, id = focus || (act && box.contains(act) ? act.id : '');
        box.innerHTML = S.step === 1 ? step1() : S.step === 2 ? step2() : step3();
        var n = S.step === 2 ? left() : 0, d = S.step === 3 ? due(result()).length : 0, nx = $('vkNext');
        $('vkBack').hidden = S.step === 1;
        nx.disabled = S.step === 1 ? !S.dob || tooOld() || S.girl === null : n > 0;
        nx.classList.toggle('book', S.step === 3 && d > 0); // gold means booking
        nx.textContent = S.step === 1 ? 'Start' : S.step === 2 ? (n ? pl(n, 'answer') + ' left' : 'See the result') : d ? 'Book ' + (d === 1 ? 'this vaccine' : 'these ' + Math.min(d, MAX_BOOK) + ' vaccines') : 'Start again';
        var el = id && $(id);
        if (!el && id && S.cal) el = box.querySelector('.vk-cal .on:not(:disabled)') || box.querySelector('.vk-g button:not(:disabled)');
        if (el) el.focus({ preventScroll: true });
    }
    function go(step) {
        S.step = step; S.cal = step === 1 && !S.dob ? { id: 'dob' } : null;
        draw('vkH');
        window.scrollTo(0, 0);
    }

    box.addEventListener('click', function (e) {
        var b = e.target.closest('[data-act]');
        if (!b) return;
        var p = b.getAttribute('data-act').split('|'), c = S.cal, k, a, x;
        switch (p[0]) {
        case 'open':
            x = valueOf(p[1]);
            S.cal = x ? { id: p[1], y: x.getUTCFullYear(), m: x.getUTCMonth() } : { id: p[1] };
            break;
        case 'pg': S.cal = { id: c.id, pg: (c.pg || 0) + +p[1] }; break;
        case 'years': S.cal = { id: c.id, pg: Math.floor((T.getUTCFullYear() - p[1]) / 12) }; break;
        case 'y': S.cal = { id: c.id, y: +p[1] }; break;
        case 'm': S.cal = { id: c.id, y: +p[1], m: +p[2] }; break;
        case 'mv': x = utc(c.y || T.getUTCFullYear(), c.m + +p[1], 1); S.cal = { id: c.id, y: x.getUTCFullYear(), m: x.getUTCMonth() }; break;
        case 'day':
            x = new Date(+p[1]); S.cal = null;
            if (c.id === 'dob') {
                if (!S.dob || +S.dob !== +x) { S.dob = x; S.a = {}; S.epi = false; } // another age, other questions
            } else S.a[c.id] = { n: S.a[c.id].n, last: x };
            return draw('d_' + c.id);
        case 'girl': S.girl = p[1] === '1'; break;
        case 'n':
            k = p[1]; a = S.a[k] || {}; x = /^\d+$/.test(p[2]) ? +p[2] : p[2];
            if (a.n !== x) S.a[k] = { n: x, last: null };
            if (c && c.id === k) S.cal = null;
            break;
        case 'epi':
            if (S.epi) Object.keys(S.a).forEach(function (q) { if (S.a[q].about) delete S.a[q]; });
            else { x = C.epi(S.dob, T); Object.keys(x).forEach(function (q) { S.a[q] = x[q]; }); }
            S.epi = !S.epi; S.cal = null;
            break;
        case 'zero': questions().forEach(function (q) { if (!S.a[q.v.k]) S.a[q.v.k] = { n: 0, last: null }; }); break;
        case 'wa':
            x = 'https://wa.me/' + D.wa + '?text=' + encodeURIComponent(message());
            if (!window.open(x, '_blank')) window.location.href = x;
            return;
        }
        draw();
        if (p[0] === 'zero') $('vkNext').focus({ preventScroll: true });
    });
    $('vkBack').addEventListener('click', function () { go(S.step - 1); });
    $('vkNext').addEventListener('click', function () {
        if (S.step < 3) return go(S.step + 1);
        if (due(result()).length) return book();
        S.dob = null; S.girl = null; S.a = {}; S.epi = false;
        go(1);
    });
    draw();
})();
