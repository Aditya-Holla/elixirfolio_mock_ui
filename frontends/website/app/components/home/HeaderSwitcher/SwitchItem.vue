<template>
  <div
    id="intro-text"
    class="absolute px-4 text-center"
  >
    <span class="text-[1.7rem] leading-[1.175] text-gray-700 lg:px-0 lg:text-[3rem]">
      <slot />
    </span>

    <span class="text-base text-gray-500 lg:text-xl mt-4 block">
      <slot name="sub-text" />
    </span>
  </div>
</template>
