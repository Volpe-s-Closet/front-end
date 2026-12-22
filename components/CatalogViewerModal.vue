<template>
  <Teleport to="body">
    <Transition name="catalog-viewer">
      <div v-if="catalog" ref="dialog" class="catalog-viewer" role="dialog" aria-modal="true"
        :aria-labelledby="titleId">
        <header class="viewer-header">
          <h2 :id="titleId" class="viewer-title">{{ catalog.label }}</h2>

          <div class="viewer-actions">
            <a class="viewer-button viewer-button--labelled" :href="downloadUrl" download
              :title="$t('simpleMode.viewer.download')" :aria-label="$t('simpleMode.viewer.download')">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3v12M7 10l5 5 5-5M4 17v3h16v-3" />
              </svg>
              <span class="viewer-button-label">{{ $t('simpleMode.viewer.download') }}</span>
            </a>

            <button v-if="canFullscreen" type="button" class="viewer-button" :title="fullscreenLabel"
              :aria-label="fullscreenLabel" @click="toggleFullscreen">
              <svg v-if="isFullscreen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5" />
              </svg>
              <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" />
              </svg>
            </button>

            <button ref="closeButton" type="button" class="viewer-button" :title="$t('simpleMode.viewer.close')"
              :aria-label="$t('simpleMode.viewer.close')" @click="close">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">
                <path d="M6 6l12 12M18 6 6 18" />
              </svg>
            </button>
          </div>
        </header>

        <div class="viewer-body">
          <!-- Sits behind the iframe and is covered once the PDF viewer paints. -->
          <template v-if="hasNativePdfViewer">
            <!-- Behind the iframe until the browser's viewer covers it. -->
            <div v-if="!frameLoaded" class="viewer-loading" role="status">
              <CatalogLoadingSpinner />
              <span>{{ $t('simpleMode.viewer.loading') }}</span>
            </div>
            <iframe class="viewer-frame" :src="catalog.url" :title="catalog.label" @load="frameLoaded = true" />
          </template>
          <CatalogPdfPages v-else :src="proxyUrl(catalog.url)" />
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
// Full-screen viewer for the "Modo simple" catalog PDFs. The PDF is shown with
// the browser's built-in viewer in an iframe, or drawn with pdf.js
// (CatalogPdfPages) where that viewer doesn't work inside a page: Chrome on
// Android and iPhone/iPad (see useCatalogPdf).
// The header adds download, full-screen and close buttons.
const props = defineProps({
  // { label, url } of the catalog to show, or null when closed.
  catalog: { type: Object, default: null }
})
const emit = defineEmits(['close'])

const { t } = useI18n()
const { proxyUrl, hasUsableNativeViewer } = useCatalogPdf()

const titleId = useId()
const dialog = ref(null)
const closeButton = ref(null)
const canFullscreen = ref(false)
const isFullscreen = ref(false)
const hasNativePdfViewer = ref(true)
const frameLoaded = ref(false)

const fullscreenLabel = computed(() =>
  t(isFullscreen.value ? 'simpleMode.viewer.exitFullscreen' : 'simpleMode.viewer.enterFullscreen'))

// PDFs from the WordPress media library go through our server so they download
// instead of opening. Any other link is used as is and the browser decides
// what to do with it.
const downloadUrl = computed(() => {
  const url = props.catalog?.url
  return proxyUrl(url, { download: true }) || url || ''
})

function close() {
  emit('close')
}

async function toggleFullscreen() {
  try {
    if (document.fullscreenElement) {
      await document.exitFullscreen()
    } else {
      await dialog.value?.requestFullscreen()
    }
  } catch {
    // The browser refused; the viewer already fills the window anyway.
  }
}

function onFullscreenChange() {
  isFullscreen.value = !!dialog.value && document.fullscreenElement === dialog.value
}

function onKeydown(event) {
  // While in full screen the browser uses Escape to leave it first.
  if (event.key === 'Escape' && !document.fullscreenElement) close()
}

// While open, the rest of the page is made inert (no focus, hidden from screen
// readers) and stops scrolling underneath. The modal is teleported to <body>,
// outside the Nuxt root, so it isn't affected.
let previousFocus = null
let previousOverflow = ''

