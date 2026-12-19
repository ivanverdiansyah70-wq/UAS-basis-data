import { mkdirSync, writeFileSync } from 'node:fs'

const fleet = [
  ['Toyota Avanza', 'MPV', 425000], ['Daihatsu Xenia', 'MPV', 390000],
  ['Mitsubishi Xpander', 'MPV', 480000], ['Suzuki Ertiga', 'MPV', 400000],
  ['Honda Brio', 'City Car', 320000], ['Toyota Agya', 'City Car', 300000],
  ['Daihatsu Ayla', 'City Car', 290000], ['Suzuki Ignis', 'City Car', 325000],
  ['Toyota Rush', 'SUV', 520000], ['Honda BR-V', 'SUV', 560000],
  ['Daihatsu Terios', 'SUV', 495000], ['Hyundai Creta', 'SUV', 625000],
].map(([model, category, dailyRate], index) => ({
  id: 'MB-' + String(index + 1).padStart(2, '0'), model, category, dailyRate,
}))

const applications = []
const details = []
const payments = []
const popularity = [0, 4, 0, 2, 1, 8, 4, 3, 6, 7, 9, 5, 0, 11, 2, 10]
let state = 13927

function random(max) {
  state = (Math.imul(state, 1664525) + 1013904223) >>> 0
  return Math.floor(state / 4294967296 * max)
}

function addHours(date, amount) {
  return new Date(date.getTime() + amount * 3600000)
}

function wib(date) {
  return date.toISOString().slice(0, 19)
}

function generatePeriod(firstMonth, monthlyCounts) {
  const start = new Date(firstMonth + '-01T00:00:00Z')
  const lastReturnByCar = new Map()

  for (const [offset, total] of monthlyCounts.entries()) {
    for (let index = 0; index < total; index++) {
      const number = applications.length + 1
      const id = 'SW-' + String(number).padStart(4, '0')
      const submitted = new Date(Date.UTC(start.getUTCFullYear(), start.getUTCMonth() + offset, 1 + index, 8))
      const handover = addHours(submitted, 2 + random(3))
      const completed = number % 9 !== 0 && number % 11 !== 0
      const paidCancellation = !completed && number % 3 === 0
      const partial = completed && number % 13 === 0
      const unitCount = number % 5 === 0 || partial ? 2 : 1
      const requestedDays = 1 + Number(random(4) === 0)
      const variants = [...new Set([
        ...Array.from({ length: 24 }, () => popularity[random(popularity.length)]),
        ...fleet.map((_, i) => i),
      ])]
      const chosen = variants.filter(i => (lastReturnByCar.get(i) ?? -Infinity) <= handover.getTime())
        .slice(0, unitCount)
      let base = 0
      let final = 0
      let returnedLast = handover

      for (const [position, vehicleIndex] of chosen.entries()) {
        const vehicle = fleet[vehicleIndex]
        const handedOver = completed && !(partial && position === 1)
        const extensionHours = handedOver && number % 7 === 0 && position === 0 ? 4 : 0
        const lateMinutes = handedOver && number % 6 === 0 && position === 0 ? 45 : 0
        const effectiveHours = requestedDays * 24 + extensionHours
        const returned = handedOver ? addHours(handover, effectiveHours + lateMinutes / 60) : null
        const penalty = Math.ceil(Math.max(0, lateMinutes - 15) / 60) * 25000
        if (handedOver || (paidCancellation && position === 0)) base += requestedDays * vehicle.dailyRate
        if (returned) {
          final += Math.ceil(effectiveHours / 24) * vehicle.dailyRate + penalty
          lastReturnByCar.set(vehicleIndex, returned.getTime())
          if (returned > returnedLast) returnedLast = returned
        }
        details.push({
          applicationId: id, vehicleId: vehicle.id, categoryAtHandover: handedOver ? vehicle.category : null,
          decision: handedOver || (paidCancellation && position === 0) ? 'Disetujui' : 'Ditolak',
          dailyRate: vehicle.dailyRate, returnedAt: returned ? wib(returned) : null,
          extensionHours, lateMinutes, penalty,
        })
      }

      applications.push({
        id, submittedAt: wib(submitted), handedOverAt: completed ? wib(handover) : null,
        status: completed ? 'Selesai' : (paidCancellation ? 'Dibatalkan' : 'Ditolak'),
        durationDays: requestedDays,
      })

      if (completed || paidCancellation) {
        const dp = Math.round(base * 0.3)
        payments.push({ applicationId: id, type: 'DP', amount: dp, recordedAt: wib(addHours(handover, -1)) })
        if (completed) {
          payments.push({ applicationId: id, type: 'PELUNASAN', amount: final - dp, recordedAt: wib(returnedLast) })
        } else if (number % 2 === 1) {
          payments.push({ applicationId: id, type: 'REFUND_DP', amount: dp, recordedAt: wib(addHours(handover, 10)) })
        }
      }
    }
  }
}

// Generate the existing sample first to keep its IDs and values stable.
generatePeriod('2026-06', [16, 20, 17, 24, 20, 23])
generatePeriod('2023-12', [
  15,
  14, 16, 15, 18, 16, 17, 19, 20, 17, 18, 20, 22,
  17, 18, 20, 21, 19, 22, 23, 24, 20, 22, 23, 24,
  19, 20, 23, 22, 25,
])

const data = { timezone: 'Asia/Jakarta', fleet, applications, details, payments }
const output = new URL('../data/penyewaan.json', import.meta.url)
mkdirSync(new URL('./', output), { recursive: true })
writeFileSync(output, JSON.stringify(data, null, 2) + '\n')
console.log(`${fleet.length} mobil, ${applications.length} pengajuan, ${details.length} detail, ${payments.length} catatan kas.`)
