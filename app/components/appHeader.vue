<script setup lang="ts">
import { categoryMenu } from "@/constants/categories";
import { tierLinks } from "@/constants/tiers";
import Dialog from "primevue/dialog";

defineProps<{
  showIntro?: boolean | null;
}>();

const bulb_clicks = ref<number[]>([]);
const comingSoonVisible = ref(false);
const comingSoonTitle = ref("");
const route = useRoute();
const { account, busy, errorMessage, sign } = useAccountSession();

const closeMenuPopovers = () => {
  closePopover("menu_dropdown");
  closePopover("menu_dropdown_tiers");
  closePopover("menu_dropdown_mobile");
  closePopover("account_dropdown");
};

const showComingSoon = (title: string) => {
  closeMenuPopovers();
  comingSoonTitle.value = title;
  comingSoonVisible.value = true;
};

const toggleBulb = (n: number) => {
  const selected_bulb = document.querySelector(
    `.bulb:nth-child(${n}) .bulb_glow`,
  ) as HTMLElement;

  if (selected_bulb) {
    if (selected_bulb.classList.contains("flicker")) {
      selected_bulb.classList.replace("flicker", "power_down");
    } else {
      selected_bulb.classList.replace("power_down", "flicker");
    }
  }

  //this is to track click order to be used as a "secret code" or easter egg later.
  bulb_clicks.value.push(n);
  if (bulb_clicks.value.length > 4) {
    bulb_clicks.value.shift();
  }
};

const closePopover = (whichPopover: string) => {
  const popover = document.getElementById(whichPopover) as HTMLElement | null;
  popover?.hidePopover();
};

let mobileMenuBreakpoint: MediaQueryList | undefined;

onMounted(() => {
  mobileMenuBreakpoint = window.matchMedia("(width <= 1100px)");
  mobileMenuBreakpoint.addEventListener("change", closeMenuPopovers);
});

onBeforeUnmount(() => {
  mobileMenuBreakpoint?.removeEventListener("change", closeMenuPopovers);
});

watch(() => route.path, closeMenuPopovers);
</script>

