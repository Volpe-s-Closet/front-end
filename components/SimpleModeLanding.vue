<template>
  <div class="simple-mode">
    <header class="site-header">
      <nav class="language-switcher" :aria-label="$t('common.language')">
        <button v-for="language in languages" :key="language.code" type="button" class="language-option"
          :class="{ 'language-option--active': language.code === locale }" :lang="language.iso"
          :title="language.name" :aria-label="language.name" :aria-pressed="language.code === locale"
          @click="setLocale(language.code)">
          {{ language.code.toUpperCase() }}
        </button>
      </nav>
      <img class="brand-logo" src="/simple-mode/logo-principal.webp" :alt="$t('simpleMode.logoAlt')" width="1200"
        height="1000">
      <h1 class="slogan">{{ $t('simpleMode.slogan') }}</h1>
      <p class="location">
        <svg class="location-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
          stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" />
          <circle cx="12" cy="10" r="2.5" />
        </svg>
        <span>Santa Cruz de Tenerife</span>
        <span aria-hidden="true">|</span>
        <span>{{ $t('simpleMode.shipsToSpain') }}</span>
      </p>
      <span class="brand-divider" aria-hidden="true"></span>
    </header>

    <main>
      <section v-if="catalogs.length" class="catalog-section" aria-labelledby="catalog-heading">
        <div class="content-width">
          <h2 id="catalog-heading" class="section-title">{{ $t('simpleMode.catalogs.title') }}</h2>
          <nav class="catalog-grid" :class="{ 'catalog-grid--single': catalogs.length === 1 }"
            :aria-label="$t('simpleMode.catalogs.navLabel')">
            <a v-for="catalog in catalogs" :key="catalog.key" class="catalog-link" :href="catalog.url"
              target="_blank" rel="noopener noreferrer" @click="viewCatalog($event, catalog)">
              <span class="catalog-icon" aria-hidden="true">
                <svg v-if="catalog.key === 'jewelry'" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                  stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M5 4h14l4 7-11 13L1 11 5 4ZM1 11h22M5 4l7 20 7-20M5 4l7 7 7-7" />
                </svg>
                <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"
                  stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="8" width="18" height="14" rx="1.5" />
                  <path d="M8 10V6a4 4 0 0 1 8 0v4" />
                </svg>
              </span>
              <span>{{ catalog.label }}</span>
              <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 12h17M13 5l7 7-7 7" />
              </svg>
            </a>
          </nav>
        </div>
      </section>

      <div class="order-and-delivery">
        <div class="content-width">
          <div v-if="links.orderUrl" class="order-action">
            <a class="order-link" :href="links.orderUrl">
              <span>{{ $t('simpleMode.order') }}</span>
              <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 12h17M13 5l7 7-7 7" />
              </svg>
            </a>
          </div>

          <section class="delivery-section" aria-labelledby="delivery-heading">
            <h2 id="delivery-heading" class="section-title">{{ $t('simpleMode.delivery.title') }}</h2>
            <p class="delivery-intro">{{ $t('simpleMode.delivery.intro') }}</p>

            <div class="delivery-grid">
              <article class="delivery-panel">
                <h3 class="panel-heading">
                  <svg class="panel-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" />
                    <circle cx="12" cy="10" r="2.5" />
                  </svg>
                  {{ $t('simpleMode.delivery.pickupTitle') }}
                </h3>
                <ul class="pickup-points">
                  <li v-for="point in pickupPoints" :key="point">{{ point }}</li>
                </ul>
                <p class="pickup-note">{{ $t('simpleMode.delivery.pickupNote') }}</p>
              </article>

              <article class="delivery-panel">
                <h3 class="panel-heading">
                  <svg class="panel-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m12 2 9 5v10l-9 5-9-5V7l9-5ZM3 7l9 5 9-5M12 12v10M7.5 4.5l9 5" />
                  </svg>
                  {{ $t('simpleMode.delivery.shippingTitle') }}
                </h3>
                <p class="shipping-description">{{ $t('simpleMode.delivery.shippingIntro') }}</p>
                <dl class="shipping-rates">
                  <div class="shipping-rate">
                    <dt>{{ $t('simpleMode.delivery.certified') }}</dt>
                    <dd>{{ $t('simpleMode.delivery.certifiedPrice') }}</dd>
                  </div>
                </dl>
                <aside class="free-shipping" :aria-label="$t('simpleMode.delivery.freeShippingLabel')">
                  <strong>{{ $t('simpleMode.delivery.freeShipping') }}</strong>
                  <span>{{ $t('simpleMode.delivery.freeShippingCondition') }}</span>
                </aside>
              </article>
            </div>
          </section>
        </div>
      </div>
    </main>

    <footer class="site-footer">
      <img class="brand-monogram" src="/simple-mode/logo-monograma.webp" alt="Volpe’s Closet" width="1200"
        height="1000">
    </footer>

    <CatalogViewerModal :catalog="activeCatalog" @close="activeCatalog = null" />
  </div>
