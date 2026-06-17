<script setup lang="ts">
import type { SchemaNode } from '@/types/contract';

withDefaults(
    defineProps<{
        node: SchemaNode;
        depth?: number;
    }>(),
    {
        depth: 0,
    },
);

function typeTone(type: string): string {
    const tones: Record<string, string> = {
        object: 'border-sky-400/25 bg-sky-400/10 text-sky-200',
        array: 'border-violet-400/25 bg-violet-400/10 text-violet-200',
        string: 'border-emerald-400/25 bg-emerald-400/10 text-emerald-200',
        integer: 'border-amber-400/25 bg-amber-400/10 text-amber-200',
        number: 'border-amber-400/25 bg-amber-400/10 text-amber-200',
        boolean: 'border-fuchsia-400/25 bg-fuchsia-400/10 text-fuchsia-200',
        null: 'border-slate-400/20 bg-slate-400/10 text-slate-300',
        mixed: 'border-red-400/25 bg-red-400/10 text-red-200',
    };

    return tones[type] ?? 'border-slate-400/20 bg-slate-400/10 text-slate-300';
}
</script>

<template>
    <details class="group/tree" :open="depth < 3">
        <summary
            class="grid cursor-pointer grid-cols-[minmax(0,1fr)_auto] items-start gap-3 rounded-md px-2 py-2 transition hover:bg-white/[0.025]"
        >
            <div class="min-w-0">
                <div class="flex min-w-0 flex-wrap items-center gap-2">
                    <span
                        class="truncate font-mono text-[12px] font-medium text-[var(--studio-fg)]"
                    >
                        {{ node.key }}
                    </span>
                    <span
                        class="studio-badge"
                        :class="typeTone(node.type)"
                    >
                        {{ node.types.join(' | ') }}
                    </span>
                    <span
                        v-if="node.optional"
                        class="studio-badge border-[rgba(229,189,115,0.25)] bg-[rgba(229,189,115,0.1)] text-[var(--studio-warning)]"
                    >
                        optional
                    </span>
                    <span
                        v-if="node.nullable"
                        class="studio-badge border-slate-400/20 bg-slate-400/10 text-slate-300"
                    >
                        nullable
                    </span>
                    <span
                        v-if="node.inconsistent"
                        class="studio-badge border-[rgba(240,131,131,0.28)] bg-[rgba(240,131,131,0.11)] text-[var(--studio-danger)]"
                    >
                        mixed
                    </span>
                </div>
                <div
                    class="mt-1 truncate font-mono text-[11px] text-[var(--studio-faint)]"
                    :title="node.path"
                >
                    {{ node.path }}
                </div>
            </div>

            <div
                class="hidden max-w-52 truncate text-right font-mono text-[11px] text-[var(--studio-faint)] md:block"
                :title="node.sample"
            >
                {{ node.sample }}
            </div>
        </summary>

        <div
            v-if="node.children.length || node.item"
            class="ml-4 border-l border-[var(--studio-border)] pl-3"
        >
            <ContractTree
                v-for="child in node.children"
                :key="child.path"
                :node="child"
                :depth="depth + 1"
            />
            <ContractTree
                v-if="node.item"
                :node="node.item"
                :depth="depth + 1"
            />
        </div>
    </details>
</template>
