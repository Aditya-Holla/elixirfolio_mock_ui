export interface selectionOption<V = unknown> {
  label: string
  value: V
}

export interface AudioController {
  pause: () => void
  play: () => void
  reset: () => void
}
