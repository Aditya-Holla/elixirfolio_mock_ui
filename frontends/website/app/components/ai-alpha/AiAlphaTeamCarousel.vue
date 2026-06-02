<template>
  <UCarousel
    v-slot="{ item }"
    :items="teamMembers"
    arrows
    dots
    :autoplay="{ delay: 5000, stopOnMouseEnter: true }"
    :ui="{ viewport: 'overflow-x-hidden overflow-y-visible pt-20' }"
  >
    <TeamMember
      class="flex-1"
      :name="item.name"
      :designation="item.designation"
      :image="item.image"
    >
      <template #social-links>
        <NuxtLink
          :to="item.linkedin"
          target="_blank"
          rel="noreferrer noopener"
          class="text-blue-600 text-xl transition-all duration-300 hover:text-blue-700"
        >
          <UIcon name="i-simple-icons-linkedin" />
        </NuxtLink>
      </template>
      <ExpandableTextView is-collapse-only-mobile-view>
        <!-- eslint-disable vue/no-v-html -->
        <p
          v-for="(paragraph, i) in item.bio"
          :key="i"
          v-html="paragraph"
        />
        <!-- eslint-enable vue/no-v-html -->
      </ExpandableTextView>
    </TeamMember>
  </UCarousel>
</template>

<script setup lang="ts">
import TeamMember from '~/components/home/TeamMember.vue'
import ExpandableTextView from '~/components/app/ui/ExpandableTextView.vue'

const teamMembers = [
  {
    name: 'Jade Rossback',
    designation: 'Partner - Advisor Success, AI Alpha',
    image: '/team-members/jade-rossback.png',
    linkedin: 'https://www.linkedin.com/in/jaderossback/',
    bio: [
      'Jade Rossback brings over 24 years of deep expertise in the financial industry and has built a reputation as a trusted partner to independent financial advisors. His work focuses on helping advisors scale their practices, deepen client relationships, and stay competitive in an ever-evolving landscape. With a career rooted in holistic financial planning, model delivery, and advisor-focused platforms, Jade has supported hundreds of advisors and helped gather billions in client assets by aligning product knowledge with personalized, compliant strategies.',
      'He holds both insurance and securities licenses and brings a rare combination of regulatory experience and practical insight to every partnership.',
    ],
  },
  {
    name: 'Jeff Stukey',
    designation: 'Partner - Advisor Success, AI Alpha',
    image: '/team-members/jeff-stukey.jpeg',
    linkedin: 'https://www.linkedin.com/in/jeff-stukey/',
    bio: [
      'Jeff Stukey brings over 24 years of leadership in the financial services industry, known for helping independent advisors grow with clarity, efficiency, and purpose. His career spans investment strategy, advisor training, and practice management — with a proven track record of scaling firms from millions to billions in AUM.',
      'Jeff\'s hands-on experience working with top-performing advisory teams nationwide gives him unique insight into what drives real, sustainable growth. Holding both insurance and securities licenses, he blends strategic expertise with practical, advisor-centric solutions that help firms thrive in a competitive landscape.',
    ],
  },
]
</script>
