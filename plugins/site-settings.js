export default defineNuxtPlugin(async () => {
  const { settings, fetchSiteSettings } = useSiteSettings()

  // Fetched during SSR and reused on the client from the payload, so the
  // page renders in the right mode without a flash of the other one.
  if (settings.value === null) {
    try {
      await fetchSiteSettings()
    } catch (error) {
      console.error('Failed to load site settings:', error)
    }
  }
})
