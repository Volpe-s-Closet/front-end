// Site-wide settings managed from the "Volpe's Closet" WordPress plugin
// (see wordpress-plugin/volpes-closet). Currently only "Modo simple".

const DEFAULT_SETTINGS = {
  simpleMode: {
    enabled: false,
    catalogs: { jewelry: '', bags: '' },
    orderUrl: ''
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
      catalogs: {
        jewelry: safeUrl(simpleMode.catalogs?.jewelry),
        bags: safeUrl(simpleMode.catalogs?.bags)
      },
      orderUrl: safeUrl(simpleMode.order_url)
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