</template>

<script setup>
// "Modo simple": single landing page approved by the client (catalogs, order
// button, delivery info). Enabled from the Volpe's Closet WordPress plugin.
const { t, locale, locales, setLocale } = useI18n()
const { getSimpleModeLinks } = useSiteSettings()

// es-ES / en-GB / it-IT, from the locales declared in nuxt.config.ts.
const languages = computed(() => locales.value.map(({ code, name, iso }) => ({ code, name, iso: iso || code })))
const currentIso = computed(() => languages.value.find(language => language.code === locale.value)?.iso || locale.value)

// Links for the current language; any left empty in WordPress use the Spanish ones.
const links = computed(() => getSimpleModeLinks(locale.value))

useHead({
  htmlAttrs: { lang: currentIso },
  title: () => t('simpleMode.title'),
  meta: [
    { name: 'description', content: () => t('simpleMode.metaDescription') }
  ]
})

// Proper nouns, identical in every locale.
const pickupPoints = [
  'Centro Comercial Meridiano',
  'Centro Comercial de Añaza',
  'Polígono del Mayorazgo',
  'La Gallega'
]

// A catalog without a URL in WordPress is hidden rather than shown broken.
const catalogs = computed(() => [
  { key: 'jewelry', label: t('simpleMode.catalogs.jewelry'), url: links.value.catalogs.jewelry },
  { key: 'bags', label: t('simpleMode.catalogs.bags'), url: links.value.catalogs.bags }
].filter(catalog => catalog.url))

// Catalogs open in CatalogViewerModal. The link still opens the PDF in a new
// tab on Ctrl/Cmd/Shift-click, and when the modal would need pdf.js (phones,
// see useCatalogPdf) but the PDF isn't in the WordPress media library, since
// pdf.js can only read it from there.
const { proxyUrl, hasUsableNativeViewer } = useCatalogPdf()
const activeCatalog = ref(null)

function viewCatalog(event, catalog) {
  if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return
  if (!hasUsableNativeViewer() && !proxyUrl(catalog.url)) return
  event.preventDefault()
  activeCatalog.value = { label: catalog.label, url: catalog.url }
}
</script>

<style scoped>
/* Palette and layout from the client's approved design (Volpes-Closet-Codigo-Web). */
.simple-mode {
  --color-white: #FFFFFF;
  --color-black: #000000;
  --color-primary: #6D1371;
  --color-light-gray: #F6F6F6;
  --color-medium-gray: #A0A0A0;
  --color-dark-gray: #636363;
  --color-lavender: #EBE4EB;
  --color-divider: rgba(160, 160, 160, .65);
  --color-panel-border: rgba(160, 160, 160, .7);
  --font-display: Georgia, "Times New Roman", serif;
  --font-body: Arial, Helvetica, sans-serif;
  --content-width: 740px;
  --space-page: clamp(18px, 4vw, 42px);
  --transition: 160ms ease;

  min-height: 100vh;
  background: var(--color-white);
  color: var(--color-black);
  font-family: var(--font-body);
  font-size: 15px;
  line-height: 1.5;
  -webkit-font-smoothing: antialiased;
}

