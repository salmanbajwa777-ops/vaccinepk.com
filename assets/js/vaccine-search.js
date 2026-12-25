/* Vaccine search used by the booking form and the pricing calculator
   (VACCINE-PICKER-SPEC.md §2.2). Printed inline by vaccinepk_search_js().
   Catalogue entry: { id, n: name, c: [types], age, a: [[alias, kind]], b: [[id, name, maker, price]] } */
window.vpkSearch = (function () {
    function key(s) { return String(s || '').toLowerCase().replace(/[^a-z0-9]/g, ''); }

    function lev(a, b) {
        var prev = [], cur, i, j;
        for (j = 0; j <= b.length; j++) prev[j] = j;
        for (i = 1; i <= a.length; i++) {
            cur = [i];
            for (j = 1; j <= b.length; j++) cur[j] = Math.min(prev[j] + 1, cur[j - 1] + 1, prev[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
            prev = cur;
        }
        return prev[b.length];
    }

    // Adds the normalised names to each vaccine. Call once per catalogue.
    function prepare(V) {
        V.forEach(function (v) {
            var names = [[v.n, '']];
            v.a.forEach(function (a) { names.push([a[0], a[1]]); });
            v.b.forEach(function (b) { names.push([b[1], 'Brand']); });
            v._n = names.map(function (x) { return [key(x[0]), x[0], x[1]]; }).filter(function (x) { return x[0]; });
        });
    }

    // type (child|adult|travel) ranks other types' vaccines lower; '' ranks all the same.
    function search(V, q, type) {
        var k = key(q);
        if (k.length < 2) return [];
        var digit = /\d/.test(k), out = [];
        V.forEach(function (v) {
            var best = null;
            v._n.forEach(function (x) {
                var nk = x[0], s = 0, kind = x[2];
                if (nk === k) s = 100;
                else if (nk.indexOf(k) === 0) s = 80;
                else if (k.length >= 3 && nk.indexOf(k) > 0) s = 60;
                else if (!digit && k.length >= 5 && (Math.abs(nk.length - k.length) <= 1 && lev(k, nk) <= 1 || k.length >= 6 && lev(k, nk.slice(0, k.length)) <= 1)) { s = 40; kind = 'Close spelling'; }
                if (s && kind === '') s += 1; // the vaccine's own name wins a tie
                if (s && (!best || s > best.s)) best = { s: s, n: x[1], kind: kind };
            });
            if (best) {
                if (type && v.c.indexOf(type) < 0) best.s -= 15;
                best.v = v;
                out.push(best);
            }
        });
        return out.sort(function (a, b) { return b.s - a.s; }).slice(0, 6);
    }

    return { key: key, prepare: prepare, search: search };
})();
