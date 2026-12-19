import bundledData from '../data/penyewaan.json'
import { analyze, cashAmount, currency, datasetRange, formatNumber } from './analytics'
import { renderCharts } from './charts'
import { appendSimulatedRental, createSimulatedRental, quoteRental } from './simulation'

const element = id => document.getElementById(id)
const rawPageSize = 8
const dateFormatter = new Intl.DateTimeFormat('id-ID', {
  day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC',
})
const dateLabel = timestamp => dateFormatter.format(new Date(timestamp.slice(0, 10) + 'T00:00:00Z'))
const typeLabels = { DP: 'Uang muka', PELUNASAN: 'Pelunasan', REFUND_DP: 'Refund DP' }
const simulationStoragePrefix = 'roda-rental:simulation:'

const data = awaitDataset()

function awaitDataset() {
  if (location.protocol === 'file:') return Promise.resolve(bundledData)
  return fetch('data/penyewaan.json').then(response => {
    if (!response.ok) throw new Error('Berkas data tidak dapat dimuat.')
    return response.json()
  })
}

function makeTextCell(value, badge = '') {
  const cell = document.createElement('td')
  if (!badge) {
    cell.textContent = value
    return cell
  }
  const label = document.createElement('span')
  label.className = 'badge ' + badge
  label.textContent = value
  cell.append(label)
  return cell
}

function replaceRows(container, rows) {
  container.replaceChildren(...rows.map(values => {
    const record = document.createElement('tr')
    record.append(...values.map(value => Array.isArray(value) ? makeTextCell(...value) : makeTextCell(value)))
    return record
  }))
}

