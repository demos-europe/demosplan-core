import stripOwsRequestParams from '@DpJs/components/map/map/utils/stripOwsRequestParams'

const base = 'https://gis.example.org/arcgis/services/WMS/Plan/MapServer/WMSServer'

describe('stripOwsRequestParams', () => {
  it('removes lowercase service and request params', () => {
    expect(stripOwsRequestParams(`${base}?request=GetCapabilities&service=WMS`)).toBe(base)
  })

  it('removes uppercase and mixed case params including version', () => {
    expect(stripOwsRequestParams(`${base}?SERVICE=WMS&Request=GetCapabilities&VERSION=1.3.0`)).toBe(base)
  })

  it('keeps other params unchanged and in order', () => {
    expect(stripOwsRequestParams('https://ms.example.org/cgi?map=%2Fsrv%2Fplan.map&SERVICE=WMS&foo=a,b&request=GetCapabilities'))
      .toBe('https://ms.example.org/cgi?map=%2Fsrv%2Fplan.map&foo=a,b')
  })

  it('does not remove params that only contain a key as substring', () => {
    expect(stripOwsRequestParams(`${base}?myservice=1&SERVICE=WMS`)).toBe(`${base}?myservice=1`)
  })

  it('returns urls without query unchanged', () => {
    expect(stripOwsRequestParams(base)).toBe(base)
  })

  it('drops empty segments and a trailing question mark', () => {
    expect(stripOwsRequestParams(`${base}?&SERVICE=WMS&`)).toBe(base)
    expect(stripOwsRequestParams(`${base}?`)).toBe(base)
  })

  it('returns empty and non-string input unchanged', () => {
    expect(stripOwsRequestParams('')).toBe('')
    expect(stripOwsRequestParams(null)).toBeNull()
  })
})