<template>
  <header class="site-header">
    <div class="account_actions">
      <NuxtLink
        class="submit_cake"
        :to="account ? '/submit-cake' : '/login?next=submit-cake'"
        @click="closeMenuPopovers"
      >
        Submit a Cake <i class="pi pi-plus" aria-hidden="true" />
      </NuxtLink>
      <NuxtLink
        v-if="!account"
        to="/login"
        class="login_link"
        @click="closeMenuPopovers"
      >
        <span>Log In</span>
      </NuxtLink>
      <template v-else>
        <button
          type="button"
          class="login_link"
          popovertarget="account_dropdown"
        >
          <span>{{ account.displayName || account.username }}</span>
          <i class="pi pi-chevron-down" aria-hidden="true" />
        </button>
        <div
          id="account_dropdown"
          popover
          class="menu_dropdown account_dropdown"
        >
          <div class="account_counts">
            <button
              type="button"
              aria-haspopup="dialog"
              @click="showComingSoon('Coins')"
            >
              <img class="coin_icon" src="@/assets/images/coin.png" alt="" />
              <span>
                <strong>{{ account.coins }}</strong>
                {{ account.coins === 1 ? "Coin" : "Coins" }}
              </span>
            </button>
            <NuxtLink
              :to="{
                name: 'profile-slug',
                params: { slug: account.slug },
              }"
              @click="closeMenuPopovers"
            >
              <i class="pi pi-trophy" aria-hidden="true" />
              <span
                ><strong>{{ account.badges ?? "—" }}</strong> Badges</span
              >
            </NuxtLink>
          </div>
          <NuxtLink
            :to="{
              name: 'profile-slug',
              params: { slug: account.slug },
            }"
            @click="closeMenuPopovers"
          >
            Profile &amp; Cakes
          </NuxtLink>
          <NuxtLink to="/account-settings" @click="closeMenuPopovers">
            Account Settings
          </NuxtLink>
          <NuxtLink to="/contact" @click="closeMenuPopovers">
            Help &amp; Support
          </NuxtLink>
          <hr />
          <button type="button" :disabled="busy" @click="sign()">
            Log Out
          </button>
          <p v-if="errorMessage" role="alert">{{ errorMessage }}</p>
        </div>
      </template>
    </div>

    <!--menu-->
    <nav class="main_nav" aria-label="Main navigation">
      <div class="menu_item_holder">
        <div class="menu_group">
          <button
            class="menu_item"
            style="anchor-name: --menu_item_cakes"
            popovertarget="menu_dropdown"
          >
            Cakes <i class="pi pi-chevron-down" />
          </button>
          <button
            class="menu_item"
            style="anchor-name: --menu_item_tiers"
            popovertarget="menu_dropdown_tiers"
          >
            Tiers <i class="pi pi-chevron-down" />
          </button>
        </div>

        <NuxtLink to="/" class="logo" @click="closeMenuPopovers"
          ><img
            src="@/assets/images/logo.webp"
            alt="Cake Theater logo"
            width="303"
            height="112"
        /></NuxtLink>

        <div class="menu_group">
          <NuxtLink
            to="/directory"
            class="menu_item"
            @click="closeMenuPopovers"
          >
            Baker Directory
          </NuxtLink>
          <button
            type="button"
            class="menu_item"
            aria-haspopup="dialog"
            @click="showComingSoon('Market')"
          >
            Market
          </button>
        </div>
        <button
          type="button"
          class="mobile_menu_toggle"
          aria-label="Main menu"
          popovertarget="menu_dropdown_mobile"
        >
          <i class="pi pi-bars" aria-hidden="true" />
        </button>
      </div>
      <div
        id="menu_dropdown"
        popover
        style="position-anchor: --menu_item_cakes"
        class="menu_dropdown menu_dropdown_cakes"
      >
        <div v-for="category in categoryMenu" :key="category.slug">
          <h3>{{ category.name }}</h3>

          <ul>
            <li v-for="item in category.children" :key="item.slug">
              <NuxtLink
                :to="`/categories/${item.slug}`"
                @click="closePopover('menu_dropdown')"
              >
                <!-- <NuxtLink :to="`/`"> -->
                {{ item.name }}
              </NuxtLink>
            </li>
          </ul>
        </div>
      </div>
      <div
        id="menu_dropdown_tiers"
        style="position-anchor: --menu_item_tiers"
        popover
        class="menu_dropdown"
      >
        <ul>
          <li v-for="link in tierLinks" :key="link.to">
            <NuxtLink :to="link.to" @click="closeMenuPopovers">
              {{ link.label }}
            </NuxtLink>
          </li>
        </ul>
      </div>
      <div
        id="menu_dropdown_mobile"
        class="menu_dropdown menu_dropdown_mobile"
        popover
      >
        <NuxtLink to="/cakes" @click="closeMenuPopovers">Cakes</NuxtLink>
        <NuxtLink to="/tiers" @click="closeMenuPopovers">Tiers</NuxtLink>
        <NuxtLink to="/directory" @click="closeMenuPopovers">
          Baker Directory
        </NuxtLink>
        <button
          type="button"
          aria-haspopup="dialog"
          @click="showComingSoon('Market')"
        >
          Market
        </button>
      </div>
    </nav>

    <Dialog
      v-model:visible="comingSoonVisible"
      :header="comingSoonTitle"
      modal
      dismissable-mask
      :draggable="false"
      :style="{ width: '24rem', maxWidth: 'calc(100vw - 2rem)' }"
    >
      <img
        src="@/assets/images/under_construction.png"
        alt="Under construction"
        style="display: block; max-width: 100%; height: auto; margin: 0 auto"
      />
      <p>Coming soon! Under construction! Probably!</p>
    </Dialog>

    <Transition name="intro">
      <div v-show="showIntro" class="text_holder">
        <h1>Where cakes take center stage</h1>
        <div class="flex_align tagline">
          <h2>Share your designs</h2>
          <i class="pi pi-star pi-spin mobile_hide" style="color: #dbc7fe" />
          <h2>Spark fresh ideas</h2>
        </div>
      </div>
    </Transition>

    <!--Plank-->
    <div class="plank">
      <div class="bulb_holder">
        <div v-for="n in 5" :key="n" class="bulb" @mousedown="toggleBulb(n)">
          <div class="wire" />
          <img src="@/assets/images/bulb.png" alt="Bulb" />
          <div class="bulb_glow flicker" />
        </div>
      </div>
      <img src="@/assets/images/plank.webp" alt="plank" />
    </div>
    <!--END plank-->
  </header>
</template>

<style scoped>
.bulb_holder {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  padding: 0 10%;
  width: 100%;
  position: absolute;
  top: 5px;
}

.bulb {
  position: relative;
  width: 60px;
  height: 80px;
  cursor: pointer;
  transform-origin: top center;
  transform: rotate(-4deg);
  animation: sway 3.5s ease-in-out infinite;
  animation-delay: calc(sibling-index() * 300ms);
}

@media (width < 750px) {
  .bulb:nth-child(even) {
    display: none;
  }
}

