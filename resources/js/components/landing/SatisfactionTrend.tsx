import { CartesianGrid, Line, LineChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';

export interface Week { start: string; reviews: number; satisfaction: number }

const day = (date: string) => new Date(`${date}T12:00:00`).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' });

function WeekTooltip({ active, payload }: any) {
  if (!active || !payload?.length) return null;
  const week: Week = payload[0].payload;
  return (
    <div className="rounded-md border border-border bg-popover px-3 py-2 text-sm text-popover-foreground shadow-md">
      <p className="font-semibold">{week.satisfaction} % satisfaits</p>
      <p className="text-foreground/70">Semaine du {day(week.start)}, {week.reviews.toLocaleString('fr-FR')} avis</p>
    </div>
  );
}

export default function SatisfactionTrend({ weeks }: { weeks: Week[] }) {
  // L'axe part de 50 % pour rendre l'évolution lisible, sauf si une semaine passe dessous.
  const floor = Math.min(...weeks.map((week) => week.satisfaction)) < 50 ? 0 : 50;
  const tick = { fill: 'hsl(var(--foreground) / 0.7)', fontSize: 12 };
  return (
    <>
      <div aria-hidden className="h-full">
        <ResponsiveContainer width="100%" height="100%">
          <LineChart data={weeks} margin={{ top: 8, right: 12, bottom: 0, left: 0 }} accessibilityLayer={false}>
            <CartesianGrid vertical={false} stroke="hsl(var(--border))" />
            <XAxis dataKey="start" tickFormatter={day} tick={tick} tickLine={false} axisLine={false} minTickGap={36} tickMargin={10} />
            <YAxis domain={[floor, 100]} ticks={floor ? [50, 75, 100] : [0, 50, 100]} tickFormatter={(value) => `${value} %`} tick={tick} tickLine={false} axisLine={false} width={52} />
            <Tooltip content={<WeekTooltip />} cursor={{ stroke: 'hsl(var(--foreground) / 0.3)' }} />
            <Line type="linear" dataKey="satisfaction" stroke="hsl(var(--primary))" strokeWidth={2.5} dot={false} isAnimationActive={false}
              activeDot={{ r: 5, stroke: 'hsl(var(--card))', strokeWidth: 2 }} />
          </LineChart>
        </ResponsiveContainer>
      </div>
      <table className="sr-only">
        <caption>Clients satisfaits par semaine</caption>
        <thead><tr><th>Semaine du</th><th>Satisfaits</th><th>Avis</th></tr></thead>
        <tbody>{weeks.map((week) => <tr key={week.start}><td>{day(week.start)}</td><td>{week.satisfaction} %</td><td>{week.reviews}</td></tr>)}</tbody>
      </table>
    </>
  );
}
