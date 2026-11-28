<template>
  <section class="lamplit-parchment body_text contact-panel">
    <h1>Contact!</h1>

    <p>
      <a href="mailto:andy@caketheater.com">andy@caketheater.com</a>
    </p>
  </section>
</template>

<style scoped>
.contact-panel {
  max-width: 52rem;
  margin-inline: auto;
  padding: clamp(1rem, 4vw, var(--gap_large));
  line-height: 1.5;
}

.contact-panel p {
  margin-block: var(--gap_medium) 0;
}
</style>
