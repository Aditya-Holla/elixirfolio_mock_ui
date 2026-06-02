export default function useBreadcrumb(segments: MaybeRef<BreadcrumbSegment[]>) {
  const breadcrumb = useBreadcrumbStore()

  const segmentsRef = isRef(segments) ? segments : ref(segments)

  watchEffect(() => {
    if (segmentsRef.value) breadcrumb.set(segmentsRef.value)
  })

  return { set: breadcrumb.set }
}
