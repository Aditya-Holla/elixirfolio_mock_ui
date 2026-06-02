import puppeteer from 'puppeteer-core'

export default defineEventHandler(async (event) => {
  const body = await readBody(event)
  const { APP_ENV } = useRuntimeConfig()

  const { html, styles, pageSettings = {} } = body

  if (!html) {
    throw createError({
      statusCode: 400,
      statusMessage: 'Missing required field: html',
    })
  }

  const fullHtml = `
    <!DOCTYPE html>
    <html>
      <head>
        <meta charset="UTF-8">
        <style>${styles || ''}</style>
      </head>
      <body>${html}</body>
    </html>
  `

  const devArgs = APP_ENV === 'local'
    ? ['--ignore-certificate-errors', '--remote-debugging-port=9222', '--remote-debugging-address=0.0.0.0']
    : []

  const browser = await puppeteer.launch({
    headless: true,
    executablePath: '/usr/bin/google-chrome-stable',
    defaultViewport: { width: 1920, height: 1080 },
    args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-dev-shm-usage', `--window-size=1920,1080`, ...devArgs],
  })

  try {
    const page = await browser.newPage()

    console.log('Setting page content...')
    await page.setContent(fullHtml, { waitUntil: 'networkidle0' })

    // Wait for fonts to load
    console.log('Waiting for fonts to load...')
    await page.evaluateHandle('document.fonts.ready')

    console.log('Generating PDF...')

    const pdfBuffer = await page.pdf({
      format: 'A4',
      printBackground: true,
      margin: { top: '0px', bottom: '0px', left: '0px', right: '0px' },
      ...pageSettings,
    })

    await browser.close()

    setHeaders(event, {
      'Content-Type': 'application/pdf',
      'Content-Disposition': 'attachment; filename="download.pdf"',
    })

    return pdfBuffer
  }
  catch (error) {
    console.log(error)

    await browser.close()
    throw createError({
      statusCode: 500,
      statusMessage: 'Failed to generate PDF',
    })
  }
})
