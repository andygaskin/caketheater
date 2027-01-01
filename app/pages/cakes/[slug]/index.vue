<script setup lang="ts">
import Image from "primevue/image";
import { fetchCakeDetail, recordCakeView } from "@/services/cakeDetails";
import { countryName } from "@/utils/country";

const route = useRoute();
const slug = computed(() => String(route.params.slug || ""));

const {
  data: cakeDetail,
  pending,
  error,
  status,
  refresh,
} = await useAsyncData(
  () => `cake:${slug.value}`,
  async () => {
    const requestedSlug = slug.value;
    return { requestedSlug, cake: await fetchCakeDetail(requestedSlug) };
  },
  { server: false, lazy: true },
);
const cake = computed(() => cakeDetail.value?.cake);
const { account } = useAccountSession();

function updateFeatured(cakeId: number, featured: boolean) {
  const detail = cakeDetail.value;
  if (!detail || detail.requestedSlug !== slug.value || detail.cake.id !== cakeId) return;
  cakeDetail.value = { ...detail, cake: { ...detail.cake, featured } };
}

if (import.meta.client && !import.meta.dev) {
  const viewedCakeId = computed(() => {
    const detail = cakeDetail.value;
    if (status.value === "success" && detail?.requestedSlug === slug.value && detail.cake.active) {
      return detail.cake.id;
    }
    return undefined;
  });

  watch(
    viewedCakeId,
    (id) => {
      if (id !== undefined) void recordCakeView(id);
    },
    { immediate: true, flush: "post" },
  );
}

const notFound = computed(() => error.value?.statusCode === 404);
const publicDescription = computed(
  () => cake.value?.description.trim() || cake.value?.summary.trim(),
);

function useMediumPreview(event: Event, filename: string) {
  const image = event.currentTarget as HTMLImageElement;
  const mediumSrc = `/cake_images/${filename}_medium.jpg`;
  if (image.getAttribute("src") !== mediumSrc) {
    image.src = mediumSrc;
  }
}

function sizePhotoPreview(event: Event) {
  const image = event.currentTarget as HTMLImageElement;
  image.style.setProperty(
    "--cake-photo-ratio",
    String(image.naturalWidth / image.naturalHeight),
  );
}

function focusPhotoButton(id: number) {
  document.getElementById(`cake-photo-${id}`)?.focus({ preventScroll: true });
}

useSeoMeta({
  title: () =>
    cake.value ? `${cake.value.title} - Cake Theater` : "Cake - Cake Theater",

  description: () => publicDescription.value?.slice(0, 160),
});
</script>

