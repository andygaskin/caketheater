<template>
  <hr class="cake_divider" />
</template>

<style scoped>
.cake_divider {
  height: 24px;
  margin: 0.75rem 0;
  border: 0;
  background:
    url("@/assets/images/cake-divider.svg") center,
    linear-gradient(to right, transparent, #956b48) left center,
    linear-gradient(to left, transparent, #956b48) right center;
  background-size:
    min(100%, 132px) 24px,
    calc(50% - 66px) 1px,
    calc(50% - 66px) 1px;
  background-repeat: no-repeat;
}
</style>
