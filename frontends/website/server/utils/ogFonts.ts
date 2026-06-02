import os from 'node:os'
import path from 'node:path'
import fs from 'node:fs'

const FONT_FILES = [
  'LiberationSansNarrow-Regular.ttf',
  'LiberationSansNarrow-Bold.ttf',
  'LiberationSansNarrow-Italic.ttf',
  'LiberationSansNarrow-BoldItalic.ttf',
]

let _fontDir: string | null = null

export async function getFontDir(): Promise<string> {
  if (_fontDir) return _fontDir
  const tmpDir = path.join(os.tmpdir(), 'msd-og-fonts')
  fs.mkdirSync(tmpDir, { recursive: true })
  const storage = useStorage('assets:server')
  await Promise.all(FONT_FILES.map(async (file) => {
    const dest = path.join(tmpDir, file)
    if (!fs.existsSync(dest)) {
      const data = await storage.getItemRaw(`og-fonts/${file}`) as Buffer
      fs.writeFileSync(dest, data)
    }
  }))
  _fontDir = tmpDir
  return tmpDir
}