function init(dataset) {
  const fleet = new Map(dataset.fleet.map(vehicle => [vehicle.id, vehicle]))
  const simulationStatus = element('simulation-status')
  function showSimulationStatus(message, warning = false) {
    simulationStatus.textContent = message
    simulationStatus.classList.toggle('warning', warning)
    simulationStatus.hidden = false
  }

  // Each simulation has its own storage entry, so additions in different tabs
  // cannot overwrite one another. The rate and category are saved at booking.
  try {
    for (let index = 0; index < localStorage.length; index++) {
      const key = localStorage.key(index)
      if (!key?.startsWith(simulationStoragePrefix)) continue
      try {
        const record = JSON.parse(localStorage.getItem(key))
        const vehicle = fleet.get(record.vehicleId)
        if (!vehicle || typeof record.id !== 'string' || !record.id.startsWith('SIM-') || key !== simulationStoragePrefix + record.id ||
          typeof record.category !== 'string' || !Number.isSafeInteger(record.dailyRate)) throw new Error('Data simulasi tidak valid.')
        const rental = createSimulatedRental({ ...vehicle, category: record.category, dailyRate: record.dailyRate },
          record.durationDays, record.completedDate, record.id)
        if (!rental) throw new Error('Data simulasi tidak valid.')
        appendSimulatedRental(dataset, rental)
      } catch (error) {
        showSimulationStatus('Sebagian data simulasi tersimpan tidak dapat dimuat.', true)
        console.error(error)
      }
    }
  } catch {
    showSimulationStatus('Penyimpanan browser tidak tersedia. Data baru dapat diunduh sebagai JSON.', true)
  }

  let range = datasetRange(dataset)
  const detailsByApplication = new Map()
  for (const detail of dataset.details) {
    const details = detailsByApplication.get(detail.applicationId) ?? []
    details.push(detail)
    detailsByApplication.set(detail.applicationId, details)
  }

  let activeFilter = { ...range, category: '' }
  let rawView = 'applications'
  let rawPage = 0

  const categories = new Set([
    ...dataset.fleet.map(vehicle => vehicle.category),
    ...dataset.details.map(detail => detail.categoryAtHandover).filter(Boolean),
  ])
  for (const category of [...categories].sort()) element('category').add(new Option(category, category))
  function updateDatasetRange() {
    range = datasetRange(dataset)
    for (const id of ['start-date', 'end-date']) {
      element(id).min = range.start
      element(id).max = range.end
    }
    element('dataset-size').textContent = `${dataset.fleet.length} mobil · ${dataset.applications.length} pengajuan`
  }
  updateDatasetRange()
  element('start-date').value = range.start
  element('end-date').value = range.end

  function selectedDates() {
    const mode = element('period').value
    let { start, end } = range
    if (mode === 'custom') {
      start = element('start-date').value
      end = element('end-date').value
    } else if (mode !== 'all') {
      const cursor = new Date(end.slice(0, 7) + '-01T00:00:00Z')
      cursor.setUTCMonth(cursor.getUTCMonth() - Number(mode) + 1)
      start = cursor.toISOString().slice(0, 10)
    }
    return { start, end }
  }

  function updateDashboard() {
    element('custom-dates').hidden = element('period').value !== 'custom'
    const { start, end } = selectedDates()

    const error = element('filter-error')
    const minimumDate = /^\d{4}-\d{2}-\d{2}$/
    if (!minimumDate.test(start) || !minimumDate.test(end) || start > end || start < range.start || end > range.end) {
      error.textContent = 'Pilih tanggal mulai dan akhir berurutan di dalam periode dataset.'
      error.hidden = false
      return
    }
    error.hidden = true

    activeFilter = { start, end, category: element('category').value }
    const result = analyze(dataset, activeFilter)
    element('period-label').textContent = `${dateLabel(start)} – ${dateLabel(end)}`
    element('metric-revenue').textContent = currency(result.revenue)
    element('metric-rentals').textContent = formatNumber.format(result.rentalCount)
    const top = result.ranked[0]
    element('metric-top').textContent = top?.label ?? '—'
    element('metric-top-caption').textContent = top
      ? `${top.id} · ${formatNumber.format(top.count)} kali disewa`
      : 'Belum ada pemakaian pada pilihan ini'

    replaceRows(document.querySelector('#accessible-revenue tbody'),
      result.months.map(month => [month.month, currency(month.revenue)]))
    replaceRows(document.querySelector('#accessible-rentals tbody'),
      result.months.map(month => [month.month, formatNumber.format(month.rentals)]))
    replaceRows(document.querySelector('#accessible-ranking tbody'),
      result.ranked.map(vehicle => [vehicle.label + ' · ' + vehicle.id, formatNumber.format(vehicle.count)]))
    renderCharts(result)
    rawPage = 0
    updateRawTable()
  }

  function tableRecords() {
    if (rawView === 'payments') {
      return dataset.payments.map(payment => ({
        date: payment.recordedAt,
        values: [payment.applicationId, dateLabel(payment.recordedAt),
          [typeLabels[payment.type] ?? payment.type, payment.type === 'REFUND_DP' ? 'badge-refund' : 'badge-muted'],
          currency(cashAmount(payment))],
      }))
    }
    const applicationCash = new Map()
    for (const payment of dataset.payments) {
      applicationCash.set(payment.applicationId, (applicationCash.get(payment.applicationId) ?? 0) + cashAmount(payment))
    }
    return dataset.applications.map(application => {
      const details = detailsByApplication.get(application.id) ?? []
      const cars = details.map(detail => fleet.get(detail.vehicleId)?.model ?? detail.vehicleId).join(', ')
      return { date: application.handedOverAt ?? application.submittedAt,
        categoryMatches: !activeFilter.category || details.some(detail =>
          detail.categoryAtHandover === activeFilter.category),
        values: [application.id, dateLabel(application.submittedAt),
          application.handedOverAt ? dateLabel(application.handedOverAt) : '—', cars,
          application.durationDays ? `${application.durationDays} hari` : '—', currency(applicationCash.get(application.id) ?? 0),
          [application.status, application.status === 'Selesai' ? 'badge-success' : 'badge-muted']] }
    })
  }

  function updateRawTable() {
    const query = element('raw-search').value.trim().toLocaleLowerCase('id')
    const records = tableRecords().filter(record => {
      const date = record.date.slice(0, 10)
      return date >= activeFilter.start && date <= activeFilter.end && record.categoryMatches !== false &&
        record.values.flat().some(value => value.toLocaleLowerCase('id').includes(query))
    }).sort((a, b) => b.date.localeCompare(a.date))

    const headings = rawView === 'payments'
      ? ['Kode pengajuan', 'Tanggal kas', 'Jenis pembayaran', 'Arus kas']
      : ['Kode pengajuan', 'Tanggal diajukan', 'Serah terima', 'Mobil diajukan', 'Durasi', 'Kas bersih pengajuan', 'Status']
    const tableHead = document.createElement('tr')
    tableHead.append(...headings.map(text => {
      const header = document.createElement('th')
      header.scope = 'col'
      header.textContent = text
      return header
    }))
    element('raw-table-head').replaceChildren(tableHead)

    const firstIndex = rawPage * rawPageSize
    const body = element('raw-table-body')
    if (records.length) {
      replaceRows(body, records.slice(firstIndex, firstIndex + rawPageSize).map(record => record.values))
    } else {
      const record = document.createElement('tr')
      const cell = makeTextCell('Tidak ada baris yang cocok.')
      cell.colSpan = headings.length
      cell.className = 'table-empty'
      record.append(cell)
      body.replaceChildren(record)
    }
    element('raw-count').textContent = records.length
      ? `${firstIndex + 1}–${Math.min(firstIndex + rawPageSize, records.length)} dari ${records.length} baris`
      : '0 baris'
    element('raw-prev').disabled = rawPage === 0
    element('raw-next').disabled = firstIndex + rawPageSize >= records.length
  }

  element('filters').addEventListener('submit', event => event.preventDefault())
  element('filters').addEventListener('change', updateDashboard)
  for (const button of document.querySelectorAll('[data-view]')) {
    button.addEventListener('click', () => {
      rawView = button.dataset.view
      rawPage = 0
      for (const control of document.querySelectorAll('[data-view]')) {
        const active = control === button
        control.classList.toggle('active', active)
        control.setAttribute('aria-pressed', String(active))
      }
      element('raw-search').placeholder = rawView === 'payments' ? 'Cari kode atau jenis…' : 'Cari kode atau mobil…'
      element('raw-search').value = ''
      updateRawTable()
    })
  }
  element('raw-search').addEventListener('input', () => {
    rawPage = 0
    updateRawTable()
  })
  element('raw-prev').addEventListener('click', () => {
    rawPage--
    updateRawTable()
  })
  element('raw-next').addEventListener('click', () => {
    rawPage++
    updateRawTable()
  })

  const vehicleInput = element('simulation-vehicle')
  const daysInput = element('simulation-days')
  const dateInJakarta = new Intl.DateTimeFormat('sv-SE', {
    timeZone: dataset.timezone ?? 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit',
  })
  for (const category of [...new Set(dataset.fleet.map(vehicle => vehicle.category))].sort()) {
    const group = document.createElement('optgroup')
    group.label = category
    for (const vehicle of dataset.fleet.filter(vehicle => vehicle.category === category)) {
      group.append(new Option(vehicle.model, vehicle.id))
    }
    vehicleInput.append(group)
  }

  function updateQuote() {
    const vehicle = fleet.get(vehicleInput.value)
    const quote = quoteRental(vehicle, daysInput.valueAsNumber, dateInJakarta.format(new Date()))
    element('simulation-rate').textContent = vehicle ? currency(vehicle.dailyRate) : '—'
    element('simulation-total').textContent = quote ? currency(quote.total) : '—'
    element('simulation-submit').disabled = !quote
    element('simulation-dates').textContent = quote
      ? `${dateLabel(quote.startDate)} – ${dateLabel(quote.completedDate)} · DP 30% dan pelunasan saat kembali.`
      : 'Pilih mobil dan durasi dalam jumlah hari yang valid untuk menghitung harga.'
    return quote
  }

  vehicleInput.addEventListener('change', updateQuote)
  daysInput.addEventListener('input', updateQuote)
  element('simulation-form').addEventListener('submit', event => {
    event.preventDefault()
    const quote = updateQuote()
    if (!quote) return
    const vehicle = fleet.get(vehicleInput.value)
    const random = crypto.getRandomValues(new Uint32Array(2))
    const id = `SIM-${random[0].toString(36)}${random[1].toString(36)}`
    const rental = createSimulatedRental(vehicle, quote.durationDays, quote.completedDate, id)
    if (!appendSimulatedRental(dataset, rental)) return
    detailsByApplication.set(id, [rental.detail])

    let saved = true
    try {
      localStorage.setItem(simulationStoragePrefix + id, JSON.stringify({
        id, vehicleId: vehicle.id, category: vehicle.category, dailyRate: vehicle.dailyRate,
        durationDays: quote.durationDays, completedDate: quote.completedDate,
      }))
    } catch {
      saved = false
    }

    updateDatasetRange()
    const dates = selectedDates()
    if (quote.startDate < dates.start || quote.completedDate > dates.end || !dates.start || !dates.end) {
      element('period').value = 'all'
    }
    if (element('category').value && element('category').value !== vehicle.category) element('category').value = ''
    element('raw-search').value = ''
    updateDashboard()
    showSimulationStatus(`${vehicle.model} · ${quote.durationDays} hari · ${currency(quote.total)} berhasil ditambahkan. Grafik dan data mentah diperbarui.${saved ? ' Data tersimpan di browser.' : ' Penyimpanan browser gagal. Unduh JSON agar data tetap tersedia.'}`, !saved)
  })

  let downloadUrl
  element('download-data').addEventListener('click', event => {
    if (downloadUrl) URL.revokeObjectURL(downloadUrl)
    downloadUrl = URL.createObjectURL(new Blob([JSON.stringify(dataset, null, 2) + '\n'], { type: 'application/json' }))
    event.currentTarget.href = downloadUrl
  })

  updateQuote()
  updateDashboard()
}

