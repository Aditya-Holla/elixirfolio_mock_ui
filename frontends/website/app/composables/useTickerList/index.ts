import nasdaq from './Nasdaq'
import snp from './Snp'

export default function () {
  return {
    nasdaq: nasdaq(),
    snp: snp(),
  }
}
