<template>
  <UCarousel
    v-slot="{ item }"
    :items="advisorPartners"
    :ui="{ item: 'basis-full md:basis-1/4 select-none' }"
    :autoplay="{ delay: 3000, stopOnMouseEnter: true, stopOnInteraction: false }"
    loop
    arrows
  >
    <AdvisorSlide :advisor-partner="item" />
  </UCarousel>
</template>

<script setup lang="ts">
import AdvisorSlide from '~/components/partner/AdvisorCarousel/AdvisorSlide.vue'

import LynchFinancial from '~/assets/images/advisor-partners/lynch-financial.png'
import VitalStoneFinancial from '~/assets/images/advisor-partners/vital-stone-financial.png'
import FBSGroup from '~/assets/images/advisor-partners/FBS-group.png'
import WealthPaver from '~/assets/images/advisor-partners/wealth-paver.png'
import IASPartnership from '~/assets/images/advisor-partners/ias-partnership.png'
import SierraWG from '~/assets/images/advisor-partners/sierrawg.png'
import TrendEquitiesFunds from '~/assets/images/advisor-partners/trend-equities-funds.png'
import FoxstoneFinancial from '~/assets/images/advisor-partners/foxstone-financial.png'
import BermanCapitalManagement from '~/assets/images/advisor-partners/berman-capital-management.png'
import IntegrityFinancial from '~/assets/images/advisor-partners/integrity-financial.svg'
import InvestingPlan from '~/assets/images/advisor-partners/investing-plan.png'
import FirstGenPlanning from '~/assets/images/advisor-partners/first-gen-planning.png'
import GameChangerWealth from '~/assets/images/advisor-partners/game-changer-wealth.svg'

const advisorPartners = [
  {
    link: '//mytimeequity.com',
    imgSrc: '/partners/my-time-equity.png',
    label: 'mytimeequity.com',
    internalLink: '/mte-portfolios',
  },
  {
    link: '//lynchfinancialadvisors.com',
    imgSrc: LynchFinancial,
    label: 'lynchfinancialadvisors.com',
  },
  {
    link: '//vitalstonefinancial.com',
    imgSrc: VitalStoneFinancial,
    label: 'vitalstonefinancial.com',
  },
  { link: '//fbsgroup.co', imgSrc: FBSGroup, label: 'fbsgroup.co' },
  {
    link: '//wealthpaver.com',
    imgSrc: WealthPaver,
    label: 'wealthpaver.com',
    internalLink: '/wealth-paver-portfolios',
  },
  {
    link: '//iaspartnership.com',
    imgSrc: IASPartnership,
    label: 'iaspartnership.com',
  },
  {
    link: 'http://www.sierrawg.com',
    imgSrc: SierraWG,
    label: 'sierrawg.com',
  },
  {
    imgSrc: TrendEquitiesFunds,
    internalLink: '/tef-portfolios',
  },
  {
    link: '//foxstonefinancial.com/about',
    imgSrc: FoxstoneFinancial,
    label: 'foxstonefinancial.com',
  },
  {
    link: '//bermancapitalmanagement.com',
    imgSrc: BermanCapitalManagement,
    label: 'bermancapitalmanagement.com',
  },
  {
    link: '//integrityfinl.com/about',
    imgSrc: IntegrityFinancial,
    label: 'integrityfinl.com',
  },
  {
    link: '//investing-plan.com',
    imgSrc: InvestingPlan,
    label: 'investing-plan.com',
  },
  {
    link: '//firstgenplanning.com',
    imgSrc: FirstGenPlanning,
    label: 'firstgenplanning.com',
  },
  {
    link: '//gamechangerwm.com',
    imgSrc: GameChangerWealth,
    label: 'gamechangerwm.com',
  },
]
</script>