<template>
  <div class="page">
    <div class="detail_holder">
      <template v-if="cake && !pending && !error">
        <h1>{{ cake.title }}</h1>
        <p v-if="!cake.active" class="hidden_notice">
          <i class="pi pi-eye-slash" aria-hidden="true" /> Hidden · Visible to the baker and administrators.
        </p>
        <ul v-if="cake.categories?.length" class="tags">
          <li
            v-for="category in cake.categories"
            :key="`${category.group}:${category.slug}`"
          >
            <NuxtLink :to="`/categories/${category.slug}`">
              {{ category.name }}
            </NuxtLink>
          </li>
        </ul>
        <aside class="cake_meta">
          <i class="baker_avatar pi pi-user" aria-hidden="true"></i>
          <p>
            <NuxtLink
              v-if="cake.baker.slug"
              class="baker_link"
              :to="{
                name: 'profile-slug',
                params: { slug: cake.baker.slug },
              }"
            >
              {{ cake.baker.displayName || cake.baker.slug }}
            </NuxtLink>
            <strong v-else>{{ cake.baker.displayName }}</strong>
            <span
              v-if="cake.baker.premium"
              class="pi pi-star-fill pro_star"
              role="img"
              aria-label="Pro Account"
              title="Pro Account"
            ></span>
            <br />
            <span v-if="cake.baker.country">{{
              countryName(cake?.baker.country, "en")
            }}</span>
          </p>
          <strong v-if="cake.baker.cakeCount != null" class="cake_count">
            {{ cake.baker.cakeCount }}
            {{ cake.baker.cakeCount === 1 ? "Cake" : "Cakes" }}
          </strong>
          <NuxtLink
            v-if="!account?.isAdmin && account?.slug && account.slug === cake.baker.slug"
            :to="{ name: 'cakes-slug-edit', params: { slug: cake.slug } }"
            class="edit_cake"
          >
            <i class="pi pi-pencil" aria-hidden="true" /> Edit Cake
          </NuxtLink>
          <ul
            v-if="cake.baker.badges?.length"
            class="baker_badges"
            aria-label="Baker badges"
          >
            <li v-for="badge in cake.baker.badges" :key="badge.id">
              <button
                type="button"
                :aria-label="badge.name"
                @click="($event.currentTarget as HTMLButtonElement).focus()"
                @keydown.esc="($event.currentTarget as HTMLButtonElement).blur()"
              >
                <i class="pi pi-circle-fill" aria-hidden="true" />
                <span aria-hidden="true">{{ badge.name }}</span>
              </button>
            </li>
          </ul>
          <CakeAdminPanel
            v-if="account?.isAdmin"
            :key="cake.id"
            :cake="cake"
            @featured-changed="updateFeatured"
          />
        </aside>
      </template>
      <!--Main cake-->
      <div class="lamplit-parchment">
        <div class="lamplit__bg" aria-hidden="true"></div>
        <div class="lamplit__content">
          <div v-if="pending || status === 'idle'" role="status">Loading…</div>

          <div v-else-if="error" role="alert">
            <template v-if="notFound">
              <h1>Cake not found</h1>
              <p>
                This cake may have been removed, or the link may be incorrect.
              </p>
              <NuxtLink to="/">Browse cakes</NuxtLink>
            </template>
            <template v-else>
              <p>Unable to load this cake. Please try again.</p>
              <button type="button" @click="refresh()">Try again</button>
            </template>
          </div>

          <div v-else-if="cake">
            <section :class="{ cake_holder: cake.images.length }">
              <div v-if="cake.images.length">
                <div v-for="img in cake.images" :key="img.id">
                  <Image
                    class="cake_photo"
                    image-class="cake_image"
                    :src="`/cake_images/${img.filename}_medium.jpg`"
                    :alt="img.description || cake.title"
                    loading="lazy"
                    preview
                    :preview-button-props="{
                      id: `cake-photo-${img.id}`,
                      'aria-label': `Enlarge photo: ${img.description || cake.title}`,
                    }"
                    :pt="{
                      mask: {
                        'aria-label': 'Cake photo preview',
                        style: {
                          '--px-mask-background': 'rgba(0, 0, 0, 0.86)',
                        },
                      },
                    }"
                    @hide="focusPhotoButton(img.id)"
                  >
                    <template #original="preview">
                      <img
                        :class="[preview.class, 'cake_photo_preview']"
                        :style="preview.style"
                        :src="`/cake_images/${img.filename}_large.jpg`"
                        :alt="img.description || cake.title"
                        @click="preview.previewCallback"
                        @load="sizePhotoPreview"
                        @error="useMediumPreview($event, img.filename)"
                      />
                    </template>
                  </Image>
                </div>
              </div>
              <div>
                <div v-if="publicDescription" class="body_text">
                  {{ publicDescription }}
                  <CakeDivider />
                </div>

                <CakeReactions v-if="cake.active" :key="cake.id" :cake-id="cake.id" />

                <section class="comments" aria-labelledby="comments-heading">
                  <h2 id="comments-heading">Comments</h2>

                  <div v-if="cake.comments.length" class="comment_list">
                    <article
                      v-for="comment in cake.comments"
                      :key="comment.id"
                      class="comment"
                    >
                      <p class="comment_author">
                        <NuxtLink
                          v-if="
                            comment.author.slug?.trim() &&
                            comment.author.displayName.trim() &&
                            comment.author.displayName.trim().toLowerCase() !==
                              'anonymous'
                          "
                          :to="{
                            name: 'profile-slug',
                            params: { slug: comment.author.slug },
                          }"
                        >
                          {{ comment.author.displayName }}
                        </NuxtLink>
                        <template v-else>{{
                          comment.author.displayName
                        }}</template>
                      </p>
                      <p class="comment_body">{{ comment.body }}</p>
                    </article>
                  </div>
                  <p v-else>No comments yet.</p>
                </section>
              </div>
            </section>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
