<template>
  <div class="hello-world">{{ msg }}</div>
</template>

<script setup lang="ts">
defineProps<{ msg: string }>()
</script>
