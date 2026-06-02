import colors from 'tailwindcss/colors'

// Hardcoded Tailwind v3 hex values — tailwindcss/colors exports oklch in v4, which Plotly can't parse
const COLOR_PALETTE = [
  '#2dd4bf', // teal-400
  '#38bdf8', // sky-400
  '#34d399', // emerald-400
  '#d97706', // amber-600
  '#db2777', // pink-600
  '#c026d3', // fuchsia-600
  '#e11d48', // rose-600
  '#0891b2', // cyan-600
  '#9333ea', // purple-600
  '#4f46e5', // indigo-600
  '#ea580c', // orange-600
  '#dc2626', // red-600
  '#7c3aed', // violet-600
  '#16a34a', // green-600
  '#2563eb', // blue-600
  '#0d9488', // teal-600
  '#0284c7', // sky-600
  '#059669', // emerald-600
  '#9ca3af', // gray-400
  '#fbbf24', // amber-400
  '#f472b6', // pink-400
  '#e879f9', // fuchsia-400
  '#fb7185', // rose-400
  '#22d3ee', // cyan-400
  '#854d0e', // yellow-800
  '#a1a1aa', // zinc-400
  '#c084fc', // purple-400
  '#818cf8', // indigo-400
  '#a3e635', // lime-400
  '#fb923c', // orange-400
  '#facc15', // yellow-400
  '#f87171', // red-400
  '#84cc16', // lime-500
  '#a78bfa', // violet-400
  '#4ade80', // green-400
  '#60a5fa', // blue-400
] as const