<style scoped>
.baker_link,
.cake_meta p strong {
  color: inherit;
  font-size: 1.25rem;
}

.comments {
  margin-block-start: var(--gap_medium);
  font-family: var(--primary-font);
}

.comments h2 {
  margin: 0 0 0.75rem;
}

.comment_list {
  display: grid;
  gap: 0.625rem;
}

.comment {
  padding: 0.75rem 1rem;
  border: 1px solid #dfcbbb;
  border-radius: 10px;
  background: #fff8ef;
  color: #30221e;
  overflow-wrap: anywhere;
}

.comment_author {
  margin: 0 0 0.25rem;
  color: #654038;
  font-size: 0.875rem;
  font-weight: 700;
}

.comment_author a {
  color: inherit;
  text-decoration: none;
}

.comment_author a:hover {
  text-decoration: underline;
}

.comment_body {
  margin: 0;
  line-height: 1.5;
  white-space: pre-line;
}

.tags {
  grid-column: 1 / -1;
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-wrap: wrap;
  gap: var(--gap_small);
  margin-bottom: var(--gap_medium);
}

.tags li {
  min-width: 0;
  max-width: 100%;
}

.tags li a {
  border: 1px solid rgb(255 237 205 / 35%);
  border-radius: 0.6rem;
  font-size: 0.9rem;
  color: #fff2da;
  min-height: 30px;
  padding: var(--gap_xsmall) var(--gap_small);
  overflow-wrap: anywhere;
  text-decoration: none;
  font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
  background: rgb(62 44 82 / 82%);
  display: flex;
  align-items: center;
  transition:
    background-color 150ms,
    border-color 150ms;

  &:hover,
  &:focus-visible {
    background-color: #594269;
    border-color: #f0d4a5;
    text-decoration: underline;
    text-underline-offset: 0.15em;
  }

  &:focus-visible {
    outline: 2px solid #fff2da;
    outline-offset: 2px;
  }
}

.detail_holder {
  display: grid;
  grid-template-columns: minmax(12rem, 20%) minmax(0, 1fr);
  row-gap: var(--gap_small);
  animation: moveUp 1.3s ease-out forwards;

  @media (width < 800px) {
    grid-template-columns: minmax(0, 1fr);
  }
}

.detail_holder > h1 {
  grid-column: 1 / -1;
  color: #fff;
  font-family: var(--primary-font);
  font-size: clamp(2rem, 5vw, 3.5rem);
  text-shadow: 0 1px 1px #0706118a;
  margin-top: var(--gap_large);
  overflow-wrap: anywhere;
}

.hidden_notice {
  grid-column: 1 / -1;
  margin: 0;
  color: #ffdc76;
}

.cake_meta {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  align-content: start;
  align-items: center;
  gap: var(--gap_small);
  background: var(--secondary-color) url("@/assets/images/blue_fabric.webp");
  padding: var(--gap_medium);
  border-radius: 10px;
  color: #fff;
  overflow-wrap: anywhere;
  box-shadow:
    var(--box_shadow),
    inset 0 0 15px rgba(0, 0, 0, 0.2);
}

.pro_star {
  margin-inline-start: 0.3rem;
  color: #ffda80;
  font-size: 0.8rem;
}

.baker_avatar {
  display: grid;
  place-items: center;
  width: 2.75rem;
  aspect-ratio: 1;
  border: 3px double #956b48;
  border-radius: 50%;
  background: #fff2da;
  color: #3e2c52;
  font-size: 1.25rem;
  box-shadow: 0 3px 8px rgb(0 0 0 / 25%);
}

