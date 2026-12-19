import { createRoot } from 'react-dom/client'
import {
  Bar, BarChart, CartesianGrid, LabelList, Line, LineChart, ReferenceLine, XAxis, YAxis,
} from 'recharts'
import { ChartContainer, ChartTooltip, ChartTooltipContent } from './shadcn-chart'
import { currency, formatNumber } from './analytics'

const purple = '#674be5'
const teal = '#268b83'
const config = {
  revenue: { label: 'Pendapatan kas', color: purple },
  rentals: { label: 'Jumlah sewa', color: '#8066ef' },
  count: { label: 'Pemakaian', color: teal },
}
const axisTick = { fill: '#61667c', fontSize: 11 }
const compactNumber = new Intl.NumberFormat('id-ID', {
  notation: 'compact', compactDisplay: 'short', maximumFractionDigits: 1,
})

function TooltipValue({ label, value }) {
  return <div className="flex min-w-28 items-center justify-between gap-4">
    <span className="text-slate-600">{label}</span><strong>{value}</strong>
  </div>
}

function tooltipContent(key, formatter, labelFormatter) {
  return <ChartTooltipContent
    nameKey={key}
    labelFormatter={labelFormatter}
    className="tooltip-content"
    formatter={value => <TooltipValue label={config[key].label} value={formatter(Number(value))}/>}
  />
}

function Revenue({ result, fullMonth }) {
  if (!result.paymentCount) return <p className="chart-empty">Tidak ada pembayaran pada periode ini.</p>
  return <ChartContainer config={config} id="rental-cash">
    <LineChart accessibilityLayer data={result.months} margin={{ top: 12, right: 19, left: 4, bottom: 1 }}>
      <CartesianGrid vertical={false} stroke="#e9eaf2" strokeDasharray="4 4"/>
      <XAxis dataKey="month" tickFormatter={fullMonth} tickLine={false} axisLine={false} tickMargin={9} tick={axisTick} minTickGap={22}/>
      <YAxis width={54} tickFormatter={value => compactNumber.format(value)} tick={axisTick} tickLine={false} axisLine={false} tickMargin={6}/>
      <ReferenceLine y={0} stroke="#d4d8e7"/>
      <ChartTooltip content={tooltipContent('revenue', currency, fullMonth)}/>
      <Line dataKey="revenue" type="monotone" stroke="var(--color-revenue)" strokeWidth={3}
        dot={{ r: 3.7, fill: purple, stroke: '#fff', strokeWidth: 1.5 }}
        activeDot={{ r: 5.8, fill: purple, stroke: '#fff', strokeWidth: 2 }}
        isAnimationActive={false}/>
    </LineChart>
  </ChartContainer>
}

function RentalCount({ result, fullMonth }) {
  if (!result.rentalCount) return <p className="chart-empty">Tidak ada sewa yang cocok dengan filter.</p>
  return <ChartContainer config={config} id="rental-count">
    <BarChart accessibilityLayer data={result.months} margin={{ top: 9, right: 8, left: 0, bottom: 1 }}>
      <CartesianGrid vertical={false} stroke="#e9eaf2" strokeDasharray="4 4"/>
      <XAxis dataKey="month" tickFormatter={fullMonth} tickLine={false} axisLine={false} tickMargin={8} tick={axisTick} minTickGap={14}/>
      <YAxis width={30} tick={axisTick} allowDecimals={false} tickLine={false} axisLine={false}/>
      <ChartTooltip cursor={{ fill: '#f3efff' }} content={tooltipContent('rentals', formatNumber.format, fullMonth)}/>
      <Bar dataKey="rentals" fill="var(--color-rentals)" radius={[5, 5, 0, 0]} maxBarSize={45} isAnimationActive={false}/>
    </BarChart>
  </ChartContainer>
}

function Ranking({ result }) {
  if (!result.ranked.length) return <p className="chart-empty">Tidak ada unit yang disewa pada periode ini.</p>
  const data = result.ranked.slice(0, 5)
  return <ChartContainer config={config} id="rental-ranking">
    <BarChart accessibilityLayer data={data} layout="vertical" margin={{ top: 5, right: 23, left: 0, bottom: 2 }}>
      <CartesianGrid horizontal={false} stroke="#e9eaf2" strokeDasharray="4 4"/>
      <XAxis type="number" tick={axisTick} axisLine={false} tickLine={false}
        allowDecimals={false} domain={[0, max => max + 2]}/>
      <YAxis type="category" dataKey="id" width={112} tick={axisTick} tickLine={false} axisLine={false}
        tickFormatter={id => data.find(vehicle => vehicle.id === id)?.label ?? id}/>
      <ChartTooltip cursor={{ fill: '#eff7f5' }} content={tooltipContent('count', formatNumber.format, id =>
        data.find(vehicle => vehicle.id === id)?.label + ' (' + id + ')')}/>
      <Bar dataKey="count" fill="var(--color-count)" radius={[0, 5, 5, 0]} maxBarSize={20} isAnimationActive={false}>
        <LabelList dataKey="count" position="right" fontSize={11} fill="#42495b"/>
      </Bar>
    </BarChart>
  </ChartContainer>
}

const plots = new Map()

export function renderCharts(result) {
  const monthFormatter = new Intl.DateTimeFormat('id-ID', { month: 'short', year: '2-digit', timeZone: 'UTC' })
  const spansYears = result.months[0]?.month.slice(0, 4) !== result.months.at(-1)?.month.slice(0, 4)
  const fullMonth = month => {
    const date = new Date(month + '-01T00:00:00Z')
    if (spansYears) return monthFormatter.format(date)
    return new Intl.DateTimeFormat('id-ID', { month: 'short', timeZone: 'UTC' }).format(date)
  }
  const elements = {
    'chart-revenue': <Revenue result={result} fullMonth={fullMonth}/>,
    'chart-rentals': <RentalCount result={result} fullMonth={fullMonth}/>,
    'chart-ranking': <Ranking result={result}/>,
  }
  for (const [id, element] of Object.entries(elements)) {
    if (!plots.has(id)) plots.set(id, createRoot(document.getElementById(id)))
    plots.get(id).render(element)
  }
}
