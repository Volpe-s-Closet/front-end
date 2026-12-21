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
    orderUrl: ''
  })

  const isSimpleMode = computed(() => simpleMode.value.enabled === true)

  return {
    settings: readonly(settings),
    simpleMode,
    isSimpleMode,
    fetchSiteSettings
  }
}
