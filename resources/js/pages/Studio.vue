<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import ContractTree from '@/components/contract/ContractTree.vue';
import OutputPanel from '@/components/contract/OutputPanel.vue';
import type { ContractAnalysis } from '@/types/contract';

interface ExamplePayload {
    name: string;
    description: string;
    json: string;
}

const examples: ExamplePayload[] = [
    {
        name: 'Commerce API',
        description: 'Orders, line items, nullable metadata, optional discounts.',
        json: JSON.stringify(
            {
                orders: [
                    {
                        id: 1001,
                        status: 'paid',
                        total: 129.95,
                        customer: {
                            id: 'cus_01HZX',
                            email: 'ada@example.com',
                            company: null,
                        },
                        items: [
                            {
                                sku: 'NB-13',
                                quantity: 1,
                                price: 119.95,
                            },
                            {
                                sku: 'STICKER',
                                quantity: 2,
                                price: 5,
                            },
                        ],
                    },
                    {
                        id: 1002,
                        status: 'refunded',
                        total: 49,
                        customer: {
                            id: 'cus_01HZY',
                            email: 'grace@example.com',
                        },
                        items: [
                            {
                                sku: 'PEN',
                                quantity: 4,
                                price: 12.25,
                                discount: null,
                            },
                        ],
                        refund_reason: 'duplicate_order',
                    },
                ],
                pagination: {
                    page: 1,
                    next_cursor: null,
                },
            },
            null,
            2,
        ),
    },
    {
        name: 'User Sync',
        description: 'Nested profile fields and mixed external IDs.',
        json: JSON.stringify(
            {
                users: [
                    {
                        external_id: 48291,
                        email: 'linus@example.com',
                        active: true,
                        profile: {
                            first_name: 'Linus',
                            last_name: 'Torvalds',
                            timezone: 'Europe/Helsinki',
                        },
                        roles: ['maintainer', 'admin'],
                    },
                    {
                        external_id: 'usr_9042',
                        email: 'margaret@example.com',
                        active: false,
                        profile: {
                            first_name: 'Margaret',
                            last_name: 'Hamilton',
                            phone: null,
                        },
                        roles: ['reviewer'],
                    },
                ],
                synced_at: '2026-06-17T18:30:00Z',
            },
            null,
            2,
        ),
    },
    {
        name: 'Webhook Event',
        description: 'Event envelope with polymorphic payload data.',
        json: JSON.stringify(
            {
                id: 'evt_01J1',
                type: 'invoice.payment_failed',
                livemode: false,
                attempts: 2,
                data: {
                    invoice_id: 'inv_500',
                    amount_due: 4999,
                    currency: 'USD',
                    next_retry_at: null,
                    failure: {
                        code: 'card_declined',
                        message: 'The card was declined.',
                    },
                },
                delivery: {
                    endpoint: 'https://example.test/hooks/billing',
                    status: 'retrying',
                    response_code: 500,
                },
            },
            null,
            2,
        ),
    },
];

const jsonInput = ref(examples[0].json);
const analysis = ref<ContractAnalysis | null>(null);
const error = ref('');
const loading = ref(false);
const activeExample = ref(examples[0].name);

const hasAnalysis = computed(() => analysis.value !== null && !error.value);

function csrfToken(): string {
    return document
        .querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
        ?.content ?? '';
}

async function analyze() {
    loading.value = true;
    error.value = '';

    try {
        const response = await fetch('/analyze', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify({ json: jsonInput.value }),
        });
        const payload = await response.json();

        if (!response.ok) {
            error.value =
                payload.errors?.json?.[0] ??
                payload.message ??
                'Unable to analyze this JSON payload.';
            analysis.value = null;

            return;
        }

        analysis.value = payload as ContractAnalysis;
    } catch {
        error.value = 'The analyzer is unavailable. Check the local server and try again.';
        analysis.value = null;
    } finally {
        loading.value = false;
    }
}

function loadExample(example: ExamplePayload) {
    activeExample.value = example.name;
    jsonInput.value = example.json;
    void analyze();
}

