<script setup lang="ts">
// Mirrors the CI matrix in .github/workflows/tests.yml.
const targets = ['PostgreSQL 16', 'MySQL 8.4', 'MariaDB 11.4', 'SQLite', 'PHP 8.3 · 8.4 · 8.5']
</script>

<template>
  <section class="hg-engines" aria-label="Tested platforms">
    <div class="inner">
      <span class="label">Tested on every push against</span>
      <ul>
        <li v-for="t in targets" :key="t">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 5 5 9-10" /></svg>
          {{ t }}
        </li>
      </ul>
    </div>
  </section>
</template>

<style scoped>
.hg-engines {
  margin-top: 48px;
  border-top: 1px solid var(--vp-c-divider);
  border-bottom: 1px solid var(--vp-c-divider);
  background: var(--vp-c-bg-alt);
}
.inner {
  max-width: 1152px;
  margin: 0 auto;
  padding: 24px;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px 40px;
}
.label { font-size: 13px; color: var(--vp-c-text-3); }
ul {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-wrap: wrap;
  gap: 10px 32px;
}
li {
  display: flex;
  align-items: center;
  gap: 8px;
  font: 600 16px 'Space Grotesk', var(--vp-font-family-base);
  color: var(--vp-c-text-1);
}
li svg { color: var(--hg-ok); }
@media (min-width: 640px) { .inner { padding: 28px 48px; } }
@media (min-width: 960px) { .inner { padding: 28px 64px; } }
</style>
