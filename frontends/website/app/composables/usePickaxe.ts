const getBundleUrl = async (): Promise<string> => {
  window.PICKAXE = window.PICKAXE || {
    pickaxes: [],
    style: null,
  }

  window.PICKAXE.pickaxes.push({
    id: 'Exon__myStockDNAs_Explore_Agent_WQAKY',
    type: 'fab',
  })

  const { id: _fid } = window.PICKAXE.pickaxes[0]

  const data = await $fetch(
    `https://embed.pickaxeproject.com/axe/api/script/${_fid}`,
  )

  if (data) {
    const version = data?.v
    window.PICKAXE.style = data?.styling

    return `https://cdn.jsdelivr.net/gh/pickaxeproject/cdn@${version}/dist/bundle.js`
  }

  return ''
}

export default () => ({ getBundleUrl })
