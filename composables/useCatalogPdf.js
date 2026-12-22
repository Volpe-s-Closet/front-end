// Helpers for the "Modo simple" catalog PDFs.
export const useCatalogPdf = () => {
  const { siteUrl } = useRuntimeConfig().public

  // Catalog PDFs in the WordPress media library are served through
  // /api/wordpress/catalog (see server/api/wordpress/catalog.get.js) so they
  // can be downloaded and read by pdf.js. Returns '' for links elsewhere,
  // which can only be opened directly.
  const proxyUrl = (url, { download = false } = {}) => {
    try {
      if (!url || !siteUrl || new URL(url).origin !== new URL(siteUrl).origin) return ''
    } catch {
      return ''
    }
    return `/api/wordpress/catalog?url=${encodeURIComponent(url)}${download ? '&download=1' : ''}`
  }

  // Whether the browser's own viewer shows a PDF usably inside an iframe.
  // Not on Chrome for Android, which has no viewer and downloads the file
  // (pdfViewerEnabled = false), nor on iPhone and iPad, where every browser
  // uses WebKit, which shows it at full size instead of fitting the screen.
  // iPadOS reports itself as a Mac, so it's told apart by its touch screen.
  // Client-side only.
  const hasUsableNativeViewer = () => {
    if (navigator.pdfViewerEnabled === false) return false
    const ua = navigator.userAgent
    const isIos = /iPhone|iPad|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1)
    return !isIos
  }

  return { proxyUrl, hasUsableNativeViewer }
}
