<template>
  <div>
    <section class="container">
      <OurPartners />
    </section>

    <!-- <section class="mt-16 bg-slate-50 py-16">
      <div class="flex flex-col items-center">
        <h2 class="text-2xl">
          Our Advisor Partners
        </h2>
        <TheDivider class="mt-4 w-24" />
      </div>
      <AdvisorCarousel class="mt-16" />
    </section> -->

    <div class="flex h-full flex-1 flex-col items-center justify-center py-24">
      <p class="text-xl text-slate-500">
        Interested in becoming a partner?
      </p>
      <h3 class="mt-2 text-center text-2xl">
        Contact Us
      </h3>

      <TheDivider class="mt-4 w-24" />

      <address class="mt-8 space-y-8 text-base not-italic">
        <div class="flex items-center space-x-4">
          <UIcon
            name="i-lucide-mail"
            class="text-xl text-primary-500"
          />
          <div>
            <label class="text-base text-gray-600">Email:</label>
            <a
              href="mailto:tellmemore@mystockdna.com"
              class="block"
            >
              tellmemore@mystockdna.com
            </a>
          </div>
        </div>

        <div class="flex items-center space-x-4">
          <UIcon
            name="i-lucide-phone"
            class="text-xl text-primary-500"
          />
          <div>
            <label class="text-base text-gray-600">Phone:</label>
            <div>+(469)-702-1272</div>
          </div>
        </div>
      </address>
    </div>
  </div>
</template>

<script setup lang="ts">
</script>
