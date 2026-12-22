// Streams a catalog PDF from the WordPress media library with
// "Content-Disposition: attachment", so the catalog viewer's download button
// saves the file instead of opening it. Browsers ignore <a download> on
// cross-origin links and the uploads aren't served with CORS headers, so this
// can't be done in the browser alone.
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

function contentDisposition(pathname) {
  let name = pathname.split('/').pop() || 'catalogo.pdf'
  try {
    name = decodeURIComponent(name)
  } catch {
    // Keep the raw name if it isn't valid percent-encoding.
  }
  // Plain ASCII fallback for old clients, UTF-8 name for everyone else.
  const asciiName = name.normalize('NFKD').replace(/[\u0300-\u036f]/g, '').replace(/[^\x20-\x7E]|["\\]/g, '_')
  return `attachment; filename="${asciiName}"; filename*=UTF-8''${encodeURIComponent(name)}`
}

export default defineEventHandler(async (event) => {
  const { siteUrl } = useRuntimeConfig().public
  const url = uploadsPdfUrl(getQuery(event).url, siteUrl)

  if (!url) {
    throw createError({ statusCode: 400, statusMessage: 'Not a catalog PDF' })
  }

  // Stop fetching from WordPress if the visitor cancels the download.
  const controller = new AbortController()
  event.node.req.on('close', () => controller.abort())
  const timeout = setTimeout(() => controller.abort(), RESPONSE_TIMEOUT_MS)

  let upstream
  try {
    upstream = await fetch(url.href, { signal: controller.signal })
  } catch (error) {
    console.error('Catalog download failed:', error?.message || error)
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
    'Content-Disposition': contentDisposition(url.pathname),
    'Cache-Control': 'public, max-age=300',
    'X-Content-Type-Options': 'nosniff'
  }
  const contentLength = upstream.headers.get('content-length')
  if (contentLength) headers['Content-Length'] = contentLength
  setResponseHeaders(event, headers)

  return sendStream(event, upstream.body)
})
