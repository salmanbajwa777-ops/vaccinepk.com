<?php
/**
 * Family price calculator at the top of /pricing. Spec: PRICING-CALCULATOR-SPEC.md (locked v1, 2026-12-25).
 * Vaccines, brands and prices come from vaccinepk_finder_catalogue(), the booking form's list.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** The shared search script, printed inline so page-speed plugins can't reorder it. */
function vaccinepk_search_js() {
    echo "<script>\n";
    readfile( get_template_directory() . '/assets/js/vaccine-search.js' );
    echo "</script>\n";
}

/**
 * Age choices: key => [ label, booking page, [ [ vaccine ID, preferred brand ID ] ] ].
 * Suggestions are what vaccine.pk ticked by default on 2026-12-25 (§3.2). Edit them here.
 */
function vaccinepk_calc_ages() {
    $bcg = [ 53, 0 ]; $opv = [ 56, 0 ]; $hepb = [ 54, 0 ];
    $hexa = [ 117, 335 ];  // Hexaxim
    $rota = [ 57, 165 ];   // Rotarix
    $pcv  = [ 58, 159 ];   // Prevenar 13
    $men  = [ 121, 271 ];  // Nimenrix
    $typ  = [ 55, 169 ];   // Typbar
    return [
        'birth'  => [ 'Birth', 'child', [ $bcg, $opv, $hepb ] ],
        'w6'     => [ '6 weeks', 'child', [ $hexa, $rota, $pcv ] ],
        'w10'    => [ '10 weeks', 'child', [ $hexa, $rota, $pcv ] ],
        'w14'    => [ '14 weeks', 'child', [ $hexa, $pcv ] ],
        'm9'     => [ '9 months', 'child', [ $men, $typ ] ],
        'child'  => [ 'Child over 1 year', 'child', [] ],
        'adult'  => [ 'Adult', 'adult', [] ],
        'travel' => [ 'Travel', 'travel', [] ],
    ];
}

