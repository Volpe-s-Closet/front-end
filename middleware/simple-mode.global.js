// In "Modo simple" the site is a single page: every other route goes to "/".
// Temporary (302) redirect because the mode can be switched off at any time.
export default defineNuxtRouteMiddleware((to) => {
  const { isSimpleMode } = useSiteSettings()

  if (isSimpleMode.value && to.path !== '/') {
    return navigateTo('/', { redirectCode: 302 })
  }
})