.site-header {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  background: var(--color-white);
  padding: 5px var(--space-page) 19px;
}

.language-switcher {
  position: absolute;
  top: 14px;
  right: var(--space-page);
  display: flex;
  align-items: center;
}

.language-option {
  padding: 4px 8px;
  background: none;
  border: 0;
  color: var(--color-dark-gray);
  font: inherit;
  font-size: 12px;
  letter-spacing: .08em;
  line-height: 1.5;
  cursor: pointer;
  transition: color var(--transition);
}

.language-option + .language-option {
  border-left: 1px solid var(--color-medium-gray);
}

.language-option:hover {
  color: var(--color-black);
}

.language-option--active {
  color: var(--color-primary);
  font-weight: 700;
}

.language-option:focus-visible {
  outline: 2px solid var(--color-primary);
  outline-offset: 2px;
}

.brand-logo {
  width: min(220px, 78%);
  height: auto;
}

.slogan {
  font-family: var(--font-display);
  font-size: clamp(22px, 3.32vw, 34px);
  line-height: 1.22;
  font-style: italic;
  font-weight: 400;
  letter-spacing: -.025em;
  margin-top: 3px;
  max-width: 740px;
}

.location {
  display: flex;
  justify-content: center;
  align-items: center;
  flex-wrap: wrap;
  gap: 5px 8px;
  color: var(--color-dark-gray);
  font-size: 13px;
  line-height: 1.5;
  margin-top: 8px;
  letter-spacing: .01em;
}

.location-icon {
  width: 15px;
  height: 15px;
}

.brand-divider {
  display: block;
  width: 56px;
  height: 1px;
  background: var(--color-primary);
  margin-top: 17px;
}

.content-width {
  width: 100%;
  max-width: var(--content-width);
  margin-inline: auto;
}

.section-title {
  color: var(--color-black);
  font-family: var(--font-display);
  font-size: clamp(23px, 3.15vw, 32px);
  line-height: 1.2;
  font-weight: 400;
  letter-spacing: -.025em;
  text-align: center;
}

.catalog-section {
  background: var(--color-light-gray);
  border-block: 1px solid var(--color-divider);
  padding: 32px var(--space-page) 40px;
}

.catalog-section .section-title {
  margin-bottom: 24px;
}

.catalog-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.catalog-grid--single {
  grid-template-columns: minmax(0, 360px);
  justify-content: center;
}

.catalog-link {
  display: flex;
  align-items: center;
  gap: 14px;
  min-height: 88px;
  padding: 18px 20px;
  background: var(--color-black);
  border: 1px solid var(--color-black);
  color: var(--color-white);
  text-decoration: none;
  font-size: 15px;
  font-weight: 500;
  transition: background var(--transition), border-color var(--transition);
}

.catalog-link:hover {
  background: var(--color-dark-gray);
  border-color: var(--color-dark-gray);
}

.catalog-icon {
  display: grid;
  place-items: center;
  width: 42px;
  height: 42px;
  border: 1px solid var(--color-white);
  border-radius: 50%;
  flex: 0 0 42px;
}

.catalog-icon svg {
  width: 22px;
  height: 22px;
}

.arrow {
  width: 22px;
  height: 22px;
  flex-shrink: 0;
}

.catalog-link .arrow {
  margin-left: auto;
}

.order-and-delivery {
  padding: 30px var(--space-page) 0;
  background: var(--color-white);
}

.order-action {
  display: flex;
  justify-content: center;
  padding-bottom: 30px;
}

