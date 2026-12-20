import { useSyncExternalStore } from 'react'
import { Checkbox as KitCheckbox, type CheckboxProps } from '@glass/controls/Checkbox'
import { RangeSlider as KitRangeSlider, type RangeSliderProps } from '@glass/controls/RangeSlider'
import { Switch as KitSwitch, type SwitchProps } from '@glass/controls/Switch'

// These controls paint on canvas: pass a resolved color, not var(--token).
// The fill is keyed separately from primary buttons so their white marks remain legible.
const fallbackColor = () => '#555555'

function getControlColor() {
  return getComputedStyle(document.documentElement).getPropertyValue('--ds-glass-control').trim() || fallbackColor()
}

function subscribeToTheme(onChange: () => void) {
  window.addEventListener('colibri:theme-change', onChange)
  return () => window.removeEventListener('colibri:theme-change', onChange)
}

function useControlColor() {
  return useSyncExternalStore(subscribeToTheme, getControlColor, fallbackColor)
}

export function Checkbox(props: CheckboxProps) {
  const color = useControlColor()
  return <KitCheckbox {...props} color={props.color ?? color} />
}

export function RangeSlider(props: RangeSliderProps) {
  const color = useControlColor()
  return <KitRangeSlider {...props} color={props.color ?? color} />
}

export function Switch(props: SwitchProps) {
  const color = useControlColor()
  return <KitSwitch {...props} color={props.color ?? color} />
}