const colorTemplate = [
  { bgColor: colors.gray[50], highLightColor: colors.gray[400] },
  { bgColor: colors.amber[50], highLightColor: colors.amber[400] },
  { bgColor: colors.pink[50], highLightColor: colors.pink[400] },
  { bgColor: colors.fuchsia[50], highLightColor: colors.fuchsia[400] },
  { bgColor: colors.rose[50], highLightColor: colors.rose[400] },
  { bgColor: colors.cyan[50], highLightColor: colors.cyan[400] },
  { bgColor: colors.yellow[50], highLightColor: colors.yellow[400] },
  { bgColor: colors.zinc[50], highLightColor: colors.zinc[400] },
  { bgColor: colors.purple[50], highLightColor: colors.purple[400] },
  { bgColor: colors.indigo[50], highLightColor: colors.indigo[400] },
  { bgColor: colors.lime[50], highLightColor: colors.lime[400] },
  { bgColor: colors.orange[50], highLightColor: colors.orange[400] },
  { bgColor: colors.yellow[50], highLightColor: colors.yellow[400] },
  { bgColor: colors.red[50], highLightColor: colors.red[400] },
  { bgColor: colors.lime[50], highLightColor: colors.lime[400] },
  { bgColor: colors.violet[50], highLightColor: colors.violet[400] },
  { bgColor: colors.green[50], highLightColor: colors.green[400] },
  { bgColor: colors.slate[50], highLightColor: colors.slate[400] },
  { bgColor: colors.blue[50], highLightColor: colors.blue[400] },

  { bgColor: colors.gray[100], highLightColor: colors.gray[500] },
  { bgColor: colors.amber[100], highLightColor: colors.amber[500] },
  { bgColor: colors.pink[100], highLightColor: colors.pink[500] },
  { bgColor: colors.fuchsia[100], highLightColor: colors.fuchsia[500] },
  { bgColor: colors.rose[100], highLightColor: colors.rose[500] },
  { bgColor: colors.cyan[100], highLightColor: colors.cyan[500] },
  { bgColor: colors.yellow[100], highLightColor: colors.yellow[500] },
  { bgColor: colors.zinc[100], highLightColor: colors.zinc[500] },
  { bgColor: colors.purple[100], highLightColor: colors.purple[500] },
  { bgColor: colors.indigo[100], highLightColor: colors.indigo[500] },
  { bgColor: colors.lime[100], highLightColor: colors.lime[500] },
  { bgColor: colors.orange[100], highLightColor: colors.orange[500] },
  { bgColor: colors.yellow[100], highLightColor: colors.yellow[500] },
  { bgColor: colors.red[100], highLightColor: colors.red[500] },
  { bgColor: colors.lime[100], highLightColor: colors.lime[500] },
  { bgColor: colors.violet[100], highLightColor: colors.violet[500] },
  { bgColor: colors.green[100], highLightColor: colors.green[500] },
  { bgColor: colors.slate[100], highLightColor: colors.slate[500] },
  { bgColor: colors.blue[100], highLightColor: colors.blue[500] },

  { bgColor: colors.gray[200], highLightColor: colors.gray[600] },
  { bgColor: colors.amber[200], highLightColor: colors.amber[600] },
  { bgColor: colors.pink[200], highLightColor: colors.pink[600] },
  { bgColor: colors.fuchsia[200], highLightColor: colors.fuchsia[600] },
  { bgColor: colors.rose[200], highLightColor: colors.rose[600] },
  { bgColor: colors.cyan[200], highLightColor: colors.cyan[600] },
  { bgColor: colors.yellow[200], highLightColor: colors.yellow[600] },
  { bgColor: colors.zinc[200], highLightColor: colors.zinc[600] },
  { bgColor: colors.purple[200], highLightColor: colors.purple[600] },
  { bgColor: colors.indigo[200], highLightColor: colors.indigo[600] },
  { bgColor: colors.lime[200], highLightColor: colors.lime[600] },
  { bgColor: colors.orange[200], highLightColor: colors.orange[600] },
  { bgColor: colors.yellow[200], highLightColor: colors.yellow[600] },
  { bgColor: colors.red[200], highLightColor: colors.red[600] },
  { bgColor: colors.lime[200], highLightColor: colors.lime[600] },
  { bgColor: colors.violet[200], highLightColor: colors.violet[600] },
  { bgColor: colors.green[200], highLightColor: colors.green[600] },
  { bgColor: colors.slate[200], highLightColor: colors.slate[600] },
  { bgColor: colors.blue[200], highLightColor: colors.blue[600] },

  { bgColor: colors.gray[300], highLightColor: colors.gray[700] },
  { bgColor: colors.amber[300], highLightColor: colors.amber[700] },
  { bgColor: colors.pink[300], highLightColor: colors.pink[700] },
  { bgColor: colors.fuchsia[300], highLightColor: colors.fuchsia[700] },
  { bgColor: colors.rose[300], highLightColor: colors.rose[700] },
  { bgColor: colors.cyan[300], highLightColor: colors.cyan[700] },
  { bgColor: colors.yellow[300], highLightColor: colors.yellow[700] },
  { bgColor: colors.zinc[300], highLightColor: colors.zinc[700] },
  { bgColor: colors.purple[300], highLightColor: colors.purple[700] },
  { bgColor: colors.indigo[300], highLightColor: colors.indigo[700] },
  { bgColor: colors.lime[300], highLightColor: colors.lime[700] },
  { bgColor: colors.orange[300], highLightColor: colors.orange[700] },
  { bgColor: colors.yellow[300], highLightColor: colors.yellow[700] },
  { bgColor: colors.red[300], highLightColor: colors.red[700] },
  { bgColor: colors.lime[300], highLightColor: colors.lime[700] },
  { bgColor: colors.violet[300], highLightColor: colors.violet[700] },
  { bgColor: colors.green[300], highLightColor: colors.green[700] },
  { bgColor: colors.slate[300], highLightColor: colors.slate[700] },
  { bgColor: colors.blue[300], highLightColor: colors.blue[700] },

  { bgColor: colors.gray[400], highLightColor: colors.gray[800] },
  { bgColor: colors.amber[400], highLightColor: colors.amber[800] },
  { bgColor: colors.pink[400], highLightColor: colors.pink[800] },
  { bgColor: colors.fuchsia[400], highLightColor: colors.fuchsia[800] },
  { bgColor: colors.rose[400], highLightColor: colors.rose[800] },
  { bgColor: colors.cyan[400], highLightColor: colors.cyan[800] },
  { bgColor: colors.yellow[400], highLightColor: colors.yellow[800] },
  { bgColor: colors.zinc[400], highLightColor: colors.zinc[800] },
  { bgColor: colors.purple[400], highLightColor: colors.purple[800] },
  { bgColor: colors.indigo[400], highLightColor: colors.indigo[800] },
  { bgColor: colors.lime[400], highLightColor: colors.lime[800] },
  { bgColor: colors.orange[400], highLightColor: colors.orange[800] },
  { bgColor: colors.yellow[400], highLightColor: colors.yellow[800] },
  { bgColor: colors.red[400], highLightColor: colors.red[800] },
  { bgColor: colors.lime[400], highLightColor: colors.lime[800] },
  { bgColor: colors.violet[400], highLightColor: colors.violet[800] },
  { bgColor: colors.green[400], highLightColor: colors.green[800] },
  { bgColor: colors.slate[400], highLightColor: colors.slate[800] },
  { bgColor: colors.blue[400], highLightColor: colors.blue[800] },

  { bgColor: colors.gray[500], highLightColor: colors.gray[900] },
  { bgColor: colors.amber[500], highLightColor: colors.amber[900] },
  { bgColor: colors.pink[500], highLightColor: colors.pink[900] },
  { bgColor: colors.fuchsia[500], highLightColor: colors.fuchsia[900] },
  { bgColor: colors.rose[500], highLightColor: colors.rose[900] },
  { bgColor: colors.cyan[500], highLightColor: colors.cyan[900] },
  { bgColor: colors.yellow[500], highLightColor: colors.yellow[900] },
  { bgColor: colors.zinc[500], highLightColor: colors.zinc[900] },
  { bgColor: colors.purple[500], highLightColor: colors.purple[900] },
  { bgColor: colors.indigo[500], highLightColor: colors.indigo[900] },
  { bgColor: colors.lime[500], highLightColor: colors.lime[900] },
  { bgColor: colors.orange[500], highLightColor: colors.orange[900] },
  { bgColor: colors.yellow[500], highLightColor: colors.yellow[900] },
  { bgColor: colors.red[500], highLightColor: colors.red[900] },
  { bgColor: colors.lime[500], highLightColor: colors.lime[900] },
  { bgColor: colors.violet[500], highLightColor: colors.violet[900] },
  { bgColor: colors.green[500], highLightColor: colors.green[900] },
  { bgColor: colors.slate[500], highLightColor: colors.slate[900] },
  { bgColor: colors.blue[500], highLightColor: colors.blue[900] },
]

const pad = (label) => {
  label = label.toString()

  const maxLeftPadding = 3
  const maxRightPadding = 5

  if (label.includes('.')) {
    const parts = label.split('.')

    label
      = parts[0].padStart(maxRightPadding, ' ')
        + '.'
        + parts[1].padEnd(maxLeftPadding, ' ')
  }

  return label.padStart(maxRightPadding, ' ')
}

const tickSkipper = (
  maxTickLimit: number,
  ticksLength: number,
  index: number,
): boolean => {
  if (index === 0 || ticksLength < maxTickLimit - 2) {
    return true
  }
  if (index % Math.round(ticksLength / (maxTickLimit - 2)) === 0) {
    return true
  }
  return false
}

export default () => ({ tickSkipper, pad, colorTemplate, COLOR_PALETTE })
