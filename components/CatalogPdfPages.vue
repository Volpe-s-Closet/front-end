<template>
  <div ref="scroller" class="pdf-pages">
    <div v-if="status !== 'ready'" class="pdf-status" role="status">
      <template v-if="status === 'error'">{{ $t('simpleMode.viewer.error') }}</template>
      <template v-else>
        <CatalogLoadingSpinner />
        <span>{{ $t('simpleMode.viewer.loading') }}</span>
      </template>
    </div>
    <div v-for="page in pageCount" :key="page" class="pdf-page" :data-page="page"
      :style="{ aspectRatio: pageRatios[page] || pageRatio }">
      <canvas :class="{ 'is-drawn': pageStates[page] === 'drawn' }" />
      <CatalogLoadingSpinner v-if="pageStates[page] === 'drawing'" class="page-spinner" />
    </div>
  </div>
</template>

<script setup>
// Draws a PDF with pdf.js, for browsers without a built-in PDF viewer (Chrome
// on Android downloads PDFs instead of showing them in an iframe). Pages are
// drawn as they scroll near the screen and cleared once far away, so a long
// catalog doesn't use up the phone's memory. Only the parts of the file
// needed for those pages are downloaded.
const props = defineProps({
  // Same-origin PDF URL (pdf.js has to fetch it).
  src: { type: String, required: true }
})

// Pixel width pages are drawn at: sharp on high-density screens and with some
// room for pinch zoom, without large canvases on every page.
const MIN_RENDER_WIDTH = 1000
const MAX_RENDER_WIDTH = 1600

const scroller = ref(null)
const status = ref('loading')
const pageCount = ref(0)
const pageRatio = ref('1 / 1.414')

let loadingTask = null
let pdf = null
let observer = null
let destroyed = false
// Page number -> render in progress or done.
const renders = new Map()
// For the template: page number -> 'drawing' | 'drawn', and its own
// width/height ratio once known (catalogs may mix page sizes).
const pageStates = reactive({})
const pageRatios = reactive({})

async function renderPage(element) {
  const number = Number(element.dataset.page)
  if (renders.has(number)) return
  const render = { task: null }
  renders.set(number, render)
  pageStates[number] = 'drawing'

  try {
    const page = await pdf.getPage(number)
    if (renders.get(number) !== render) return

    const base = page.getViewport({ scale: 1 })
    pageRatios[number] = `${base.width} / ${base.height}`
    const pixelWidth = Math.min(
      Math.max(element.clientWidth * (window.devicePixelRatio || 1), MIN_RENDER_WIDTH),
      MAX_RENDER_WIDTH
    )
    const viewport = page.getViewport({ scale: pixelWidth / base.width })
    const canvas = element.querySelector('canvas')
    canvas.width = Math.floor(viewport.width)
    canvas.height = Math.floor(viewport.height)

    render.task = page.render({ canvas, viewport })
    await render.task.promise
    if (renders.get(number) === render) pageStates[number] = 'drawn'
  } catch (error) {
    // Cancelled because the page scrolled away; anything else is retried the
    // next time the page comes into view.
    if (error?.name !== 'RenderingCancelledException' && renders.get(number) === render) {
      renders.delete(number)
      delete pageStates[number]
    }
  }
}

function releasePage(element) {
  const number = Number(element.dataset.page)
  const render = renders.get(number)
  if (!render) return
  render.task?.cancel()
  renders.delete(number)
  delete pageStates[number]
  const canvas = element.querySelector('canvas')
  canvas.width = 0
  canvas.height = 0
}

function onIntersect(entries) {
  for (const entry of entries) {
    if (entry.isIntersecting) renderPage(entry.target)
    else releasePage(entry.target)
  }
}

onMounted(async () => {
  try {
    // Legacy build: the default one needs very recent browser features.
    const pdfjs = await import('pdfjs-dist/legacy/build/pdf.min.mjs')
    const { default: workerSrc } = await import('pdfjs-dist/legacy/build/pdf.worker.min.mjs?url')
    pdfjs.GlobalWorkerOptions.workerSrc = workerSrc

    // Range requests only: fetch what the visible pages need, not the whole file.
    loadingTask = pdfjs.getDocument({ url: props.src, disableAutoFetch: true, disableStream: true })
    pdf = await loadingTask.promise
    if (destroyed) return

    const first = await pdf.getPage(1)
    const { width, height } = first.getViewport({ scale: 1 })
    pageRatio.value = `${width} / ${height}`
    pageCount.value = pdf.numPages
    status.value = 'ready'

    await nextTick()
    if (destroyed) return
    // Draw pages within about a screen and a half of the visible area.
    observer = new IntersectionObserver(onIntersect, { root: scroller.value, rootMargin: '150% 0px' })
    scroller.value.querySelectorAll('.pdf-page').forEach(element => observer.observe(element))
  } catch (error) {
    if (destroyed) return
    console.error('Catalog PDF could not be loaded:', error)
    status.value = 'error'
  }
})

onBeforeUnmount(() => {
  destroyed = true
  observer?.disconnect()
  renders.forEach(render => render.task?.cancel())
  renders.clear()
  loadingTask?.destroy()
})
</script>

<style scoped>
.pdf-pages {
  position: absolute;
  inset: 0;
  overflow-y: auto;
  overscroll-behavior: contain;
  -webkit-overflow-scrolling: touch;
  padding: 12px;
  padding-bottom: max(12px, env(safe-area-inset-bottom));
}

.pdf-status {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 16px;
  padding: 24px;
  color: #FFFFFF;
  font-family: Georgia, "Times New Roman", serif;
  font-size: 17px;
  font-style: italic;
  letter-spacing: .01em;
  text-align: center;
  /* Shown only if loading takes a moment, so fast loads don't flash it. */
  animation: pdf-status-in 300ms 150ms ease both;
}

@keyframes pdf-status-in {
  from {
    opacity: 0;
  }
}

.pdf-page {
  position: relative;
  width: 100%;
  max-width: 900px;
  margin: 0 auto;
  background: #FFFFFF;
  box-shadow: 0 1px 4px rgba(0, 0, 0, .35);
}

.pdf-page + .pdf-page {
  margin-top: 12px;
}

.pdf-page canvas {
  display: block;
  width: 100%;
  height: 100%;
  opacity: 0;
  transition: opacity 250ms ease;
}

.pdf-page canvas.is-drawn {
  opacity: 1;
}

.page-spinner {
  position: absolute;
  top: 50%;
  left: 50%;
  width: 28px;
  height: 28px;
  margin: -14px 0 0 -14px;
  color: #6D1371;
}

@media (prefers-reduced-motion: reduce) {

  .pdf-status,
  .pdf-page canvas {
    animation: none;
    transition: none;
  }
}
</style>
