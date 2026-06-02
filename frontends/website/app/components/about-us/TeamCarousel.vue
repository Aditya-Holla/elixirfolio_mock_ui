<template>
  <UCarousel
    v-slot="{ item }"
    :items="teamMembers"
    arrows
    dots
    :autoplay="{ delay: 3000, stopOnMouseEnter: true, stopOnInteraction: false }"
    :ui="{ viewport: 'overflow-x-hidden overflow-y-visible pt-2' }"
  >
    <TeamMember
      class="flex-1"
      :name="item.name"
      :designation="item.designation"
      :image="item.image"
    >
      <template
        v-if="item.linkedin"
        #social-links
      >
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
    name: 'Sudhir Holla',
    designation: 'Founder & CEO',
    image: '/team-members/sudhir-holla.jpeg',
    linkedin: 'https://www.linkedin.com/in/sudhir-holla-a98759/',
    bio: [
      'Sudhir Holla is one of the founding principals. Sudhir will be responsible for the technology that powers the algo models. Having stepped off the treadmill early thanks to algorithmic and quantitative trading, this venture meets his goal of keeping his grey-cells alive while being productive financially.',
      'Prior to this, Sudhir was a Managing Director in Accenture.',
    ],
  },
  {
    name: 'Prof. Kumar Muthuraman',
    designation: 'Investor & Academic Research',
    image: '/team-members/kumar-muthuraman.png',
    linkedin: 'https://www.linkedin.com/in/kumar-muthuraman-37a2ba5/',
    bio: [
      'Advisor and early investor, Prof. Kumar Muthuraman is Faculty Director of Center for Research and Analytics at the McCombs School of Business in UT Austin. A professor in the Department of Information, Risk and Operations Management and the Department of Finance in University of Texas, Austin, he received his Ph.D. from Stanford University.',
      'Dr. Muthuraman\'s research focuses on decision making under uncertainty. Application areas of interest to him are quantitative finance, operations management and health care.',
    ],
  },
  {
    name: 'Jade Rossback',
    designation: 'Advisor Success, AI Alpha',
    image: '/team-members/jade-rossback.png',
    linkedin: 'https://www.linkedin.com/in/jaderossback/',
    bio: [
      'Jade Rossback brings over 24 years of deep expertise in the financial industry and has built a reputation as a trusted partner to independent financial advisors. His work focuses on helping advisors scale their practices, deepen client relationships, and stay competitive in an ever-evolving landscape. With a career rooted in holistic financial planning, model delivery, and advisor-focused platforms, Jade has supported hundreds of advisors and helped gather billions in client assets by aligning product knowledge with personalized, compliant strategies.',
      'He holds both insurance and securities licenses and brings a rare combination of regulatory experience and practical insight to every partnership.',
      '<b>Ownership Disclosure:</b> Common ownership exists between MyStockDNA and AiAlpha. This affiliation is disclosed in AiAlpha\'s Form ADV.',
    ],
  },
  {
    name: 'Jeff Stukey',
    designation: 'Advisor Success, AI Alpha',
    image: '/team-members/jeff-stukey.jpeg',
    linkedin: 'https://www.linkedin.com/in/jeff-stukey/',
    bio: [
      'Jeff Stukey brings over 24 years of leadership in the financial services industry, known for helping independent advisors grow with clarity, efficiency, and purpose. His career spans investment strategy, advisor training, and practice management — with a proven track record of scaling firms from millions to billions in AUM.',
      'Jeff\'s hands-on experience working with top-performing advisory teams nationwide gives him unique insight into what drives real, sustainable growth. Holding both insurance and securities licenses, he blends strategic expertise with practical, advisor-centric solutions that help firms thrive in a competitive landscape.',
      '<b>Ownership Disclosure:</b> Common ownership exists between MyStockDNA and AiAlpha. This affiliation is disclosed in AiAlpha\'s Form ADV.',
    ],
  },
  {
    name: 'The Chimp',
    designation: 'Inspiration',
    image: '/team-members/the-chimp.png',
    bio: [
      'Just so that no one can blame financial professionals and academics of not having a sense of humor, Mr. Chimp is the one throwing the darts that allows us to pick the stocks that Darwin then optimizes on.',
      'Chimps, Darts, Stocks, Darwin? Click <a href="/darwin" class="text-blue-500 underline">here</a> to find out more.',
    ],
  },
]
</script>
