<template>
  <!-- "Modo simple" (toggled from the WordPress plugin) replaces the whole shop
       with a single landing page; the regular site is untouched otherwise. -->
  <SimpleModeLanding v-if="isSimpleMode" />
  <NuxtLayout v-else>
    <NuxtPage />
  </NuxtLayout>
</template>

<script setup>
const { isSimpleMode } = useSiteSettings()
</script>
