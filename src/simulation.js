export function quoteRental(vehicle, durationDays, completedDate) {
  if (!vehicle || !Number.isSafeInteger(durationDays) || durationDays < 1) return null
  const total = vehicle.dailyRate * durationDays
  if (!Number.isSafeInteger(total) || total <= 0) return null
  if (!/^\d{4}-\d{2}-\d{2}$/.test(completedDate)) return null

  const start = new Date(completedDate + 'T10:00:00Z')
  if (!Number.isFinite(start.getTime()) || start.toISOString().slice(0, 10) !== completedDate) return null
  start.setUTCDate(start.getUTCDate() - durationDays)
  if (!Number.isFinite(start.getTime())) return null
  const startDate = start.toISOString().slice(0, 10)
  if (!/^\d{4}-\d{2}-\d{2}$/.test(startDate)) return null

  return { durationDays, total, startDate, completedDate }
}

export function createSimulatedRental(vehicle, durationDays, completedDate, id) {
  const quote = quoteRental(vehicle, durationDays, completedDate)
  if (!quote) return null
  const dp = Math.round(quote.total * 0.3)

  return {
    application: {
      id, submittedAt: quote.startDate + 'T08:00:00',
      handedOverAt: quote.startDate + 'T10:00:00',
      status: 'Selesai', durationDays,
    },
    detail: {
      applicationId: id, vehicleId: vehicle.id, categoryAtHandover: vehicle.category,
      decision: 'Disetujui', dailyRate: vehicle.dailyRate,
      returnedAt: quote.completedDate + 'T10:00:00',
      extensionHours: 0, lateMinutes: 0, penalty: 0,
    },
    payments: [
      { applicationId: id, type: 'DP', amount: dp, recordedAt: quote.startDate + 'T09:00:00' },
      { applicationId: id, type: 'PELUNASAN', amount: quote.total - dp, recordedAt: quote.completedDate + 'T10:00:00' },
    ],
  }
}

export function appendSimulatedRental(dataset, rental) {
  if (dataset.applications.some(application => application.id === rental.application.id)) return false
  dataset.applications.push(rental.application)
  dataset.details.push(rental.detail)
  dataset.payments.push(...rental.payments)
  return true
}