function toggleNavigation(open) {
  element('sidebar').classList.toggle('open', open)
  element('nav-toggle').setAttribute('aria-expanded', String(open))
  element('nav-toggle').setAttribute('aria-label', open ? 'Tutup navigasi' : 'Buka navigasi')
}

element('nav-toggle').addEventListener('click', () =>
  toggleNavigation(element('nav-toggle').getAttribute('aria-expanded') !== 'true'))
document.addEventListener('keydown', event => {
  if (event.key === 'Escape' && element('sidebar').classList.contains('open')) {
    toggleNavigation(false)
    element('nav-toggle').focus()
  }
})

function selectSection() {
  const hash = location.hash || '#ringkasan'
  for (const link of document.querySelectorAll('.nav-link')) {
    if (link.hash === hash) {
      link.setAttribute('aria-current', 'location')
      element('breadcrumb-section').textContent = link.textContent.trim()
    } else {
      link.removeAttribute('aria-current')
    }
  }
  toggleNavigation(false)
}

window.addEventListener('hashchange', selectSection)
for (const link of document.querySelectorAll('.nav-link')) link.addEventListener('click', () => toggleNavigation(false))
selectSection()
data.then(init).catch(error => {
  const notification = element('filter-error')
  notification.textContent = 'Data penyewaan gagal dimuat. Periksa berkas data/penyewaan.json lalu muat ulang halaman.'
  notification.hidden = false
  console.error(error)
})
