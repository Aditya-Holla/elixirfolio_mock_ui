declare global {
  interface Window {
    Plotly?: {
      Plots?: {
        resize: (el: Element) => void
      }
    }
  }
}

export default function (elementID: string, printFormat: string = 'A3') {
  // Paper format dimensions in pixels at 96 DPI (matching report-server)
  const FORMAT_DIMENSIONS: Record<string, { width: number, height: number }> = {
    A4: { width: 794, height: 1123 },
    A3: { width: 1123, height: 1587 },
    Letter: { width: 816, height: 1056 },
    Legal: { width: 816, height: 1344 },
    Tabloid: { width: 1056, height: 1632 },
  }

  const resizePlotlyCharts = () => {
    try {
      // Trigger resize on all Plotly charts
      const plotlyCharts = document.querySelectorAll('.js-plotly-plot')
      plotlyCharts.forEach((chart) => {
        if (window.Plotly && typeof window.Plotly.Plots?.resize === 'function') {
          window.Plotly.Plots.resize(chart)
        }
      })
    }
    catch (error) {
      console.error(error)
    }
  }

  const convertImageToBase64 = (img: HTMLImageElement): Promise<string> => {
    return new Promise((resolve) => {
      if (img.src.startsWith('data:')) {
        resolve(img.src)
        return
      }

      const canvas = document.createElement('canvas')
      canvas.width = img.naturalWidth || img.width
      canvas.height = img.naturalHeight || img.height

      const ctx = canvas.getContext('2d')
      if (ctx) {
        ctx.drawImage(img, 0, 0)
        resolve(canvas.toDataURL('image/png'))
      }
      else {
        resolve(img.src)
      }
    })
  }

  const getPageContent = async () => {
    const reportElement = document.getElementById(elementID)
    if (!reportElement) return null

    // Capture styles FIRST before any modifications
    const styles = Array.from(document.styleSheets)
      .map((sheet) => {
        try {
          return Array.from(sheet.cssRules)
            .map(rule => rule.cssText)
            .join('\n')
        }
        catch {
        // Cross-origin stylesheets can't be accessed
          return ''
        }
      })
      .join('\n')

    // Clone the element to avoid modifying the original
    const clone = reportElement.cloneNode(true) as HTMLElement

    // Convert canvas elements to images
    const originalCanvases = reportElement.querySelectorAll('canvas')
    const clonedCanvases = clone.querySelectorAll('canvas')

    clonedCanvases.forEach((canvas, index) => {
      const originalCanvas = originalCanvases[index] as HTMLCanvasElement
      if (originalCanvas) {
        const img = document.createElement('img')
        img.src = originalCanvas.toDataURL('image/png')
        img.style.width = `${originalCanvas.width}px`
        img.style.height = `${originalCanvas.height}px`
        canvas.parentNode?.replaceChild(img, canvas)
      }
    })

    // Convert images to base64 data URLs
    const originalImages = reportElement.querySelectorAll('img')
    const clonedImages = clone.querySelectorAll('img')

    for (let i = 0; i < clonedImages.length; i++) {
      const originalImg = originalImages[i] as HTMLImageElement
      const clonedImg = clonedImages[i] as HTMLImageElement
      if (originalImg && originalImg.complete) {
        clonedImg.src = await convertImageToBase64(originalImg)
      }
    }

    return {
      html: clone.outerHTML,
      styles,
    }
  }

  const capture = async (): Promise<{ html: string, styles: string } | undefined> => {
    const reportElement = document.getElementById(elementID)
    if (!reportElement) {
      return
    }

    // Save original styles
    const originalWidth = reportElement.style.width
    const originalMaxWidth = reportElement.style.maxWidth

    try {
      // Set width to match print format
      const dimensions = FORMAT_DIMENSIONS[printFormat] || FORMAT_DIMENSIONS['A4']
      reportElement.style.width = `${dimensions.width}px`
      reportElement.style.maxWidth = `${dimensions.width}px`

      // Trigger Plotly charts to resize
      resizePlotlyCharts()

      // Wait for charts to re-render
      await new Promise(resolve => setTimeout(resolve, 1000))

      const content = await getPageContent()

      if (!content) {
        return
      }

      return content
    }
    finally {
      // Restore original styles
      reportElement.style.width = originalWidth
      reportElement.style.maxWidth = originalMaxWidth
      resizePlotlyCharts()
    }
  }

  return { capture, printFormat }
}
