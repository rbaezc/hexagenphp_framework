<script setup lang="ts">
const steps = [
  { n: '01', title: 'Create the project', cmd: 'composer create-project rbaezc/hexagenphp-framework my-app' },
  { n: '02', title: 'Generate a slice', cmd: 'php hexaphp make:slice Flights' },
  { n: '03', title: 'Start the worker', cmd: 'php hexaphp server:start' },
]
</script>

<template>
  <section class="hg-steps">
    <h2>From zero to a running slice</h2>
    <ol>
      <li v-for="s in steps" :key="s.n">
        <span class="n">{{ s.n }}</span>
        <span class="title">{{ s.title }}</span>
        <code>{{ s.cmd }}</code>
      </li>
    </ol>
  </section>
</template>

<style scoped>
.hg-steps {
  max-width: 1152px;
  margin: 0 auto;
  padding: 72px 24px 96px;
}
h2 {
  margin: 0 0 32px;
  font: 700 32px/1.2 'Space Grotesk', var(--vp-font-family-base);
  letter-spacing: -0.015em;
  color: var(--vp-c-text-1);
}
ol {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 16px;
}
li {
  display: flex;
  flex-direction: column;
  gap: 12px;
  border-top: 2px solid var(--vp-c-divider);
  padding-top: 20px;
}
.n { font: 13px var(--vp-font-family-mono); color: var(--vp-c-brand-1); }
.title { font: 600 18px 'Space Grotesk', var(--vp-font-family-base); color: var(--vp-c-text-1); }
code {
  font: 13px var(--vp-font-family-mono);
  background: var(--vp-c-bg-soft);
  border: 1px solid var(--vp-c-divider);
  border-radius: 8px;
  padding: 12px 14px;
  color: var(--vp-c-text-1);
  overflow-x: auto;
  white-space: nowrap;
}
@media (min-width: 640px) { .hg-steps { padding: 72px 48px 96px; } }
@media (min-width: 960px) { .hg-steps { padding: 72px 64px 96px; } }
</style>
