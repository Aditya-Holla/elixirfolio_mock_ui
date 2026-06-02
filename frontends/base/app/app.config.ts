export default defineAppConfig({
  ui: {
    colors: {
      primary: 'indigo',
      secondary: 'amber',
      neutral: 'gray',
    },
    breadcrumb: {
      variants: {
        active: {
          true: {
            link: 'text-[var(--ui-text)]',
          },
        },
      },
    },
    icons: {
      loading: 'i-eos-icons-three-dots-loading',
      arrowLeft: 'i-lucide-chevron-left',
      arrowRight: 'i-lucide-chevron-right',
    },
    button: {
      slots: { base: 'disabled:opacity-50' },
    },
    selectMenu: {
      slots: {
        trailingIcon: 'group-data-[state=open]:rotate-180 transition-transform duration-200',
      },
    },
    table: {
      slots: {
        base: 'table-auto',
        td: 'p-2 text-xs lg:text-sm text-muted whitespace-nowrap [&:has([role=checkbox])]:pe-0',
        th: 'text-xs px-2',
      },
    },
  },
})
