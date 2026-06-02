export default function () {
  const externalizeAllLinks = (element: HTMLElement) => {
    const links = element.getElementsByTagName('a')

    for (const link of links) {
      link.setAttribute('target', '_blank')
      link.setAttribute('rel', 'noopener')
    }
  }

  return {
    externalizeAllLinks,
  }
}