function onOpen() {
  frameLoaded.value = false
  previousFocus = document.activeElement
  previousOverflow = document.documentElement.style.overflow
  document.documentElement.style.overflow = 'hidden'
  const appRoot = document.getElementById('__nuxt')
  if (appRoot) appRoot.inert = true
  document.addEventListener('keydown', onKeydown)
  document.addEventListener('fullscreenchange', onFullscreenChange)
  nextTick(() => closeButton.value?.focus())
}

function onClose() {
  if (document.fullscreenElement) document.exitFullscreen().catch(() => { })
  isFullscreen.value = false
  document.documentElement.style.overflow = previousOverflow
  const appRoot = document.getElementById('__nuxt')
  if (appRoot) appRoot.inert = false
  document.removeEventListener('keydown', onKeydown)
  document.removeEventListener('fullscreenchange', onFullscreenChange)
  previousFocus?.focus?.()
  previousFocus = null
}

onMounted(() => {
  // Not available on iPhone, where the button is hidden.
  canFullscreen.value = document.fullscreenEnabled === true
  hasNativePdfViewer.value = hasUsableNativeViewer()
})

watch(() => !!props.catalog, (open, wasOpen) => {
  if (open && !wasOpen) onOpen()
  else if (!open && wasOpen) onClose()
})

onBeforeUnmount(() => {
  if (props.catalog) onClose()
})
</script>

<style scoped>
/* Same palette as SimpleModeLanding; redeclared because the modal is
   teleported outside .simple-mode. */
.catalog-viewer {
  --color-white: #FFFFFF;
  --color-black: #000000;
  --color-viewer: #525659;
  --font-display: Georgia, "Times New Roman", serif;
  --font-body: Arial, Helvetica, sans-serif;
  --transition: 160ms ease;

  position: fixed;
  inset: 0;
  z-index: 100;
  display: flex;
  flex-direction: column;
  background: var(--color-viewer);
  font-family: var(--font-body);
  -webkit-font-smoothing: antialiased;
}

.viewer-header {
  display: flex;
  align-items: center;
  gap: 16px;
  flex-shrink: 0;
  min-height: 56px;
  padding: 8px 8px 8px clamp(16px, 3vw, 24px);
  padding-top: max(8px, env(safe-area-inset-top));
  background: var(--color-black);
  color: var(--color-white);
}

.viewer-title {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-family: var(--font-display);
  font-size: 19px;
  font-weight: 400;
  line-height: 1.3;
}

.viewer-actions {
  display: flex;
  align-items: center;
  gap: 4px;
  flex-shrink: 0;
}

.viewer-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-width: 40px;
  height: 40px;
  padding: 0 8px;
  background: none;
  border: 0;
  color: var(--color-white);
  font: inherit;
  font-size: 14px;
  text-decoration: none;
  cursor: pointer;
  transition: background var(--transition);
}

.viewer-button--labelled {
  padding: 0 12px;
}

.viewer-button:hover {
  background: rgba(255, 255, 255, .14);
}

.viewer-button:focus-visible {
  outline: 2px solid var(--color-white);
  outline-offset: -2px;
}

.viewer-button svg {
  width: 22px;
  height: 22px;
  flex-shrink: 0;
}

.viewer-body {
  position: relative;
  flex: 1;
  min-height: 0;
}

/* Same look as the loading state in CatalogPdfPages. */
.viewer-loading {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 16px;
  padding: 24px;
  color: var(--color-white);
  font-family: var(--font-display);
  font-size: 17px;
  font-style: italic;
  letter-spacing: .01em;
  text-align: center;
  animation: viewer-loading-in 300ms 150ms ease both;
}

@keyframes viewer-loading-in {
  from {
    opacity: 0;
  }
}

.viewer-frame {
  position: relative;
  display: block;
  width: 100%;
  height: 100%;
  border: 0;
}

.catalog-viewer-enter-active,
.catalog-viewer-leave-active {
  transition: opacity 200ms ease;
}

.catalog-viewer-enter-from,
.catalog-viewer-leave-to {
  opacity: 0;
}

@media (max-width: 600px) {

  /* Icon-only download button on phones, so the title keeps some room. */
  .viewer-button-label {
    display: none;
  }

  .viewer-button--labelled {
    padding: 0 8px;
  }

  .viewer-title {
    font-size: 17px;
  }
}

@media (prefers-reduced-motion: reduce) {

  .viewer-button,
  .catalog-viewer-enter-active,
  .catalog-viewer-leave-active {
    transition: none;
  }

  .viewer-loading {
    animation: none;
  }
}
</style>
