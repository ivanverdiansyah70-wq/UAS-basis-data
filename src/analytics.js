export const monthName = new Intl.DateTimeFormat('id-ID', { month: 'short', timeZone: 'UTC' })
export const formatNumber = new Intl.NumberFormat('id-ID')
const formatMoney = new Intl.NumberFormat('id-ID', {
  style: 'currency', currency: 'IDR', maximumFractionDigits: 0,
})

export function currency(value) {
  return formatMoney.format(value)
}

function monthDate(month) {
  return new Date(month + '-01T00:00:00Z')
}

export function monthSeries(start, end) {
  const cursor = monthDate(start.slice(0, 7))
  const months = []
  while (cursor.toISOString().slice(0, 7) <= end.slice(0, 7)) {
    months.push(cursor.toISOString().slice(0, 7))
    cursor.setUTCMonth(cursor.getUTCMonth() + 1)
  }
  return months
}

export function datasetRange(data) {
  const dates = [
    ...data.applications.map(application => application.submittedAt.slice(0, 10)),
    ...data.payments.map(payment => payment.recordedAt.slice(0, 10)),
  ].sort()
  const start = dates[0].slice(0, 7) + '-01'
  const lastMonth = monthDate(dates.at(-1).slice(0, 7))
  lastMonth.setUTCMonth(lastMonth.getUTCMonth() + 1, 0)
  return { start, end: lastMonth.toISOString().slice(0, 10) }
}

export function cashAmount(payment) {
  return payment.type === 'REFUND_DP' ? -payment.amount : payment.amount
}

export function analyze(data, { start, end, category = '' }) {
  const months = new Map(monthSeries(start, end).map(month => [
    month, { month, label: monthName.format(monthDate(month)), revenue: 0, rentals: 0 },
  ]))
  const fleet = new Map(data.fleet.map(vehicle => [vehicle.id, vehicle]))
  const handedOver = new Map()
  const uses = new Map()
  const inRange = timestamp => {
    const date = timestamp.slice(0, 10)
    return date >= start && date <= end
  }

  let revenue = 0
  let paymentCount = 0
  for (const payment of data.payments) {
    if (!inRange(payment.recordedAt)) continue
    const amount = cashAmount(payment)
    revenue += amount
    paymentCount++
    months.get(payment.recordedAt.slice(0, 7)).revenue += amount
  }

  for (const application of data.applications) {
    if (!application.handedOverAt || !inRange(application.handedOverAt)) continue
    handedOver.set(application.id, application.handedOverAt)
  }

  const counted = new Set()
  for (const detail of data.details) {
    if (!handedOver.has(detail.applicationId) || !detail.categoryAtHandover) continue
    if (category && detail.categoryAtHandover !== category) continue
    uses.set(detail.vehicleId, (uses.get(detail.vehicleId) ?? 0) + 1)
    if (counted.has(detail.applicationId)) continue
    counted.add(detail.applicationId)
    months.get(handedOver.get(detail.applicationId).slice(0, 7)).rentals++
  }

  const ranked = Array.from(uses, ([id, count]) => ({
    id, count, label: fleet.get(id)?.model ?? id,
  })).sort((a, b) => b.count - a.count || a.id.localeCompare(b.id))

  return { revenue, paymentCount, rentalCount: counted.size, months: [...months.values()], ranked }
}
