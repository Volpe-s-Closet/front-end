// Serves a catalog PDF from the WordPress media library from our own origin.
// The uploads aren't sent with CORS headers, and browsers ignore
// <a download> on cross-origin links, so the catalog viewer needs this for:
//   - ?download=1: "Content-Disposition: attachment", so the download button
//     saves the file instead of opening it.
//   - the pdf.js viewer used on phones, which has to fetch() the file. Range
//     requests are passed through, so it loads only the pages being viewed.
//
// Only PDFs inside the WordPress uploads folder are served, so the route can't
// be used to fetch arbitrary URLs.

// Time allowed for WordPress to start answering. The body itself is streamed
// without a limit, since catalogs are tens of MB.
const RESPONSE_TIMEOUT_MS = 10000

function uploadsPdfUrl(value, siteUrl) {
  if (typeof value !== 'string' || !siteUrl) return null
  try {
    const site = new URL(siteUrl)
    const url = new URL(value)
    const uploadsPath = `${site.pathname.replace(/\/$/, '')}/wp-content/uploads/`
    const isUploadedPdf = url.origin === site.origin &&
      url.pathname.startsWith(uploadsPath) &&
      url.pathname.toLowerCase().endsWith('.pdf')
    return isUploadedPdf ? url : null
  } catch {
    return null
  }
}

function contentDisposition(type, pathname) {
  let name = pathname.split('/').pop() || 'catalogo.pdf'
  try {
    name = decodeURIComponent(name)
  } catch {
    // Keep the raw name if it isn't valid percent-encoding.
  }
  // Plain ASCII fallback for old clients, UTF-8 name for everyone else.
  const asciiName = name.normalize('NFKD').replace(/[\u0300-\u036f]/g, '').replace(/[^\x20-\x7E]|["\\]/g, '_')
  return `${type}; filename="${asciiName}"; filename*=UTF-8''${encodeURIComponent(name)}`
}

export default defineEventHandler(async (event) => {
  const { siteUrl } = useRuntimeConfig().public
  const query = getQuery(event)
  const url = uploadsPdfUrl(query.url, siteUrl)

  if (!url) {
    throw createError({ statusCode: 400, statusMessage: 'Not a catalog PDF' })
  }

  // Only plain byte ranges ("bytes=0-65535") are forwarded.
  const range = getRequestHeader(event, 'range')
  const upstreamHeaders = range && /^bytes=\d*-\d*$/.test(range) ? { Range: range } : {}

  // Stop fetching from WordPress if the visitor cancels the request.
  const controller = new AbortController()
  event.node.res.on('close', () => controller.abort())
  const timeout = setTimeout(() => controller.abort(), RESPONSE_TIMEOUT_MS)

  let upstream
  try {
    upstream = await fetch(url.href, { headers: upstreamHeaders, signal: controller.signal })
  } catch (error) {
    console.error('Catalog request failed:', error?.message || error)
    throw createError({ statusCode: 502, statusMessage: 'Catalog unavailable' })
  } finally {
    clearTimeout(timeout)
  }

  const contentType = upstream.headers.get('content-type') || ''
  if (!upstream.ok || !upstream.body || !contentType.includes('application/pdf')) {
    throw createError({ statusCode: 502, statusMessage: 'Catalog unavailable' })
  }

  const headers = {
    'Content-Type': 'application/pdf',
    'Content-Disposition': contentDisposition(query.download ? 'attachment' : 'inline', url.pathname),
    'Accept-Ranges': upstream.headers.get('accept-ranges') || 'none',
    'Cache-Control': 'public, max-age=300',
    'X-Content-Type-Options': 'nosniff'
  }
  for (const name of ['content-length', 'content-range', 'etag', 'last-modified']) {
    const value = upstream.headers.get(name)
    if (value) headers[name] = value
  }
  setResponseStatus(event, upstream.status)
  setResponseHeaders(event, headers)

  return sendStream(event, upstream.body)
})
