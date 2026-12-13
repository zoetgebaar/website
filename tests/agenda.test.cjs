// Checks data/agenda.csv, which the team edits on GitHub. The deploy runs these tests first,
// so a broken agenda file stops the deploy and the website keeps the previous agenda.
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const win = {};
vm.runInNewContext(fs.readFileSync('agenda.js', 'utf8'), {window: win});
const {parseDate} = win.ZoetAgenda;
// Values from the vm context are copied so assert compares plain arrays.
const plain = value => JSON.parse(JSON.stringify(value));
const COLUMNS = plain(win.ZoetAgenda.COLUMNS);
const csvRows = text => plain(win.ZoetAgenda.csvRows(text));

test('data/agenda.csv has the right columns and only valid moments', () => {
  const [head, ...rows] = csvRows(fs.readFileSync('data/agenda.csv', 'utf8'));
  assert.deepEqual(head.map(h => h.trim().toLowerCase()), COLUMNS,
    'De eerste regel van data/agenda.csv moet precies zijn: ' + COLUMNS.join(','));
  rows.forEach((cells, i) => {
    const line = `data/agenda.csv, regel ${i + 2}`;
    assert.equal(cells.length, COLUMNS.length, `${line}: verwacht ${COLUMNS.length} vakjes, gevonden ${cells.length}. Zet "aanhalingstekens" rond tekst met een komma.`);
    const [datum, einddatum, , wat] = cells.map(c => c.trim());
    const start = parseDate(datum);
    assert.ok(start, `${line}: de datum "${datum}" is ongeldig. Schrijf ze als 14/12/2026.`);
    assert.ok(wat, `${line}: vul in de kolom "wat" in wat er te doen is.`);
    if (einddatum) {
      const end = parseDate(einddatum);
      assert.ok(end, `${line}: de einddatum "${einddatum}" is ongeldig. Schrijf ze als 15/12/2026.`);
      assert.ok(end >= start, `${line}: de einddatum ligt voor de datum.`);
    }
  });
});

test('The agenda reads dates, quotes and semicolons', () => {
  assert.equal(parseDate('14/12/2026').getTime(), new Date(2026, 11, 14).getTime());
  assert.equal(parseDate('2026-12-14').getTime(), new Date(2026, 11, 14).getTime());
  assert.equal(parseDate('31/02/2027'), null);
  assert.equal(parseDate('morgen'), null);
  assert.deepEqual(csvRows('datum,einddatum,uur,wat,waar\n14/12/2026,,10 uur,Markt,"Wintercircus, Gent"\n\n'),
    [['datum', 'einddatum', 'uur', 'wat', 'waar'], ['14/12/2026', '', '10 uur', 'Markt', 'Wintercircus, Gent']]);
  assert.deepEqual(csvRows('datum;einddatum;uur;wat;waar\r\n14/12/2026;;;Markt;Gent, centrum\r\n')[1],
    ['14/12/2026', '', '', 'Markt', 'Gent, centrum']);
});
