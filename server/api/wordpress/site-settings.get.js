// Site-wide settings managed from the "Volpe's Closet" WordPress plugin
// (see wordpress-plugin/volpes-closet). Currently only "Modo simple".

const DEFAULT_SETTINGS = {
  simpleMode: {
    enabled: false,
    catalogs: { jewelry: '', bags: '' },
    orderUrl: '',
    languages: {}
  }
}

// Only allow http(s) links through, so a bad value saved in WordPress can't
// become e.g. a javascript: URL in the page.
function safeUrl(value) {
  if (typeof value !== 'string' || !value.trim()) return ''
  try {
    const url = new URL(value.trim())
    return url.protocol === 'https:' || url.protocol === 'http:' ? url.href : ''
  } catch {
    return ''
  }
}

function normalizeLinks(links) {
  return {
    catalogs: {
      jewelry: safeUrl(links?.catalogs?.jewelry),
      bags: safeUrl(links?.catalogs?.bags)
    },
    orderUrl: safeUrl(links?.order_url)
  }
}

// Per-language links ("en", "it", ...). Empty values mean "use the main
// (Spanish) link" and are resolved on the client by useSiteSettings().
function normalizeLanguages(languages) {
  if (!languages || typeof languages !== 'object' || Array.isArray(languages)) return {}

  return Object.fromEntries(
    Object.entries(languages)
      .filter(([code]) => /^[a-z]{2}$/.test(code))
      .map(([code, links]) => [code, normalizeLinks(links)])
  )
}

// Cached for 60s so every page render doesn't hit WordPress. Errors are not
// cached, so a WordPress outage doesn't pin the fallback for a full minute.
const fetchSiteSettings = defineCachedFunction(async (siteUrl) => {
  const response = await $fetch(`${siteUrl}/wp-json/volpes-closet/v1/settings`, {
    timeout: 5000
  })
  const simpleMode = response?.simple_mode || {}

  return {
    simpleMode: {
      enabled: simpleMode.enabled === true,
      ...normalizeLinks(simpleMode),
      languages: normalizeLanguages(simpleMode.languages)
    }
  }
}, {
  name: 'wordpress-site-settings',
  maxAge: 60,
  swr: true,
  getKey: () => 'default'
})

export default defineEventHandler(async () => {
  const { siteUrl } = useRuntimeConfig().public

  if (!siteUrl) {
    return DEFAULT_SETTINGS
  }

  try {
    return await fetchSiteSettings(siteUrl)
  } catch (error) {
    // Plugin missing or WordPress unreachable: keep the normal shop running.
    console.error('WordPress site settings unavailable, using defaults:', error?.message || error)
    return DEFAULT_SETTINGS
  }
})