.order-link {
  display: inline-flex;
  justify-content: center;
  align-items: center;
  gap: 22px;
  min-height: 55px;
  width: min(340px, 100%);
  padding: 15px 26px;
  color: var(--color-white);
  background: var(--color-primary);
  border: 1px solid var(--color-primary);
  text-decoration: none;
  font-size: 16px;
  font-weight: 500;
  letter-spacing: .025em;
  transition: filter var(--transition);
}

.order-link:hover {
  filter: brightness(.9);
}

.catalog-link:focus-visible,
.order-link:focus-visible {
  outline: 3px solid var(--color-primary);
  outline-offset: 4px;
}

.delivery-section {
  padding-top: 22px;
  border-top: 1px solid var(--color-divider);
}

.delivery-section .section-title {
  font-size: clamp(24px, 2.85vw, 29px);
  margin-bottom: 10px;
}

.delivery-intro {
  max-width: 520px;
  margin: 0 auto 22px;
  text-align: center;
  font-size: 14px;
  line-height: 1.6;
}

.delivery-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
  gap: 14px;
}

.delivery-panel {
  background: var(--color-light-gray);
  border: 1px solid var(--color-panel-border);
  padding: 20px;
  min-width: 0;
}

.panel-heading {
  display: flex;
  align-items: center;
  gap: 9px;
  font-family: var(--font-display);
  font-size: 19px;
  line-height: 1.3;
  font-weight: 400;
  margin-bottom: 13px;
}

.panel-icon {
  color: var(--color-primary);
  width: 19px;
  height: 19px;
  flex-shrink: 0;
}

.pickup-points {
  margin: 0;
  padding-left: 18px;
  list-style: disc;
  font-size: 14px;
  line-height: 1.75;
}

.pickup-note {
  margin-top: 17px;
  font-size: 13px;
  line-height: 1.6;
}

.shipping-description {
  font-size: 13px;
  line-height: 1.6;
}

.shipping-rates {
  margin: 0;
}

.shipping-rate {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  gap: 12px;
  padding-block: 12px;
  border-bottom: 1px solid var(--color-divider);
  font-size: 14px;
}

.shipping-rate dd {
  margin: 0;
  font-family: var(--font-display);
  font-size: 20px;
  white-space: nowrap;
}

.free-shipping {
  margin-top: 15px;
  padding: 11px 14px;
  background: var(--color-lavender);
  color: var(--color-primary);
  border: 1px solid rgba(109, 19, 113, .4);
  font-size: 14px;
  line-height: 1.5;
}

.free-shipping strong,
.free-shipping span {
  display: block;
}

.site-footer {
  display: flex;
  justify-content: center;
  background: var(--color-white);
  padding: 15px 20px 9px;
}

.brand-monogram {
  width: 71px;
  height: auto;
}

@media (max-width: 600px) {
  .site-header {
    padding-top: 8px;
    padding-bottom: 22px;
  }

  /* On phones the switcher sits above the logo instead of overlapping it. */
  .language-switcher {
    position: static;
    align-self: flex-end;
    margin-right: -8px;
  }

  .brand-logo {
    width: min(185px, 76%);
  }

  .slogan {
    max-width: 345px;
  }

  .location {
    margin-top: 12px;
  }

  .catalog-section {
    padding-top: 28px;
    padding-bottom: 30px;
  }

  .catalog-section .section-title {
    margin-bottom: 20px;
  }

  .catalog-grid,
  .catalog-grid--single,
  .delivery-grid {
    grid-template-columns: 1fr;
    gap: 11px;
  }

  .catalog-link {
    min-height: 70px;
    padding: 12px 15px;
  }

  .order-and-delivery {
    padding-top: 26px;
  }

  .order-action {
    padding-bottom: 26px;
  }

  .delivery-panel {
    padding: 17px;
  }

  .site-footer {
    padding-top: 13px;
  }
}

@media (prefers-reduced-motion: reduce) {

  .catalog-link,
  .order-link,
  .language-option {
    transition: none;
  }
}
</style>
