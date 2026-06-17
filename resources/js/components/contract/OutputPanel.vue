<script setup lang="ts">
import { computed, ref } from 'vue';
import type { ContractArtifacts } from '@/types/contract';

const props = defineProps<{
    artifacts: ContractArtifacts;
}>();

type ArtifactKey = keyof ContractArtifacts;

const tabs: Array<{ key: ArtifactKey; label: string; eyebrow: string }> = [
    { key: 'typescript', label: 'TypeScript', eyebrow: 'interface/type' },
    { key: 'laravel', label: 'Laravel', eyebrow: 'validation rules' },
    { key: 'openapi', label: 'OpenAPI', eyebrow: 'schema' },
];

const active = ref<ArtifactKey>('typescript');
const copied = ref<ArtifactKey | null>(null);

const activeArtifact = computed(() => props.artifacts[active.value]);

async function copyActive() {
    await navigator.clipboard.writeText(activeArtifact.value);
    copied.value = active.value;
    window.setTimeout(() => {
        copied.value = null;
    }, 1400);
}
</script>

<template>
    <section class="studio-panel flex min-h-0 flex-col overflow-hidden">
        <header
            class="studio-panel-header flex shrink-0 flex-wrap items-center justify-between gap-3 px-4 py-3"
        >
            <div>
                <h2 class="text-[13px] font-semibold">Generated contracts</h2>
                <p class="mt-1 text-[11px] text-[var(--studio-muted)]">
                    Copy-ready artifacts inferred from the current payload.
                </p>
            </div>
            <button
                type="button"
                class="studio-btn studio-btn-primary studio-focus"
                @click="copyActive"
            >
                {{ copied === active ? 'Copied' : 'Copy' }}
            </button>
        </header>

        <div
            class="flex shrink-0 gap-1 overflow-x-auto border-b border-[var(--studio-border)] bg-[var(--studio-bg-2)] px-3 py-2"
        >
            <button
                v-for="tab in tabs"
                :key="tab.key"
                type="button"
                class="rounded-md px-3 py-2 text-left transition"
                :class="
                    active === tab.key
                        ? 'bg-[var(--studio-panel-3)] text-[var(--studio-fg)]'
                        : 'text-[var(--studio-muted)] hover:bg-white/[0.025] hover:text-[var(--studio-fg)]'
                "
                @click="active = tab.key"
            >
                <div class="text-[12px] font-medium">{{ tab.label }}</div>
                <div class="mt-0.5 text-[10px] text-[var(--studio-faint)]">
                    {{ tab.eyebrow }}
                </div>
            </button>
        </div>

        <pre
            class="studio-code min-h-[360px] flex-1 overflow-auto bg-[#0a0d12] p-4 text-[var(--studio-fg)]"
        ><code>{{ activeArtifact }}</code></pre>
    </section>
</template>
