// Common request params of all OGC Web Services (OWS: WMS, WMTS, WFS, …)
const OWS_REQUEST_PARAMS = ['service', 'request', 'version']

/**
 * Removes SERVICE, REQUEST and VERSION (any case) from a service url, keeping all other parameters,
 * so OpenLayers can append its own without duplicating keys.
 *
 * @param {string} url
 * @returns {string} url without OWS operation parameters; without `?` if no parameters remain
 */
export default function stripOwsRequestParams (url) {
  if (typeof url !== 'string' || url === '') {
    return url
  }

  const [base, ...queryParts] = url.split('?')

  if (queryParts.length === 0) {
    return url
  }

  const keptParams = queryParts.join('?')
    .split('&')
    .filter(param => {
      const key = param.split('=')[0].trim().toLowerCase()

      return param !== '' && OWS_REQUEST_PARAMS.includes(key) === false
    })

  return keptParams.length > 0 ? `${base}?${keptParams.join('&')}` : base
}
