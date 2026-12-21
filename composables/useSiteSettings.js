// Settings from the "Volpe's Closet" WordPress plugin. Loaded once per
// request by plugins/site-settings.js and shared with the client via payload.
export const useSiteSettings = () => {
  const settings = useState('site.settings', () => null)

  const fetchSiteSettings = async () => {
    settings.value = await $fetch('/api/wordpress/site-settings')
  }

  const simpleMode = computed(() => settings.value?.simpleMode || {
    enabled: false,
    catalogs: { jewelry: '', bags: '' },
    orderUrl: '',
    languages: {}
  })

  const isSimpleMode = computed(() => simpleMode.value.enabled === true)

  // Links for a locale; any link left empty for that language falls back to
  // the main (Spanish) one.
  const getSimpleModeLinks = (locale) => {
    const main = simpleMode.value
    const translated = main.languages?.[locale] || {}

    return {
      catalogs: {
        jewelry: translated.catalogs?.jewelry || main.catalogs?.jewelry || '',
        bags: translated.catalogs?.bags || main.catalogs?.bags || ''
      },
      orderUrl: translated.orderUrl || main.orderUrl || ''
    }
  }

  return {
    settings: readonly(settings),
    simpleMode,
    isSimpleMode,
    getSimpleModeLinks,
    fetchSiteSettings
  }
}
