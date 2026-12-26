<script setup lang="ts">
type Reaction = {
  id: number;
  emoji: string;
  label: string;
  count: number;
  selected: boolean;
};
type ReactionState = {
  reactions: Reaction[];
  member: boolean;
  canReact: boolean;
};

const props = defineProps<{ cakeId: number }>();
const endpoint = "/api/cake-reactions.php";
const state = ref<ReactionState>();
// undefined means no pending edit. null means remove the current reaction.
const pendingId = ref<number | null>();
const busy = ref(false);
const error = ref("");

const reactions = computed(() => {
  const confirmed = state.value?.reactions ?? [];
  if (pendingId.value === undefined) return confirmed;
  return confirmed.map((reaction) => {
    const selected = reaction.id === pendingId.value;
    const count = reaction.count + Number(selected) - Number(reaction.selected);
    return { ...reaction, selected, count };
  });
});

async function loadReactions() {
  busy.value = true;
  error.value = "";
  try {
    state.value = await $fetch<ReactionState>(endpoint, {
      query: { cake_id: props.cakeId },
      retry: 0,
    });
  } catch (cause) {
    const response = cause as { data?: { error?: string } };
    error.value = response.data?.error || "Unable to load reactions.";
  } finally {
    busy.value = false;
  }
}

async function react(choice: Reaction, event: MouseEvent) {
  if (!state.value?.canReact) return;
  if (!choice.selected && window.matchMedia("(prefers-reduced-motion: no-preference)").matches) {
    const button = event.currentTarget as HTMLButtonElement;
    button.querySelector(".emoji")?.animate(
      [
        { transform: "translateY(0)" },
        { transform: "translateY(-5px) scale(1.12)", offset: 0.35 },
        { transform: "translateY(1px) scale(0.97)", offset: 0.75 },
        { transform: "translateY(0)" },
      ],
      { duration: 320, easing: "ease-in-out" },
    );
  }
  pendingId.value = choice.selected ? null : choice.id;
  if (busy.value) return;

  busy.value = true;
  error.value = "";
  try {
    // Keep one write in flight and skip intermediate choices during rapid taps.
    while (pendingId.value !== undefined) {
      const reactionId: number | null = pendingId.value;
      state.value = await $fetch<ReactionState>(endpoint, {
        query: { cake_id: props.cakeId },
        method: "POST",
        headers: { "X-CT-Reaction": "1" },
        body: { member: state.value.member, reactionId },
        retry: 0,
      });
      if (pendingId.value === reactionId) break;
    }
  } catch (cause) {
    const response = cause as { data?: { error?: string } };
    error.value = response.data?.error || "Unable to save your reaction.";
  } finally {
    pendingId.value = undefined;
    busy.value = false;
  }
}

onMounted(loadReactions);
</script>

<template>
  <div
    v-if="state"
    class="reactions"
    role="group"
    aria-label="Cake reactions"
    :aria-busy="busy"
  >
    <button
      v-for="reaction in reactions"
      :key="reaction.id"
      v-tooltip.top="{ value: reaction.label, showDelay: 200 }"
      type="button"
      :aria-label="reaction.label + ' (' + reaction.count + ')'"
      :aria-pressed="reaction.selected"
      :disabled="!state.canReact || (busy && pendingId === undefined)"
      @click="react(reaction, $event)"
    >
      <span class="emoji">{{ reaction.emoji }}</span>
      <span v-if="reaction.count" class="count">{{ reaction.count }}</span>
    </button>
  </div>
  <p v-if="error" role="alert">
    {{ error }}
    <button type="button" @click="loadReactions">Reload reactions</button>
  </p>
</template>

<style scoped>
.reactions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.375rem;
  margin-block-start: var(--gap_medium);
}

.reactions button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.25rem;
  min-width: 44px;
  min-height: 44px;
  padding: 0.25rem;
  border: 1px solid #cfaf81;
  border-radius: 999px;
  background: #fff8ef;
  font-size: 1.375rem;
  line-height: 1;
  cursor: pointer;
}

.reactions .count {
  color: #573117;
  font-size: 0.875rem;
  padding-inline-end: 0.25rem;
}

.reactions button:disabled {
  cursor: default;
}

@media (hover: hover) {
  .reactions button:enabled:hover {
    background: #ffebbf;
    border-color: #95682a;
  }
}

.reactions button[aria-pressed="true"] {
  background: #ffda75;
  border-color: #774209;
  box-shadow: inset 0 0 0 2px #fff4ce;
}

.reactions button:focus-visible {
  outline: 2px solid #4e014e;
  outline-offset: 2px;
}
</style>