/* .bulb:nth-child(odd) {
  transform: translateY(4px);
}

.bulb:nth-child(even) {
  transform: translateY(-2px);
} */
.wire {
  position: absolute;
  top: -px;
  left: 50%;
  transform: translateX(-50%);

  width: 3px;
  height: 10px;

  background: rgba(80, 60, 40, 0.7);
}

.bulb_glow {
  position: absolute;
  top: 60%;
  left: 50%;
  transform: translate(-50%, -40%);
  width: 120px;
  height: 165px;
  border-radius: 50%;

  background: radial-gradient(
    circle,
    rgba(255, 214, 80, 0.6) 0%,
    rgba(255, 160, 60, 0.35) 25%,
    rgba(255, 140, 40, 0.15) 45%,
    rgba(255, 120, 20, 0.05) 65%,
    transparent 80%
  );

  filter: blur(8px);
  z-index: 1;

  &.flicker {
    animation: flicker 2.5s infinite ease-in-out;
  }

  &.power_down {
    animation: power_down 0.2s forwards;
  }
}

@keyframes flicker {
  0% {
    opacity: 0.9;
    transform: translate(-50%, -40%) scale(1);
  }

  5% {
    opacity: 1;
    transform: translate(-50%, -40%) scale(1.02);
  }

  10% {
    opacity: 0.85;
  }

  20% {
    opacity: 1;
  }

  35% {
    opacity: 0.92;
  }

  50% {
    opacity: 1;
    transform: translate(-50%, -40%) scale(1.03);
  }

  65% {
    opacity: 0.88;
  }

  80% {
    opacity: 1;
  }

  100% {
    opacity: 0.95;
    transform: translate(-50%, -40%) scale(1);
  }
}

@keyframes power_down {
  0% {
    opacity: 1;
  }

  20% {
    opacity: 0.6;
  }

  40% {
    opacity: 1;
  }

  50% {
    opacity: 0.3;
  }

  100% {
    opacity: 0;
  }
}

@keyframes sway {
  0% {
    transform: rotate(-4deg);
  }

  50% {
    transform: rotate(2deg);
  }

  100% {
    transform: rotate(-4deg);
  }
}

.bulb-glow::after {
  content: "";
  position: absolute;
  inset: 0;

  background: radial-gradient(
    circle,
    rgba(255, 220, 140, 0.4),
    transparent 60%
  );

  mix-blend-mode: color-dodge;
  opacity: 0.4;
}

.logo {
  margin-left: var(--gap_large);
  margin-right: var(--gap_large);
  filter: drop-shadow(5px 5px 8px rgba(0, 0, 0, 0.3));
}

.menu_item_holder {
  display: flex;
}

.menu_group {
  display: flex;
  align-items: flex-end;
  column-gap: 50px;
  z-index: 100;
}

.menu_item {
  /* outline: 1px solid orange; */
  border-radius: 5px;
  padding: var(--gap_small);
  margin-top: 20px;
  color: #fff;
  border: none;
  background: none;
  cursor: pointer;
  font-family: var(--primary-font);
  font-size: 1.6rem;
  font-weight: 600;
  text-decoration: none;
  text-shadow: 1px 1px 1px rgba(0, 0, 0, 0.418);
  display: flex;
  align-items: center;
  gap: 9px;

  &:hover {
    /* text-decoration: underline; */
    background: rgba(255, 255, 255, 0.123);
  }

  i {
    font-size: 1rem;
    color: #a97fca;
    /* text-shadow: 1px 1px 1px rgba(0, 0, 0, 0.418); */
  }
}

/* ::backdrop {
  background-color: rgba(0, 0, 0, 0.3);
  backdrop-filter: blur(0.5px);
} */

