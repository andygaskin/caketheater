<script setup lang="ts">
import basementImage from "~/assets/images/basement1.webp";
</script>

<template>
  <footer class="site-footer">
    <div class="footer-details">
      <div>
        <NuxtLink to="/about">About Cake Theater</NuxtLink>
        <i class="pi pi-circle-fill" aria-hidden="true"></i>
        <NuxtLink to="/advertise">Advertise</NuxtLink>
        <i class="pi pi-circle-fill" aria-hidden="true"></i>
        <NuxtLink to="/contact">Contact</NuxtLink>
      </div>
      <div>&copy;{{ new Date().getFullYear() }} Cake Theater</div>
    </div>

    <div class="basement-surround">
      <div class="basement">
        <img
          class="basement-image"
          :src="basementImage"
          alt=""
          width="1536"
          height="1035"
          loading="lazy"
          decoding="async"
        />
        <NuxtLink
          class="blog-link"
          to="/blog-archive/"
          aria-label="Old Blog Archive"
        />
      </div>
    </div>
  </footer>
</template>

<style scoped>
.site-footer {
  /* margin-top: var(--gap_large); */
  /* background: #100e19; */
  border-top: 5px solid rgb(255 219 171 / 15%);
  /* border-bottom: 5px solid rgb(255 219 171 / 15%); */
  text-align: center;
  font-size: 0.875rem;
  color: #fff;
  font-family: Georgia, "Times New Roman", Times, serif;
}

.basement {
  position: relative;
  max-width: 1536px;
  margin-inline: auto;
}

.basement-image {
  display: block;
  width: 100%;
  height: auto;
}

@media (min-width: 768px) {
  .basement-surround {
    background: url("@/assets/images/basement_dirt.png") center top / auto 100%
      repeat-x;
  }

  .basement {
    width: 90%;
  }
}

.blog-link {
  position: absolute;
  /* Box center at (940, 781) in the 1536 × 1035 image. */
  left: 61.2%;
  top: 75.46%;
  width: max(4.2%, 44px);
  height: max(5.4%, 44px);
  transform: translate(-50%, -50%);
  border-radius: 4px;
}

.blog-link:hover,
.blog-link:focus-visible {
  outline: 2px solid #ffdbab;
  outline-offset: 2px;
  background: rgb(255 219 171 / 15%);
}

.footer-details {
  padding: var(--gap_medium) var(--gap_small);

  line-height: 1.6;
}

.footer-details a {
  color: inherit;
}

.footer-details i {
  font-size: 0.3rem;
  vertical-align: middle;
  margin: var(--gap_xsmall);
}
</style>
