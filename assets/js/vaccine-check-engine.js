/* Vaccine check: which doses are due, overdue or coming up. Rules: VACCINE-CHECK-SPEC.md §4 and §5.
   Ages and gaps come from VacAdmin through inc/vaccine-check.php; call vpkCheck.load(doses) first.
   No page code in here, so it can be tested with node: scratchpad/vaccine-check-engine.test.js */
var vpkCheck = (function () {
  var DAY = 864e5;
  function d(s) { var p = s.split('-'), x = new Date(0); x.setUTCFullYear(+p[0], p[1] - 1, +p[2]); return x; }
  function days(x, n) { return new Date(+x + n * DAY); }
  function months(x, n) { // clamps to month end, like .NET AddMonths
    var y = x.getUTCFullYear(), m = x.getUTCMonth() + n, last = new Date(Date.UTC(y, m + 1, 0)).getUTCDate();
    return new Date(Date.UTC(y, m, Math.min(x.getUTCDate(), last)));
  }
  function add(x, c) { // same codes as calculateDate() in ScheduleController.cs
    if (c === 3101) return days(months(x, 12), 14);
    if (c >= 401 && c <= 460) return months(x, c - 400);
    if (c === 462) return months(x, 62);
    if (c >= 3001 && c <= 3020) return months(x, (c - 3000) * 12);
    if ([4109, 4110, 4113, 4114, 4164].indexOf(c) >= 0) return months(x, c - 4000);
    return days(x, c);
  }
  function mx() { return new Date(Math.max.apply(null, [].slice.call(arguments).filter(Boolean).map(Number))); }

  // drop = stop asking from this age; ask = "ask our doctor" from this age. Dose rows are filled by load().
  var LIST = [], ALL = [
    { k: 'bcg', n: 'BCG', p: 'Tuberculosis', ask: 412 },
    { k: 'opv0', n: 'Polio drops at birth', p: 'Polio', drop: 42 },
    { k: 'hepb0', n: 'Hepatitis B at birth', p: 'Hepatitis B', drop: 42 },
    { k: 'combo', n: '6-in-1', p: 'Polio, diphtheria, tetanus, whooping cough, hepatitis B, Hib', q: '6-in-1 or 5-in-1 (Penta)', h: 'Count boosters too' },
    { k: 'pcv', n: 'Pneumococcal', p: 'Pneumonia, meningitis' },
    { k: 'rota', n: 'Rotavirus', p: 'Severe diarrhoea' },
    { k: 'flu', n: 'Flu', p: 'Seasonal flu', rep: 1 },
    { k: 'vita', n: 'Vitamin A', p: 'Vitamin A deficiency', rep: 1 },
    { k: 'mr', n: 'Measles-Rubella (MR)', p: 'Measles, rubella', drop: 412 },
    { k: 'typ', n: 'Typhoid', p: 'Typhoid', rep: 1 },
    { k: 'men', n: 'Meningococcal (ACWY)', p: 'Meningitis' },
    { k: 'cp', had: 'Had chickenpox', n: 'Chickenpox', p: 'Chickenpox' },
    { k: 'chol', n: 'Cholera', p: 'Cholera' },
    { k: 'hepa', had: 'Had hepatitis A', n: 'Hepatitis A', p: 'Hepatitis A' },
    { k: 'mmr', n: 'MMR', p: 'Measles, mumps, rubella' },
    { k: 'tdap', n: 'Tdap', p: 'Tetanus, diphtheria, whooping cough' },
    { k: 'hpv', n: 'HPV', p: 'Cervical cancer', girl: 1 }
  ];
  var LIVE = ['mr', 'cp', 'mmr'];

  // Government EPI doses and ages, from InsertEpiHistoryDoses() in ChildController.cs. from = born on or after.
  var EPI = { bcg: [[0]], opv0: [[0]], hepb0: [[0]], combo: [[42, 70, 98]], pcv: [[42, 70, 98]], rota: [[42, 70], '2017-11-20'], mr: [[409]], typ: [[409], '2020-04-01'] };
  // doses: { key: [ [dose ID, min age, max age, min gap, Doctor 1 age], ... ] }. A vaccine with no doses is left out.
  function span(c) { // a gap in words: 365 = "year", 406 = "6 months", 1095 = "3 years"
    var n = c >= 3001 && c <= 3020 ? c - 3000 : c >= 365 && c < 401 ? 1 : c > 462 && c % 365 === 0 ? c / 365 : 0;
    if (n) return n === 1 ? 'year' : n + ' years';
    return c >= 401 && c <= 460 ? (c === 401 ? 'month' : (c - 400) + ' months') : c + ' days';
  }
  function load(doses) {
    LIST = ALL.filter(function (v) { return doses[v.k] && doses[v.k].length; });
    LIST.forEach(function (v) {
      v.doses = doses[v.k].map(function (x) { return x.slice(1); });
      if (v.rep) v.rep = 'in the last ' + span(v.doses[0][2]);
    });
    LIST.forEach(function (v) { // DTaP 5 has no gap in VacAdmin; 6 months until one is set (spec 5.3)
      if (v.k === 'combo' && v.doses[4] && !v.doses[4][2]) v.doses[4][2] = 406;
    });
  }

  function epi(dob, today) {
    var a = {};
    Object.keys(EPI).forEach(function (k) {
      if (EPI[k][1] && dob < d(EPI[k][1])) return;
      var got = EPI[k][0].filter(function (c) { return add(dob, c) <= today; });
      if (got.length) a[k] = { n: got.length, last: add(dob, got[got.length - 1]), about: true };
    });
    return a;
  }

  // Which vaccines to ask about, and the most doses possible at this age.
  function questions(dob, girl, today) {
    return LIST.filter(function (v) {
      if (v.girl && !girl) return false;
      if (v.drop && add(dob, v.drop) <= today) return false;
      var end = v.doses[v.doses.length - 1][1];
      if (end && add(dob, end) < today) return false;
      return add(dob, v.doses[0][0]) <= today;
    }).map(function (v) {
      return { v: v, max: v.rep ? 1 : v.doses.filter(function (x) { return add(dob, x[0]) <= today; }).length };
    });
  }

  // Doses left for one vaccine after age rules. {left:[dose], total, done}
  function plan(v, a, dob, today, all) {
    var n = a.n, ds = v.doses, last = a.last, y = function (c) { return add(dob, c) <= today; };
    if (v.k === 'men') { // MenACWY brand rule in ScheduleController.Update: Nimenrix from 365 days, Menactra from 730 days = no dose 2
      if (n === 0 && y(365)) return { left: [ds[0]], total: 1 };
      if (n === 1 && last && last >= days(dob, 730)) return { left: [], total: 1 };
      if (n === 1 && y(365) && (!last || last >= days(dob, 365))) return { left: [], total: 1, brand: true };
    }
    if (v.k === 'pcv') {
      if (n === 0) {
        if (y(3002)) return { left: [ds[0]], total: 1 };
        if (y(412)) return { left: [ds[0], [ds[1][0], null, 56, ds[1][3]]], total: 2 };
        if (y(406)) return { left: [ds[0], ds[1], ds[3]], total: 3 };
      } else if (n < 4 && y(412)) {
        if (last && (last >= add(dob, 3002) || (n > 1 && last >= days(add(dob, 412), 56)))) return { left: [], total: n };
        return { left: [[ds[3][0], null, n === 3 ? ds[3][2] : 56, ds[3][3]]], total: n + 1 };
      }
    }
    if (v.k === 'combo' && y(2555)) return { left: [], total: n };
    if (v.k === 'tdap') {
      var c = all.combo || { n: 0 }, need = !y(2555) || c.n >= 3 ? 1 : 3 - c.n;
      return { left: ds.slice(n, need), total: Math.max(need, n) };
    }
    return { left: ds.slice(n), total: ds.length };
  }

  // answers: { key: { n: count | 'unsure', last: Date|null, about: bool } }
  function check(dob, girl, today, answers) {
    var out = { overdue: [], due: [], coming: [], unsure: [], ask: [], late: [], done: [] };
    var dtapLast = null, dtapAbout = false; // last DTaP-type dose, given or planned
    LIST.forEach(function (v) {
      if (v.girl && !girl) return;
      var a = answers[v.k] || { n: 0 }, ds = v.doses, endAge = ds[ds.length - 1][1];
      if (v.drop && add(dob, v.drop) <= today) return;
      if (a.n === 'unsure') { out.unsure.push({ v: v }); return; }
      if (a.n === 'had') { out.done.push({ v: v }); return; } // had the disease: the app skips every dose
      if (v.k === 'tdap' && (answers.combo || {}).n === 'unsure') { if (add(dob, 2555) <= today) return; }
      if (!a.n && ((endAge && add(dob, endAge) < today) || (ds[0][1] && add(dob, ds[0][1]) < today))) { out.late.push({ v: v, end: add(dob, ds[0][1] || endAge) }); return; }
      if (!a.n && v.ask && add(dob, v.ask) <= today) { out.ask.push({ v: v }); return; }
      if (v.k === 'combo' && a.n) { dtapLast = a.last || add(dob, ds[Math.min(a.n, ds.length) - 1][3]); dtapAbout = !a.last || !!a.about; }
      var p = v.rep ? { left: [ds[0]], total: 0 } : plan(v, a, dob, today, answers);
      if (p.brand) { out.unsure.push({ v: v, brand: true }); return; }
      if (!p.left.length) { if (a.n) out.done.push({ v: v }); return; }
      var prev = a.n ? a.last : null, known = !a.n || !!a.last;
      // Tdap booster: 5 years after the last DTaP-type dose, never before 7 (owner, 2026-12-25). Not for a child still missing the first 3.
      var floor = v.k === 'tdap' && p.total === 1 && dtapLast ? add(dtapLast, 3005) : null;
      p.left.some(function (x, i) {
        var when = mx(add(dob, x[3]), add(dob, x[0]), prev && x[2] ? add(prev, x[2]) : null, floor);
        if (v.k === 'mmr' && i === 0 && !a.n && !(answers.mr && answers.mr.n) && add(dob, 412) <= today) when = add(dob, x[0]); // no MR: don't wait for 15 months
        if (LIVE.indexOf(v.k) >= 0) LIVE.forEach(function (o) {
          var b = answers[o]; if (o !== v.k && b && b.last && !b.about) when = mx(when, days(b.last, 28));
        });
        if (x[1] && mx(when, i ? null : today) > add(dob, x[1])) { if (!i) out.late.push({ v: v, end: add(dob, x[1]) }); return true; }
        var r = { v: v, no: v.rep ? 0 : p.total - p.left.length + i + 1, of: p.total, date: when, about: !!a.about || !known || !!(floor && dtapAbout && +when === +floor) };
        if (v.rep && a.n && !a.last) { r.date = null; out.coming.push(r); return true; }
        out[when > today ? 'coming' : days(when, 28) < today && !v.rep ? 'overdue' : 'due'].push(r);
        prev = mx(when, today);
        if (v.k === 'combo') { dtapLast = prev; dtapAbout = r.about; }
        if (v.k === 'combo' && add(dob, 2555) <= prev) return true;
      });
    });
    ['overdue', 'due', 'coming'].forEach(function (g) { out[g].sort(function (x, y) { return (x.date || 9e15) - (y.date || 9e15); }); });
    return out;
  }
  return { d: d, add: add, days: days, load: load, epi: epi, questions: questions, check: check };
})();
if (typeof module !== 'undefined') module.exports = vpkCheck;
