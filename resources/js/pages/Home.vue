<script setup>
defineProps({ message: String })
</script>

<template>
    <main class="p-8">
        <h1 class="text-3xl font-bold">{{ message }}</h1>
    </main>
</template>