.cake_meta p {
  margin: 0;
  font-size: 0.9rem;
  text-align: left;
}

.edit_cake {
  grid-column: 1 / -1;
  padding: .75rem;
  border-radius: 8px;
  background: #ffdc76;
  color: #432150;
  text-align: center;
  font-family: var(--primary-font);
  font-weight: bold;
  text-decoration: none;
}
.edit_cake:hover { background: #ffec9c; }

.cake_count,
.baker_badges {
  grid-column: 1 / -1;
}

.cake_count {
  margin-top: var(--gap_small);
  font-family: var(--primary-font);
}

.baker_badges {
  display: flex;
  flex-wrap: wrap;
  list-style: none;
  padding: 0;
  margin: 0;
}

.baker_badges button {
  position: relative;
  display: grid;
  place-items: center;
  width: 1.5rem;
  height: 1.5rem;
  padding: 0;
  border: none;
  background: transparent;
  color: #ddac0d;
  cursor: help;
}

.baker_badges .pi {
  font-size: 0.875rem;
  filter: drop-shadow(1px 1px 1px rgb(0 0 0 / 50%));
}

.baker_badges span {
  display: none;
  position: absolute;
  z-index: 2;
  bottom: 100%;
  left: 0;
  width: max-content;
  max-width: 10rem;
  padding: 0.35rem 0.65rem;
  border-radius: 0.35rem;
  background: var(--primary-color);
  color: white;
}

.baker_badges button:hover span,
.baker_badges:not(:has(button:hover)) button:focus span {
  display: block;
}

@media (width < 800px) {
  .baker_badges {
    position: relative;
  }

  .baker_badges button {
    position: static;
    width: 2rem;
    height: 2rem;
  }
}

.lamplit-parchment:only-child {
  grid-column: 1 / -1;
}

.lamplit-parchment {
  opacity: 1;

  animation-duration: 1s;
  animation-fill-mode: backwards;
  /* Ensures the start state (0% keyframe) is applied before the animation begins */
  animation-name: fadeInUp;
  animation-delay: 0.1s;
  /* Optional: adds a delay after page load */

  @media (width<650px) {
    border-radius: 0;
  }
}

@keyframes moveUp {
  /* 0% {
   
    transform: translateY(20px);
  } */

  100% {
    transform: translateY(-50px);
    /* Final position */
  }
}

@keyframes fadeInUp {
  0% {
    opacity: 0;
    transform: translateY(20px);
  }

  100% {
    opacity: 1;
    transform: translateY(0);
    /* Final position */
  }
}

.cake_photo {
  width: 100%;
  margin-bottom: var(--gap_medium);
}

.cake_photo :deep(.cake_image) {
  width: 100%;
  height: auto;
  border-radius: 28px;
  corner-shape: squircle;
  box-shadow: var(--box_shadow);
  border: 1px solid rgb(149 107 72 / 45%);
}

.cake_photo :deep(.p-image-preview-mask) {
  border-radius: 28px;
  cursor: pointer;
}

.cake_photo :deep(.p-image-preview-mask:hover),
.cake_photo :deep(.p-image-preview-mask:focus-visible) {
  background: transparent;
}

.cake_photo :deep(.p-image-preview-icon) {
  display: none;
}

.cake_photo :deep(.p-image-preview-mask:focus-visible) {
  outline: 2px solid currentColor;
  outline-offset: -4px;
}

.cake_photo_preview {
  display: block;
  width: min(
    calc(100vw - 1rem),
    calc((100dvh - 6rem) * var(--cake-photo-ratio, 1))
  );
  height: auto;
}

.cake_holder {
  display: grid;
  grid-template-columns: minmax(0, 3fr) minmax(0, 2fr);
  gap: var(--gap_medium);

  @media (width < 1100px) {
    grid-template-columns: minmax(0, 1fr);
  }
}

p {
  font-family: var(--primary-font);
}
</style>
