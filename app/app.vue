<template>
  <a class="skip-link" href="#main-content">Skip to main content</a>
  <Toast position="bottom-right" :style="{ maxWidth: 'calc(100vw - 2rem)' }" />
  <NuxtLayout>
    <NuxtPage />
  </NuxtLayout>
</template>
<style>
.page-enter-active,
.page-leave-active {
  transition: all 0.25s;
}
.page-enter-from,
.page-leave-to {
  opacity: 0;
  filter: blur(0.25rem);
}

/*Toast styles*/

.p-toast .p-toast-message-success {
  background: #382315;
  border: 2px solid #d4af37;
  border-radius: 12px;
  color: #fff3ce;
  box-shadow: 0 4px 15px rgb(0 0 0 / 40%);
  font-family: var(--primary-font);
}

.p-toast .p-toast-summary {
  color: #ffd700;
  font-weight: bold;
  font-size: 1.2rem;
}

.p-toast .p-toast-detail {
  color: #fff3ce;
}

.p-toast .p-toast-message-icon {
  color: #ffd700;
}

.daily-coin-toast .p-toast-message-icon {
  display: none;
}

.daily-coin-toast .p-toast-message-content::before {
  content: "";
  flex: 0 0 24px;
  height: 24px;
  background: url("@/assets/images/coin.png") center / contain no-repeat;
}
</style>
