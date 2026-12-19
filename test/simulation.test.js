import test from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { analyze, datasetRange } from '../src/analytics.js'
import { appendSimulatedRental, createSimulatedRental, quoteRental } from '../src/simulation.js'

const dataset = JSON.parse(readFileSync(new URL('../data/penyewaan.json', import.meta.url)))
const vehicle = dataset.fleet.find(car => car.id === 'MB-01')

test('simulasi memakai tarif mobil, menolak durasi tidak valid, dan menghasilkan harga yang tepat', () => {
  assert.equal(quoteRental(vehicle, 3, '2026-12-02').total, 1275000)
  for (const duration of [0, -1, 1.5, NaN, Infinity]) {
    assert.equal(quoteRental(vehicle, duration, '2026-12-02'), null)
  }
  assert.equal(quoteRental(vehicle, 2, '2026-02-31'), null)
})

test('penambahan simulasi lintas bulan memperbarui pendapatan, jumlah sewa, dan pemakaian unit sekali', () => {
  const data = structuredClone(dataset)
  const before = analyze(data, datasetRange(data))
  const rental = createSimulatedRental(vehicle, 3, '2026-12-02', 'SIM-TEST')
  assert.equal(rental.application.handedOverAt, '2026-11-29T10:00:00')
  assert.equal(rental.detail.returnedAt, '2026-12-02T10:00:00')
  assert.deepEqual(rental.payments.map(payment => payment.amount), [382500, 892500])
  assert.equal(appendSimulatedRental(data, rental), true)
  assert.equal(appendSimulatedRental(data, rental), false)

  const range = datasetRange(data)
  assert.equal(range.end, '2026-12-31')
  const after = analyze(data, range)
  assert.equal(after.revenue - before.revenue, 1275000)
  assert.equal(after.rentalCount - before.rentalCount, 1)
  assert.equal(after.ranked.find(car => car.id === vehicle.id).count, before.ranked.find(car => car.id === vehicle.id).count + 1)
  assert.equal(after.months.at(-1).revenue, 892500)
  assert.equal(after.months.at(-2).rentals, before.months.at(-1).rentals + 1)
  assert.equal(data.applications.length, dataset.applications.length + 1)
})