function vaccinepk_render_pricing_calculator( $whatsapp_digits ) {
    $catalogue = vaccinepk_finder_catalogue();
    if ( ! $catalogue ) return; // no catalogue: the price list below still works

    $ages = [];
    foreach ( vaccinepk_calc_ages() as $k => $a ) $ages[] = [ $k, $a[0], $a[1], $a[2] ];

    $data = [
        'v'    => $catalogue,
        'ages' => $ages,
        'fees' => vaccinepk_visit_fees(),
        'wa'   => $whatsapp_digits,
        'book' => [
            'child'  => home_url( '/book-child-vaccination/' ),
            'adult'  => home_url( '/book-adult-vaccination/' ),
            'travel' => home_url( '/book-travel-vaccination/' ),
        ],
        // The 6-in-1 contains these; adding them for the same person shows a warning.
        'six'  => [ 'id' => 117, 'covers' => [ 115, 54, 313 ] ],
    ];
    ?>
<style>
.pc { max-width: 1040px; margin: 0 auto 56px; padding-top: 32px; color: #16232b; font-size: 16px; line-height: 1.5; }
.pc *, .pc-dlg * { box-sizing: border-box; min-width: 0; }
.pc h2 { font-size: clamp(1.7rem, 4vw, 2.3rem); font-weight: 700; color: #0a2a38; margin: 0 0 6px; }
.pc-lede { color: #4a575e; margin: 0 0 20px; }
.pc-cols { display: grid; gap: 16px; align-items: start; }
/* keep focused controls clear of the sticky header and the bottom bar */
.pc button, .pc select { scroll-margin: 130px 0 110px; }
.pc-p, .pc-sum { background: #fff; border: 1px solid #e7e0d3; border-radius: 16px; padding: 16px; box-shadow: 0 4px 20px rgba(0,0,0,.05); }
#pcPeople { display: grid; gap: 14px; }
.pc-ph { display: flex; justify-content: space-between; align-items: center; min-height: 44px; }
.pc h3, .pc-dlg h3 { font-size: 1.15rem; font-weight: 700; color: #0a2a38; margin: 0; }
.pc-x { border: 0; background: none; color: #c62828; font-size: 14px; font-weight: 600; min-height: 44px; padding: 0 4px; cursor: pointer; }
.pc select { width: 100%; min-height: 48px; padding: 8px 10px; border: 2px solid #e7e0d3; border-radius: 10px; background: #fff; color: #16232b; font-size: 16px; }
.pc select.bad { border-color: #c62828; }
.pc-err { color: #c62828; font-size: 14px; margin: 6px 0 0; }
.pc-tip { font-size: 14px; color: #4a575e; margin: 12px 0 0; }
.pc-it { display: grid; grid-template-columns: minmax(0,1fr) auto; gap: 0 12px; padding: 10px 0; border-bottom: 1px solid #e7e0d3; align-items: center; }
.pc-it b { overflow-wrap: anywhere; }
.pc-pr { font-weight: 700; text-align: right; white-space: nowrap; }
.pc-br { font-size: 14px; color: #4a575e; }
.pc-br select { width: auto; max-width: 100%; min-height: 44px; margin-top: 4px; border-width: 1px; }
.pc-it .pc-x { justify-self: end; }
.pc-warn { font-size: 14px; background: #fbf3e0; color: #7a5e14; border-radius: 10px; padding: 10px 12px; margin: 12px 0 0; }
.pc-pf { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-top: 12px; }
.pc-btn { min-height: 46px; padding: 8px 16px; border-radius: 10px; border: 2px solid #0b5c87; background: #fff; color: #0b5c87; font-weight: 700; cursor: pointer; }
.pc-btn:hover { background: #eaf2f6; }
.pc-btn:disabled { opacity: .5; cursor: default; }
#pcAdd { width: 100%; margin-top: 14px; min-height: 54px; border-style: dashed; }
.pc-sum dl { margin: 10px 0 0; display: grid; grid-template-columns: minmax(0,1fr) auto; gap: 8px 12px; }
.pc-sum dt { color: #4a575e; font-weight: 400; }
.pc-sum dd { margin: 0; text-align: right; font-weight: 600; }
.pc-sum dt.t, .pc-sum dd.t { border-top: 2px solid #e7e0d3; padding-top: 10px; font-size: 1.15rem; font-weight: 700; color: #0a2a38; }
.pc-sum p { font-size: 14px; color: #4a575e; margin: 12px 0 0; }
.pc-bar { position: sticky; bottom: 0; z-index: 500; background: #0a2a38; color: #fff; padding: 12px 20px calc(12px + env(safe-area-inset-bottom)); box-shadow: 0 -8px 30px rgba(0,0,0,.2); }
.pc-bar > div { max-width: 1040px; margin: 0 auto; display: flex; gap: 12px; align-items: center; }
.pc-bt { flex: 1; font-size: 14px; line-height: 1.3; }
.pc-bt b { display: block; font-size: 1.25rem; color: #e6c479; }
#pcBook { border: 0; border-radius: 50px; background: #c9a24b; color: #0a2a38; font-weight: 800; font-size: 15px; min-height: 50px; padding: 0 20px; cursor: pointer; }
#pcBook:disabled { opacity: .5; cursor: default; }
.pc-dlg { margin: auto; border: 0; padding: 16px; background: #fff; color: #16232b; width: min(620px, 100%); height: min(680px, 90vh); border-radius: 16px; overflow-y: auto; }
.pc-dlg::backdrop { background: rgba(0,0,0,.6); }
.pc-dh { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; }
.pc-dh button { border: 0; background: none; color: #0b5c87; font-weight: 700; min-height: 44px; padding: 0 8px 0 0; cursor: pointer; }
#pcQ { width: 100%; min-height: 50px; padding: 10px 14px; border: 2px solid #0b5c87; border-radius: 10px; background: #fff; color: #16232b; font-size: 16px; }
.pc-r { padding: 14px 0; border-bottom: 1px solid #e7e0d3; }
.pc-r small { font-size: 12px; font-weight: 600; background: #fbf3e0; color: #7a5e14; padding: 2px 8px; border-radius: 20px; margin-left: 6px; }
.pc-opt { display: flex; justify-content: space-between; gap: 12px; align-items: center; width: 100%; min-height: 50px; margin-top: 8px; padding: 8px 12px; text-align: left; border: 2px solid #e7e0d3; border-radius: 10px; background: #fafafa; color: #16232b; cursor: pointer; }
.pc-opt:hover { border-color: #0b5c87; background: #eaf2f6; }
.pc-opt em { font-style: normal; font-weight: 700; color: #7a5e14; white-space: nowrap; }
.pc :focus-visible, .pc-dlg :focus-visible, #pcBook:focus-visible { outline: 3px solid #0b5c87; outline-offset: 2px; }
#pcBook:focus-visible { outline-color: #fff; }
@media (min-width: 860px) { .pc-cols { grid-template-columns: minmax(0,1fr) 330px; } .pc-sum { position: sticky; top: 110px; } }
/* lift the floating WhatsApp + back-to-top buttons above the bottom bar; hide them on phones, as the booking form does */
.floating-whatsapp, #backToTop { bottom: 96px !important; }
@media (max-width: 700px) {
    .pc-dlg { width: 100vw; max-width: none; height: 100dvh; max-height: none; margin: 0; border-radius: 0; }
    .pc-bar { padding-inline: 16px; }
    .floating-whatsapp, #backToTop { display: none !important; }
}
</style>

<section class="pc" id="pc" aria-labelledby="pcTitle">
    <h2 id="pcTitle">What will it cost?</h2>
    <p class="pc-lede">Add each person, pick their age and get one total for the visit.</p>
    <div class="pc-cols">
        <div>
            <div id="pcPeople"></div>
            <button type="button" class="pc-btn" id="pcAdd">+ Add another person</button>
        </div>
        <div class="pc-sum"><h3>Your estimate</h3><dl id="pcSum"></dl><p id="pcNote"></p></div>
    </div>
    <script type="application/json" id="pcData"><?php echo wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE ); // phpcs:ignore -- hex-escaped JSON ?></script>
</section>

<dialog class="pc-dlg" id="pcFind" aria-label="Find a vaccine">
    <div class="pc-dh"><button type="button" id="pcBack">&larr; Back</button><h3>Find a vaccine</h3></div>
    <input type="search" id="pcQ" autocomplete="off" enterkeyhint="search" placeholder="Search: hexa, typhoid, MMR…" aria-label="Search vaccines">
    <div id="pcRes"></div>
</dialog>
<?php
}

/** Bottom bar + script. Print it after the price list so the bar stays in view through the whole page. */
function vaccinepk_render_pricing_calculator_bar() {
    if ( ! vaccinepk_finder_catalogue() ) return;
    ?>
<div class="pc-bar" id="pcBar"><div>
    <span class="pc-bt" id="pcBt" aria-live="polite"></span>
    <button type="button" id="pcBook">Book now</button>
</div></div>
<?php vaccinepk_search_js(); ?>
<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };
    if (!$('pcData')) return;
    var D = JSON.parse($('pcData').textContent), V = D.v, byId = {}, brandV = {};
    var MAX_PEOPLE = 10, MAX_ITEMS = 10;
    V.forEach(function (v) { byId[v.id] = v; v.b.forEach(function (b) { brandV[b[0]] = v.id; }); });
    vpkSearch.prepare(V);

    // person: { age: key | '', it: [ { vid, b: brand id | 0, s: suggested } | { text } ], bad }
    var P = [{ age: '', it: [] }], cur = 0;

    function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); }
    function rs(n) { return 'Rs ' + Number(n).toLocaleString('en-US'); }
    function pl(n, one, many) { return n + ' ' + (n === 1 ? one : many); }
    function ageOf(p) { return D.ages.filter(function (a) { return a[0] === p.age; })[0] || null; }
    function brand(i) { return i.vid && i.b ? byId[i.vid].b.filter(function (b) { return b[0] === i.b; })[0] : null; }
    function price(i) { var b = brand(i); return b ? b[3] : 0; }
    function name(i) { return i.vid ? byId[i.vid].n : i.text; }
    function sum(items) { return items.reduce(function (t, i) { return t + price(i); }, 0); }

    function suggested(age) {
        var a = ageOf({ age: age });
        return (a ? a[3] : []).filter(function (s) { return byId[s[0]]; }).map(function (s) {
            var bs = byId[s[0]].b, has = bs.some(function (b) { return b[0] === s[1]; });
            return { vid: s[0], b: has ? s[1] : (bs.length ? bs[0][0] : 0), s: true };
        });
    }

    function visitFee(n) { return n < 1 ? 0 : n < 2 ? D.fees.one : n < 5 ? D.fees.few : D.fees.many; }

    function calc() {
        var act = P.filter(function (p) { return p.it.length; });
        var all = act.reduce(function (l, p) { return l.concat(p.it); }, []);
        var c = { act: act, n: act.length, cnt: all.length, vac: sum(all) };
        c.tr = act.filter(function (p) { return p.age === 'travel'; }).length;
        c.conf = all.filter(function (i) { return !price(i); }).length;
        c.big = c.n > 6;
        c.fee = c.big ? 0 : visitFee(c.n - c.tr);
        c.tfee = c.big ? 0 : c.tr * D.fees.travel;
        c.total = (c.tfee ? 'about ' : '') + rs(c.vac + c.fee + c.tfee) + (c.conf || c.big ? '+' : '');
        return c;
    }

    function itemHtml(i, x, k) {
        var bs = i.vid ? byId[i.vid].b : [], b = brand(i), pr = price(i);
        var br = bs.length > 1
            ? '<select id="pcB' + x + '_' + k + '" data-x="' + x + '" data-br="' + k + '" aria-label="Brand of ' + esc(name(i)) + '">' + bs.map(function (o) { return '<option value="' + o[0] + '"' + (o[0] === i.b ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; }).join('') + '</select>'
            : b ? esc(b[1]) : 'We\'ll call with the price';
        return '<div class="pc-it"><b>' + esc(name(i)) + '</b><span class="pc-pr">' + (pr ? rs(pr) : 'To confirm') + '</span><span class="pc-br">' + br + '</span>'
            + '<button type="button" class="pc-x" data-x="' + x + '" data-rm="' + k + '" aria-label="Remove ' + esc(name(i)) + '">Remove</button></div>';
    }

    function personHtml(p, x) {
        var a = ageOf(p);
        var twice = p.it.some(function (i) { return i.vid === D.six.id; })
            ? p.it.filter(function (i) { return D.six.covers.indexOf(i.vid) >= 0; }).map(name) : [];
        var tip = p.it.some(function (i) { return i.s; }) ? 'Usual vaccines for this age. Remove any already given.' : (a && !p.it.length ? 'Add the vaccines this person needs.' : '');
        return '<section class="pc-p"><div class="pc-ph"><h3>Person ' + (x + 1) + '</h3>'
            + (P.length > 1 ? '<button type="button" class="pc-x" data-del="' + x + '" aria-label="Remove person ' + (x + 1) + '">Remove person</button>' : '') + '</div>'
            + '<select id="pcAge' + x + '" class="' + (p.bad ? 'bad' : '') + '" data-age="' + x + '" aria-label="Age of person ' + (x + 1) + '"><option value="">Choose age</option>'
            + D.ages.map(function (g) { return '<option value="' + g[0] + '"' + (g[0] === p.age ? ' selected' : '') + '>' + esc(g[1]) + '</option>'; }).join('') + '</select>'
            + (p.bad ? '<p class="pc-err">Choose this person\'s age.</p>' : '')
            + (tip ? '<p class="pc-tip">' + tip + '</p>' : '')
            + p.it.map(function (i, k) { return itemHtml(i, x, k); }).join('')
            + (twice.length ? '<p class="pc-warn">The 6-in-1 already covers ' + esc(twice.join(', ')) + '. You may be paying twice.</p>' : '')
            + (a || p.it.length ? '<div class="pc-pf"><button type="button" class="pc-btn" data-find="' + x + '"' + (p.it.length >= MAX_ITEMS ? ' disabled' : '') + '>+ Add vaccine</button>'
                + (p.it.length ? '<b>' + (sum(p.it) ? rs(sum(p.it)) + (p.it.some(function (i) { return !price(i); }) ? '+' : '') : 'To confirm') + '</b>' : '') + '</div>' : '')
            + '</section>';
    }

    function draw() {
        $('pcPeople').innerHTML = P.map(personHtml).join('');
        $('pcAdd').style.display = P.length >= MAX_PEOPLE ? 'none' : '';

        var c = calc();
        function row(a, b, t) { return '<dt' + (t ? ' class="t"' : '') + '>' + a + '</dt><dd' + (t ? ' class="t"' : '') + '>' + b + '</dd>'; }
        $('pcSum').innerHTML = !c.cnt ? row('No vaccines added yet', '')
            : row(pl(c.cnt, 'vaccine', 'vaccines'), c.vac ? rs(c.vac) + (c.conf ? '+' : '') : 'To confirm')
            + (c.big ? row('Visit fee', 'We\'ll confirm') : (c.fee ? row('Visit fee, ' + pl(c.n - c.tr, 'person', 'people'), rs(c.fee)) : '')
                + (c.tfee ? row('Travel fee, ' + pl(c.tr, 'traveller', 'travellers'), 'about ' + rs(c.tfee)) : ''))
            + row('Total', c.total, true);
        var note = [];
        if (c.conf) note.push(c.conf === 1 ? '1 vaccine has no price yet. We\'ll call you with it.' : c.conf + ' vaccines have no price yet. We\'ll call you with them.');
        if (c.big) note.push('For 7 or more people we\'ll confirm the visit fee by phone.');
        if (c.tfee) note.push('Travel fees vary. We\'ll confirm yours by phone.');
        if (!note.length && c.cnt) note.push('One visit fee covers everyone vaccinated in the same visit.');
        $('pcNote').textContent = note.join(' ');
        $('pcBt').innerHTML = c.cnt ? pl(c.n, 'person', 'people') + ', ' + pl(c.cnt, 'vaccine', 'vaccines') + '<b>' + c.total + '</b>' : 'Add a vaccine to see the total';
        $('pcBook').textContent = c.n > 1 ? 'Book on WhatsApp' : 'Book now';
        $('pcBook').disabled = !c.cnt || (c.n > 1 && !D.wa);
        drawCards();
    }

    /* ---- price list below: "Add to calculator" ---- */
    var cardBtns = [].slice.call(document.querySelectorAll('.vc-add-calc'));
    function drawCards() {
        if (cur >= P.length) cur = P.length - 1;
        cardBtns.forEach(function (btn) {
            var id = +btn.getAttribute('data-brand'), on = P[cur].it.some(function (i) { return i.b === id; });
            btn.style.display = brandV[id] ? '' : 'none';
            btn.textContent = on ? '✓ Added for person ' + (cur + 1) : '+ Add to calculator';
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            btn.closest('.vc-card').classList.toggle('vc-card-selected', on);
        });
    }
    function put(p, vid, b) {
        var ex = p.it.filter(function (i) { return i.vid === vid; })[0];
        if (ex) ex.b = b;
        else if (p.it.length < MAX_ITEMS) p.it.push({ vid: vid, b: b });
    }
    cardBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = +btn.getAttribute('data-brand'), p = P[cur];
            if (p.it.some(function (i) { return i.b === id; })) p.it = p.it.filter(function (i) { return i.b !== id; });
            else put(p, brandV[id], id);
            draw();
        });
    });

    /* ---- people ---- */
    $('pcPeople').addEventListener('change', function (e) {
        var t = e.target, x = t.getAttribute('data-age'), br = t.getAttribute('data-br'), id = t.id;
        if (x !== null) {
            var p = P[cur = +x], keep = p.it.filter(function (i) { return !i.s; });
            p.age = t.value; p.bad = false;
            p.it = suggested(p.age).filter(function (s) { return !keep.some(function (i) { return i.vid === s.vid; }); }).concat(keep).slice(0, MAX_ITEMS);
        } else if (br !== null) {
            cur = +t.getAttribute('data-x');
            P[cur].it[+br].b = +t.value;
        } else return;
        draw();
        if ($(id)) $(id).focus();
    });
    $('pcPeople').addEventListener('click', function (e) {
        var t = e.target, del = t.getAttribute('data-del'), rm = t.getAttribute('data-rm'), f = t.getAttribute('data-find');
        if (del !== null) { P.splice(+del, 1); cur = Math.min(cur, P.length - 1); draw(); $('pcAdd').focus(); }
        else if (rm !== null) { cur = +t.getAttribute('data-x'); P[cur].it.splice(+rm, 1); draw(); $('pcAge' + cur).focus(); }
        else if (f !== null) { cur = +f; $('pcQ').value = ''; results(); $('pcFind').showModal(); document.body.style.overflow = 'hidden'; $('pcQ').focus(); }
    });
    $('pcAdd').addEventListener('click', function () {
        P.push({ age: '', it: [] }); cur = P.length - 1;
        draw(); $('pcAge' + cur).focus();
    });

    /* ---- search ---- */
    function results() {
        var q = $('pcQ').value.trim(), long = vpkSearch.key(q).length >= 2;
        var hits = long ? vpkSearch.search(V, q, '') : V.map(function (v) { return { v: v, kind: '' }; });
        $('pcRes').innerHTML = hits.map(function (h) {
            var v = h.v, tag = P[cur].it.some(function (i) { return i.vid === v.id; }) ? '<small>already added</small>' : '';
            return '<div class="pc-r"><b>' + esc(v.n) + '</b>' + (h.kind ? '<small>' + esc(h.kind) + ': ' + esc(h.n) + '</small>' : '') + tag
                + (v.b.length ? v.b.map(function (b) { return '<button type="button" class="pc-opt" data-v="' + v.id + '" data-b="' + b[0] + '"><span>' + esc(b[1]) + '</span><em>' + (b[3] ? rs(b[3]) : 'To confirm') + '</em></button>'; }).join('')
                    : '<button type="button" class="pc-opt" data-v="' + v.id + '" data-b="0"><span>Request this vaccine</span><em>To confirm</em></button>') + '</div>';
        }).join('') + (long ? '<button type="button" class="pc-opt" data-typed="1"><span>+ Add “' + esc(q) + '” as typed. We\'ll confirm it by phone</span></button>' : '');
    }
    $('pcQ').addEventListener('input', results);
    $('pcRes').addEventListener('click', function (e) {
        var o = e.target.closest('.pc-opt');
        if (!o) return;
        if (o.hasAttribute('data-typed')) {
            var t = $('pcQ').value.trim().slice(0, 100);
            if (!P[cur].it.some(function (i) { return !i.vid && i.text.toLowerCase() === t.toLowerCase(); })) P[cur].it.push({ text: t });
        } else put(P[cur], +o.getAttribute('data-v'), +o.getAttribute('data-b'));
        $('pcFind').close();
        draw();
    });
    $('pcBack').addEventListener('click', function () { $('pcFind').close(); });
    $('pcFind').addEventListener('click', function (e) { if (e.target === this) this.close(); });
    $('pcFind').addEventListener('close', function () { document.body.style.overflow = ''; });

    /* ---- booking ---- */
    function message(c) {
        var people = c.act.map(function (p, x) {
            return 'Person ' + (x + 1) + ' (' + ageOf(p)[1] + ')\n' + p.it.map(function (i) {
                var b = brand(i);
                return '- ' + name(i) + (b ? ' (' + b[1] + ')' : '') + ': ' + (price(i) ? rs(price(i)) : 'to confirm');
            }).join('\n');
        });
        var fees = c.big ? ['Visit fee: to confirm'] : [];
        if (c.fee) fees.push('Visit fee: ' + rs(c.fee));
        if (c.tfee) fees.push('Travel fee: about ' + rs(c.tfee));
        return 'Hi! I would like to book:\n\n' + people.join('\n\n') + '\n\n' + fees.join('\n') + '\nTotal: ' + c.total;
    }
    $('pcBook').addEventListener('click', function () {
        var c = calc(), first = -1;
        P.forEach(function (p, x) { p.bad = p.it.length > 0 && !p.age; if (p.bad && first < 0) first = x; });
        if (first >= 0) {
            draw();
            $('pcAge' + first).focus({ preventScroll: true });
            $('pcAge' + first).scrollIntoView({ block: 'center' });
            return;
        }
        if (!c.cnt) return;
        if (c.n > 1) {
            var url = 'https://wa.me/' + D.wa + '?text=' + encodeURIComponent(message(c));
            if (!window.open(url, '_blank')) window.location.href = url;
            return;
        }
        // same one-use hand-off the booking form uses when the patient type changes
        var items = c.act[0].it.map(function (i) { return i.vid ? { vid: i.vid, b: i.b } : { text: i.text }; });
        try { sessionStorage.setItem('vpkBookCarry', JSON.stringify({ items: items })); } catch (x) {}
        window.location.href = D.book[ageOf(c.act[0])[2]];
    });

    draw();
})();
</script>
<?php
}
