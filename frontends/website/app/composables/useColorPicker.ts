export default function (numberOfColor: number, colorTemplate: string | object[]) {
  const totalColors = colorTemplate.length - 1
  const pickedColors = []
  let colorTemplateIndex = 0

  for (let i = 0; i < numberOfColor; i++) {
    pickedColors.push(colorTemplate[colorTemplateIndex])

    if (colorTemplateIndex === totalColors) {
      colorTemplateIndex = 0
      continue
    }
    colorTemplateIndex++
  }

  return pickedColors
}
