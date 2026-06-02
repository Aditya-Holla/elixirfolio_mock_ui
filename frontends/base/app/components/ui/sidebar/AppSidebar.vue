<script setup lang="ts">
import ChangePasswordModal from '~/components/profile/ChangePasswordModal.vue'

defineProps<{
  links: SidebarLink[]
  footerLinks: SidebarLink[]
}>()

const isExpanded = defineModel({ type: Boolean, default: false })

const store = useAuthStore()
const { logout } = useAuth()
const overlay = useOverlay()

const changePasswordModal = overlay.create(ChangePasswordModal)

const items = [
  [
    {
      label: 'Change Password',
      icon: 'i-lucide-key-round',
      onSelect() {
        changePasswordModal.open()
      },
    },
    {
      label: 'Logout',
      icon: 'i-heroicons-power',
      onSelect() {
        logout()
      },
    },
  ],
]
</script>

<template>
  <aside
    class="flex flex-col"
    :class="isExpanded ? 'w-(--ui-sidebar-expanded-width)' : 'w-(--ui-sidebar-collapsed-width)'"
  >
    <div class="flex-1">
      <div
        class="relative p-4 flex items-center"
        :class="isExpanded ? '' : 'justify-center'"
      >
        <AppLogo
          :minimized="!isExpanded"
          to="/dashboard"
        />
        <UButton
          variant="ghost"
          icon="i-lucide-chevrons-left"
          size="sm"
          class="cursor-pointer absolute right-0 text-dimmed hover:text-white hover:bg-(--ui-bg-sidebar) transition-all duration-150"
          :class="isExpanded ? '' : 'bg-(--ui-sidebar) rotate-180 '"
          @click="isExpanded = !isExpanded"
        />
      </div>

      <hr class="border-accented">

      <ul class="my-4 space-y-2 mx-4">
        <li
          v-for="link in links"
          :key="link.key"
        >
          <AppSidebarLink
            :link="link"
            :is-expanded="isExpanded"
          />
        </li>
      </ul>
    </div>

    <div>
      <slot
        name="footer"
        :is-expanded="isExpanded"
      >
        <ul class="mb-4 mx-4">
          <li
            v-for="link in footerLinks"
            :key="link.key"
          >
            <AppSidebarLink
              :link="link"
              :is-expanded="isExpanded"
            />
          </li>
        </ul>
      </slot>

      <hr class="border-accented">

      <UDropdownMenu
        v-if="store.isLoggedIn"
        :items="items"
        class="px-4"
        arrow
        :content="{ side: 'right', sideOffset: 8 }"
      >
        <UButton
          icon="i-lucide-user-round"
          color="neutral"
          variant="ghost"
          size="lg"
          class="text-left cursor-pointer rounded-none text-dimmed flex justify-center w-full py-4"
        >
          <span
            v-if="isExpanded"
            class="w-full"
          >
            <span class="flex justify-between items-center">
              <span class="font-bold line-clamp-1">{{ store.user.name }}</span>
              <UIcon name="i-lucide-ellipsis-vertical" />
            </span>

            <span class="text-xs line-clamp-1 text-dimmed">{{ store.user.email }}</span>
          </span>
        </UButton>
      </UDropdownMenu>
    </div>
  </aside>
</template>
