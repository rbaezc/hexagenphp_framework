<script setup lang="ts">
const tree = [
  { name: 'Slices/', depth: 0 },
  { name: 'Flights/', depth: 1, open: true },
  { name: 'Controller/', depth: 2 },
  { name: 'FlightsController.php', depth: 3, active: true },
  { name: 'Domain/', depth: 2 },
  { name: 'Flight.php', depth: 3 },
  { name: 'routes.php', depth: 2 },
  { name: 'services.php', depth: 2 },
  { name: 'Bookings/', depth: 1 },
]
</script>

<template>
  <figure class="hg-window" aria-label="Example slice controller">
    <div class="hg-window-bar">
      <span class="dot" /><span class="dot" /><span class="dot" />
      <span class="path">src/Slices/Flights/Controller/FlightsController.php</span>
    </div>
    <div class="hg-window-body">
      <ul class="tree" aria-label="Slice files">
        <li
          v-for="f in tree"
          :key="f.name + f.depth"
          :class="{ active: f.active, open: f.open }"
          :style="{ paddingLeft: f.depth * 12 + 'px' }"
        >{{ f.name }}</li>
      </ul>
<pre class="code"><span class="k">public function</span> <span class="f">index</span>(<span class="t">Request</span> <span class="v">$request</span>): <span class="t">Response</span>
{
    <span class="v">$flights</span> = <span class="t">Flight</span>::<span class="f">query</span>()
        -&gt;<span class="f">whereLike</span>(<span class="s">'origin'</span>, <span class="v">$request</span>-&gt;query-&gt;<span class="f">get</span>(<span class="s">'q'</span>) . <span class="s">'%'</span>)
        -&gt;<span class="f">with</span>([<span class="s">'airline'</span>])
        -&gt;<span class="f">orderBy</span>(<span class="s">'price'</span>)
        -&gt;<span class="f">paginate</span>(<span class="v">20</span>);

    <span class="k">return</span> <span class="v">$this</span>-&gt;<span class="f">json</span>(<span class="v">$flights</span>-&gt;<span class="f">toArray</span>());
}

<span class="c">// Same rows on PostgreSQL, MySQL and SQLite.</span></pre>
    </div>
  </figure>
</template>

<style scoped>
.hg-window {
  margin: 0;
  width: 100%;
  max-width: 640px;
  background: #10131A;
  border: 1px solid #232836;
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 30px 80px -30px rgba(0, 0, 0, 0.6);
  text-align: left;
}
.hg-window-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 42px;
  padding: 0 16px;
  border-bottom: 1px solid #1E2330;
  font: 12px var(--vp-font-family-mono);
  color: #8F98AB;
}
.dot { width: 10px; height: 10px; border-radius: 50%; background: #2C3242; }
.path { margin-left: 8px; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
.hg-window-body { display: flex; }
.tree {
  flex: 0 0 170px;
  list-style: none;
  margin: 0;
  padding: 16px;
  border-right: 1px solid #1E2330;
  font: 12.5px/1.9 var(--vp-font-family-mono);
  color: #8F98AB;
}
.tree li { margin: 0; }
.tree .open { color: #E6E8EE; }
.tree .active { color: #A5A6FF; }
.code {
  flex: 1;
  min-width: 0;
  margin: 0;
  padding: 16px 20px;
  overflow-x: auto;
  font: 13px/1.75 var(--vp-font-family-mono);
  color: #D6DAE3;
  background: transparent;
}
.c { color: #6B7489; } .k { color: #C792EA; } .f { color: #82AAFF; }
.s { color: #C3E88D; } .v { color: #F78C6C; } .t { color: #FFCB6B; }

@media (max-width: 640px) {
  .tree { display: none; }
  .code { font-size: 12px; }
}
</style>
