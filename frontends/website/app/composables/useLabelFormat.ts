export default function (labelValue: string): string {
  if (labelValue == null) {
    return ''
  }
  let formattedLabel = ''
  labelValue.split('-').map((item) => {
    formattedLabel += item.charAt(0).toUpperCase() + item.slice(1) + ' '
  })
  return formattedLabel.trimEnd()
}
