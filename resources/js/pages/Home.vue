<script setup lang="ts">
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'

defineProps<{ message: string }>()
</script>

<template>
    <main class="mx-auto max-w-md p-8">
        <Card>
            <CardHeader>
                <CardTitle>{{ message }}</CardTitle>
            </CardHeader>
            <CardContent>
                <Button>Zacznij grę</Button>
            </CardContent>
        </Card>
    </main>
</template>
