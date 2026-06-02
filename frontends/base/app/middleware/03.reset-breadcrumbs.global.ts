export default defineNuxtRouteMiddleware(() => {
  const breadcrumb = useBreadcrumbStore()

  breadcrumb.reset()
})
