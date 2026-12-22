<template>
  <svg class="catalog-spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"
    stroke-linecap="round" aria-hidden="true">
    <circle cx="12" cy="12" r="10" stroke-opacity=".2" />
    <path d="M12 2a10 10 0 0 1 10 10" />
  </svg>
</template>

<script setup>
// Thin ring spinner for the catalog viewer. Takes its color from the
// surrounding text and its size from the parent's CSS (width/height).
</script>

<style scoped>
.catalog-spinner {
  display: block;
  width: 32px;
  height: 32px;
  animation: catalog-spin 900ms linear infinite;
}

@keyframes catalog-spin {
  to {
    transform: rotate(360deg);
  }
}

/* No spinning for reduced motion; a slow fade still shows it's working. */
@media (prefers-reduced-motion: reduce) {
  .catalog-spinner {
    animation: catalog-pulse 1600ms ease-in-out infinite;
  }

  @keyframes catalog-pulse {
    50% {
      opacity: .35;
    }
  }
}
</style>
