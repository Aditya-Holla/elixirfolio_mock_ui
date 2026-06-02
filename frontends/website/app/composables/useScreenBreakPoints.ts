import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'

export default function () {
  const breakpoints = useBreakpoints(breakpointsTailwind)

  const isLessThenMedium = breakpoints.smaller('md')
  const isLessThenLarge = breakpoints.smaller('lg')
  const isLessThenExtraLarge = breakpoints.smaller('xl')

  const isSmall = breakpoints.smaller('sm')
  const isMedium = breakpoints.between('sm', 'md')
  const isLarge = breakpoints.between('lg', 'xl')
  const isExtraLarge = breakpoints.between('xl', '2xl')

  return { isLessThenMedium, isLessThenLarge, isLessThenExtraLarge, isSmall, isMedium, isLarge, isExtraLarge }
}
