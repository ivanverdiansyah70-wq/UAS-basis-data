import test from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { analyze, datasetRange } from '../src/analytics.js'

const mock = {
  fleet: [
    { id: 'A', model: 'Mobil A', category: 'SUV' },
    { id: 'B', model: 'Mobil B', category: 'SUV' },
    { id: 'C', model: 'Mobil C', category: 'MPV' },
  ],
  applications: [
    { id: 'ONE', submittedAt: '2026-06-30T09:00:00', handedOverAt: '2026-06-30T10:00:00' },
    { id: 'TWO', submittedAt: '2026-06-30T09:00:00', handedOverAt: null },
  ],
  details: [
    { applicationId: 'ONE', vehicleId: 'A', categoryAtHandover: 'MPV' },
    { applicationId: 'ONE', vehicleId: 'B', categoryAtHandover: 'MPV' },
    { applicationId: 'ONE', vehicleId: 'C', categoryAtHandover: null },
    { applicationId: 'TWO', vehicleId: 'A', categoryAtHandover: null },
  ],
  payments: [
    { type: 'DP', amount: 150000, recordedAt: '2026-06-30T08:59:00' },
    { type: 'REFUND_DP', amount: 150000, recordedAt: '2026-07-01T09:30:00' },
  ],
}

test('pengajuan multi-unit dihitung sekali dan kategori memakai riwayat serah terima', () => {
  const range = { start: '2026-06-01', end: '2026-07-31' }
  const history = analyze(mock, { ...range, category: 'MPV' })
  const current = analyze(mock, { ...range, category: 'SUV' })
  assert.equal(history.rentalCount, 1)
  assert.deepEqual(history.ranked.map(x => [x.id, x.count]), [['A', 1], ['B', 1]])
  assert.equal(current.rentalCount, 0)
  assert.equal(current.paymentCount, history.paymentCount)
})

test('refund mengurangi kas pada bulan pencatatannya', () => {
  const result = analyze(mock, { start: '2026-06-01', end: '2026-07-31' })
  assert.deepEqual(result.months.map(month => month.revenue), [150000, -150000])
  assert.equal(result.revenue, 0)
})

test('periode tanpa transaksi mempertahankan jumlah nol', () => {
  const result = analyze(mock, { start: '2026-05-01', end: '2026-05-31' })
  assert.equal(result.revenue, 0)
  assert.equal(result.rentalCount, 0)
  assert.deepEqual(result.ranked, [])
})

test('dataset simulasi sesuai cakupan dan jumlah kas bisa ditelusuri', () => {
  const dataset = JSON.parse(readFileSync(new URL('../data/penyewaan.json', import.meta.url)))
  assert.equal(dataset.fleet.length, 12)
  assert.equal(new Set(dataset.fleet.map(car => car.category)).size, 3)
  assert.equal(dataset.applications.length, 709)
  const range = datasetRange(dataset)
  assert.deepEqual(range, { start: '2023-12-01', end: '2026-11-30' })
  const result = analyze(dataset, range)
  assert.equal(result.months.length, 36)
  assert.ok(result.months.every(month => month.rentals > 0))
  const recent = analyze(dataset, { start: '2026-06-01', end: '2026-11-30' })
  assert.equal(recent.rentalCount, 98)
  assert.equal(recent.revenue, 69020500)
  assert.equal(result.rentalCount, dataset.applications.filter(item => item.handedOverAt).length)
  const expectedNet = dataset.payments.filter(p => p.type !== 'REFUND_DP').reduce((sum, p) => sum + p.amount, 0) -
    dataset.payments.filter(p => p.type === 'REFUND_DP').reduce((sum, p) => sum + p.amount, 0)
  assert.equal(result.revenue, expectedNet)
})
