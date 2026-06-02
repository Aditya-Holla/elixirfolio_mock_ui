export default function (fieldKey: string | null | undefined): ComputedRef<string> | undefined {
  if (!fieldKey) {
    return
  }

  const errors = inject('errors', ref(null))

  return computed(() => {
    if (!errors.value || !errors.value[fieldKey]) {
      return
    }

    return errors.value[fieldKey][0]
  })
}