.menu_dropdown {
  font-family: var(--primary-font);
  margin-top: var(--gap_small);
  padding: var(--gap_large);
  background: #f2ecf3;
  border-radius: 30px;
  box-shadow:
    0.6px 1.1px 3.9px #2d04352c,
    5px 9px 31px #29022e36;
  position: absolute;
  border: none;

  position-area: bottom span-right;
  corner-shape: squircle;

  border-top: 1px solid rgb(202, 91, 204);
  /* border-left: 1px solid rgb(220, 150, 221); */

  grid-template-columns: repeat(var(--menu-columns, 1), 1fr);
  gap: var(--gap_medium);

  @media (prefers-reduced-motion: no-preference) {
    opacity: 0;
    transform: translateY(-6px);
    transition-property: opacity, transform, display, overlay;
    transition-duration: 150ms;
    transition-timing-function: ease-out;
    transition-behavior: allow-discrete;
  }

  &:popover-open {
    display: grid;

    @media (prefers-reduced-motion: no-preference) {
      opacity: 1;
      transform: translateY(0);
      transition-duration: 210ms;
    }
  }

  ul {
    list-style: none;
    padding-left: 0;
    margin-top: var(--gap_small);
    margin-bottom: var(--gap_medium);
    color: #231f20;
    width: 100%;
    background: #fff;
    border-radius: 10px;
    padding: 15px;
    box-shadow:
      inset 0.6px 1.1px 1.9px #0000001a,
      inset 2px 2px 31px #0000001f;
  }

  li {
    opacity: 0.5;
    animation: fade_in 0.2s ease-out forwards;
    animation-delay: calc(sibling-index() * 50ms);

    font-size: 1.2rem;
    font-family: var(--primary-font);
    font-weight: 500;
  }

  button {
    background: none;
    border: 0;
    cursor: pointer;
    font: inherit;
    text-align: left;
  }

  a,
  button {
    width: 100%;
    text-decoration: none;
    color: rgb(146, 13, 146);
    border-radius: 16px;
    outline: 2px solid transparent;
    padding: 10px;
    display: flex;
    align-items: center;
    align-content: center;

    @media (prefers-reduced-motion: no-preference) {
      transition:
        background-color 70ms ease-out,
        color 70ms ease-out,
        outline-color 70ms ease-out,
        box-shadow 70ms ease-out;
    }

    &:hover,
    &:focus-visible {
      background-color: #ffec9c;
      color: #503516;
      outline-color: #fff;
      box-shadow: 0 3px 7px #35231f45;
      transition-duration: 0s;
    }
  }
}

.menu_dropdown_cakes {
  --menu-columns: 4;
}

.mobile_menu_toggle,
.menu_dropdown_mobile:popover-open {
  display: none;
}

@media (width <= 1100px) {
  .main_nav {
    width: 100%;
  }

  .menu_item_holder {
    display: grid;
    grid-template-columns: 1fr auto 1fr;
    align-items: center;
    anchor-name: --mobile-menu-row;
  }

  .menu_group {
    display: none;
  }

  .logo {
    grid-column: 2;
    grid-row: 1;
    margin-inline: 0;
  }

  .logo img {
    display: block;
    width: clamp(9rem, 48vw, 15rem);
    height: auto;
  }

  .mobile_menu_toggle {
    display: grid;
    grid-column: 1;
    grid-row: 1;
    place-items: center;
    justify-self: start;
    width: 44px;
    height: 44px;
    padding: 0;
    border: 1px solid #dbc7fe99;
    border-radius: 12px;
    background: #211638b3;
    color: #fff;
    cursor: pointer;
  }

  .mobile_menu_toggle i {
    font-size: 1.25rem;
  }

  .mobile_menu_toggle:focus-visible {
    outline: 2px solid #a466c7;
    outline-offset: 2px;
  }

  .menu_dropdown_mobile {
    position-anchor: --mobile-menu-row;
    position-area: bottom;
    justify-self: start;
    width: min(24rem, calc(100vw - 2rem));
    max-height: min(32rem, 65dvh);
    margin: 0.5rem 0 0;
    padding: 0.75rem;
    overflow-y: auto;
    overscroll-behavior: contain;
    border-radius: 16px;
    color: #4c235d;
    gap: 0.25rem;

    &:popover-open {
      display: grid;
    }

    a,
    button {
      min-height: 44px;
      padding: 0.625rem 0.75rem;
    }
  }
}

@media (prefers-reduced-motion: no-preference) {
  @starting-style {
    .menu_dropdown:popover-open {
      transform: translateY(-6px);
    }
  }
}

@keyframes fade_in {
  0% {
    transform: translateY(-2px);
    opacity: 0.1;
  }

  100% {
    opacity: 1;
  }
}

.plank {
  position: relative;
  z-index: 1;

  @media (width < 600px) {
    height: 65px;
    width: 100%;
  }

  & img {
    width: 100%;

    @media (width < 850px) {
      height: 100%;
      object-fit: cover;
      object-position: left;
    }
  }
}

.tagline {
  margin-top: var(--gap_xsmall);
}

.text_holder {
  height: auto;
  transition: all 1s ease-in-out;
  text-align: center;
  margin-bottom: var(--gap_large);
  margin-top: var(--gap_medium);
}

/* .intro-enter-active,
.intro-leave-active {
  overflow: hidden;
} */

.intro-enter-from,
.intro-leave-to {
  max-height: 0;
  opacity: 0;
  margin-top: 0;
  margin-bottom: 0;
  filter: blur(0.5rem);
}