function resetInput() {
    jsonInput.value = '';
    error.value = '';
    analysis.value = null;
    activeExample.value = '';
}

onMounted(() => {
    void analyze();
});
</script>

<template>
    <Head title="API Contract Studio" />

    <main
        class="min-h-screen bg-[var(--studio-bg)] text-[var(--studio-fg)]"
    >
        <header
            class="sticky top-0 z-30 border-b border-[var(--studio-border)] bg-[rgba(13,16,22,0.88)] backdrop-blur-xl"
        >
            <div
                class="mx-auto flex min-h-14 max-w-[1500px] flex-wrap items-center justify-between gap-3 px-4 py-3 lg:px-6"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <span
                        class="grid h-8 w-8 shrink-0 place-items-center rounded-md border border-[var(--studio-border-strong)] bg-[var(--studio-panel-2)] font-mono text-[12px] text-[var(--studio-accent)]"
                    >
                        API
                    </span>
                    <div class="min-w-0">
                        <h1
                            class="truncate text-[14px] font-semibold tracking-tight"
                        >
                            API Contract Studio
                        </h1>
                        <p
                            class="truncate font-mono text-[11px] text-[var(--studio-faint)]"
                        >
                            JSON schema inference · TypeScript · Laravel · OpenAPI
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <span
                        v-if="analysis"
                        class="studio-badge border-[rgba(95,214,160,0.28)] bg-[rgba(95,214,160,0.1)] text-[var(--studio-success)]"
                    >
                        analyzed
                    </span>
                    <button
                        type="button"
                        class="studio-btn studio-focus"
                        :disabled="loading"
                        @click="resetInput"
                    >
                        Reset
                    </button>
                    <button
                        type="button"
                        class="studio-btn studio-btn-primary studio-focus"
                        :disabled="loading"
                        @click="analyze"
                    >
                        {{ loading ? 'Analyzing…' : 'Analyze JSON' }}
                    </button>
                </div>
            </div>
        </header>

        <div
            class="mx-auto grid max-w-[1500px] gap-4 px-4 py-4 lg:grid-cols-[minmax(360px,0.9fr)_minmax(0,1.35fr)] lg:px-6"
        >
            <section class="flex min-h-[720px] flex-col gap-4">
                <div class="studio-panel overflow-hidden">
                    <div class="studio-panel-header px-4 py-3">
                        <h2 class="text-[13px] font-semibold">Sample payloads</h2>
                        <p class="mt-1 text-[11px] text-[var(--studio-muted)]">
                            Load a realistic response, then mutate it freely.
                        </p>
                    </div>
                    <div class="grid gap-2 p-3">
                        <button
                            v-for="example in examples"
                            :key="example.name"
                            type="button"
                            class="rounded-md border px-3 py-2 text-left transition"
                            :class="
                                activeExample === example.name
                                    ? 'border-[rgba(132,167,255,0.35)] bg-[var(--studio-accent-soft)]'
                                    : 'border-[var(--studio-border)] bg-transparent hover:bg-white/[0.025]'
                            "
                            @click="loadExample(example)"
                        >
                            <div
                                class="text-[12px] font-medium text-[var(--studio-fg)]"
                            >
                                {{ example.name }}
                            </div>
                            <div
                                class="mt-1 text-[11px] leading-relaxed text-[var(--studio-muted)]"
                            >
                                {{ example.description }}
                            </div>
                        </button>
                    </div>
                </div>

                <section class="studio-panel flex min-h-0 flex-1 flex-col overflow-hidden">
                    <div
                        class="studio-panel-header flex items-center justify-between gap-3 px-4 py-3"
                    >
                        <div>
                            <h2 class="text-[13px] font-semibold">JSON input</h2>
                            <p
                                class="mt-1 font-mono text-[11px] text-[var(--studio-muted)]"
                            >
                                {{ jsonInput.length.toLocaleString() }} chars
                            </p>
                        </div>
                        <button
                            type="button"
                            class="studio-btn studio-focus"
                            :disabled="loading"
                            @click="analyze"
                        >
                            Analyze
                        </button>
                    </div>

                    <textarea
                        v-model="jsonInput"
                        spellcheck="false"
                        class="studio-code studio-focus min-h-[480px] flex-1 resize-none border-0 bg-[#0a0d12] p-4 text-[var(--studio-fg)] outline-none"
                        placeholder='Paste a JSON response here, e.g. {"id": 1, "name": "Ada"}'
                    />
                </section>
            </section>

            <section class="grid min-h-[720px] gap-4 xl:grid-rows-[auto_minmax(0,0.9fr)_minmax(0,1fr)]">
                <section class="studio-panel overflow-hidden">
                    <div
                        class="grid gap-px bg-[var(--studio-border)] md:grid-cols-6"
                    >
                        <div
                            v-for="(value, label) in analysis?.summary ?? {
                                fields: 0,
                                objects: 0,
                                arrays: 0,
                                optional: 0,
                                nullable: 0,
                                inconsistent: 0,
                            }"
                            :key="label"
                            class="bg-[var(--studio-panel)] px-4 py-3"
                        >
                            <div
                                class="font-mono text-[10px] uppercase tracking-[0.12em] text-[var(--studio-faint)]"
                            >
                                {{ label }}
                            </div>
                            <div
                                class="mt-1 font-mono text-[20px] text-[var(--studio-fg)]"
                            >
                                {{ value }}
                            </div>
                        </div>
                    </div>
                </section>

                <section class="studio-panel min-h-[360px] overflow-hidden">
                    <header class="studio-panel-header px-4 py-3">
                        <h2 class="text-[13px] font-semibold">Detected structure</h2>
                        <p class="mt-1 text-[11px] text-[var(--studio-muted)]">
                            Optional fields are detected from arrays of objects.
                        </p>
                    </header>

                    <div class="max-h-[520px] overflow-auto p-3">
                        <div
                            v-if="error"
                            class="rounded-md border border-[rgba(240,131,131,0.25)] bg-[rgba(240,131,131,0.1)] p-4 text-[13px] leading-relaxed text-[var(--studio-danger)]"
                        >
                            {{ error }}
                        </div>

                        <div
                            v-else-if="loading"
                            class="rounded-md border border-[var(--studio-border)] bg-[var(--studio-bg-2)] p-4 text-[13px] text-[var(--studio-muted)]"
                        >
                            Analyzing payload…
                        </div>

                        <ContractTree
                            v-else-if="analysis"
                            :node="analysis.schema"
                        />

                        <div
                            v-else
                            class="rounded-md border border-[var(--studio-border)] bg-[var(--studio-bg-2)] p-4 text-[13px] text-[var(--studio-muted)]"
                        >
                            Paste valid JSON and run the analyzer.
                        </div>
                    </div>

                    <div
                        v-if="analysis?.warnings.length"
                        class="border-t border-[var(--studio-border)] bg-[var(--studio-bg-2)] px-4 py-3"
                    >
                        <div
                            class="mb-2 font-mono text-[10px] uppercase tracking-[0.12em] text-[var(--studio-warning)]"
                        >
                            Type warnings
                        </div>
                        <ul class="space-y-1">
                            <li
                                v-for="warning in analysis.warnings"
                                :key="warning"
                                class="font-mono text-[11px] text-[var(--studio-muted)]"
                            >
                                {{ warning }}
                            </li>
                        </ul>
                    </div>
                </section>

                <OutputPanel
                    v-if="hasAnalysis && analysis"
                    :artifacts="analysis.artifacts"
                />
                <section
                    v-else
                    class="studio-panel grid min-h-[360px] place-items-center p-6 text-center"
                >
                    <div>
                        <div class="font-mono text-[11px] text-[var(--studio-faint)]">
                            outputs
                        </div>
                        <p class="mt-2 max-w-md text-[13px] leading-relaxed text-[var(--studio-muted)]">
                            Generated TypeScript, Laravel validation rules, and
                            OpenAPI schema appear here after a successful analysis.
                        </p>
                    </div>
                </section>
            </section>
        </div>
    </main>
</template>
