<script setup lang="ts">
useHead({ title: "Submit a Cake - Cake Theater" });
</script>

<template>
  <section class="lamplit-parchment body_text">
    <h1>Submit a Cake</h1>
    <img
      src="@/assets/images/under_construction.png"
      alt="Under construction"
      style="display: block; max-width: min(300px, 100%); height: auto; margin: 0 auto"
    >
    <p>We’re getting ready to accept cake submissions again. Check back soon!</p>
    <NuxtLink to="/">Back to Cake Theater</NuxtLink>
  </section>
</template>