.intro-enter-to,
.intro-leave-from {
  max-height: 500px;
  opacity: 1;
  margin-bottom: var(--gap_large);
  margin-top: var(--gap_medium);
}

.site-header {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-direction: column;
  padding: var(--gap_large);
  padding-block-start: var(--gap_xsmall);

  @media (width <= 1100px) {
    padding-inline: 1rem;
  }
}

.account_actions {
  align-self: flex-end;
  display: flex;
  align-items: center;
  gap: clamp(0.25rem, 2vw, 1rem);
  max-width: 100%;
  margin-block: var(--gap_xsmall) var(--gap_small);
  font-family: var(--primary-font);
}

.submit_cake,
.login_link {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  min-height: 44px;
  white-space: nowrap;
  text-decoration: none;
}

.submit_cake {
  background: #ffdc76;
  color: #432150;
  padding: 0.5rem clamp(0.65rem, 2vw, 1rem);
  border-radius: 2rem;
  font-weight: 700;
  box-shadow:
    inset 0 -2px #d99836,
    0 2px 5px #15051a55;

  &:hover,
  &:focus-visible {
    background: #ffec9c;
    outline: 2px solid white;
  }

  i {
    font-size: 0.85rem;
    font-weight: bold;
  }
}

.account_dropdown {
  font-family: system-ui, "Segoe UI", sans-serif;
  position-anchor: --account-toggle;
  position-area: bottom span-left;
  @supports not (position-area: bottom) {
    inset: 3.75rem 1rem auto auto;
  }
  justify-self: end;
  width: min(18rem, calc(100vw - 2rem));
  margin: 0.5rem 0 0;
  max-height: 75dvh;
  overflow-y: auto;
  gap: 0.25rem;
  padding: 0.75rem;
  border-radius: 1rem;
  color: #4c235d;

  a,
  button {
    min-height: 44px;
  }

  hr {
    width: 100%;
    border: 0;
    border-top: 1px solid #dacbdf;
    margin: 0.25rem 0;
  }
}

.account_counts {
  display: grid;
  margin-block-end: var(--gap_small);
  grid-template-columns: 1fr 1fr;
  gap: 0.5rem;
  background: white;
  border-radius: 8px;

  a,
  button {
    flex-direction: column;
    justify-content: center;
    gap: 0.25rem;
  }

  i {
    color: #996008;
    font-size: 1.25rem;
  }
}

.login_link {
  anchor-name: --account-toggle;
  background: transparent;
  border: 0;
  font-size: 1rem;
  min-width: 0;
  cursor: pointer;
  padding: var(--gap_xsmall) var(--gap_small);
  border-radius: 5px;
  color: #fff;
  font-family: var(--primary-font);
  line-height: 1.25;
  text-decoration: none;
  text-shadow: 1px 1px 1px rgba(0, 0, 0, 0.418);

  span {
    overflow: hidden;
    text-overflow: ellipsis;
  }

  i {
    font-size: 0.75rem;
  }

  &:hover,
  &:focus-visible {
    background: rgba(255, 255, 255, 0.123);

    span {
      text-decoration: underline;
    }
  }

  &:focus-visible {
    outline: 2px solid #dbc7fe;
  }
}

h1 {
  font-family: var(--primary-font);
  /* font-family: Georgia, "Times New Roman", Times, serif; */
  color: #fff;
  font-size: 3rem;
  text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
  margin-top: 45px;
  /* letter-spacing: -1px; */
  /* font-weight: 700; */
}

h2 {
  font-family: var(--primary-font);
  /* font-family: Georgia, "Times New Roman", Times, serif; */
  color: #dbc7fe;
  font-size: 2rem;
  text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
  margin: 0;
  padding: 0;
}

@media (width < 650px) {
  .text_holder h1 {
    max-inline-size: 18ch;
    margin: 0 auto;
    font-size: clamp(1.625rem, 7vw, 2.25rem);
    line-height: 1.12;
    text-wrap: balance;
  }

  .tagline {
    flex-direction: column;
    gap: var(--gap_xsmall);
    margin-top: 0.75rem;
  }

  .tagline h2 {
    font-size: clamp(1.0625rem, 4.5vw, 1.375rem);
    line-height: 1.25;
  }
}

@media (prefers-reduced-motion: reduce) {
  .bulb {
    animation: none;
    transform: none;
  }

  .bulb_glow.flicker,
  .bulb_glow.power_down {
    animation: none;
  }

  .bulb_glow.power_down {
    opacity: 0;
  }
}
</style>
