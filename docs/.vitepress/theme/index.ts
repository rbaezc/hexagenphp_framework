import { h } from 'vue'
import DefaultTheme from 'vitepress/theme'
import type { Theme } from 'vitepress'
import HomeHeroCode from './components/HomeHeroCode.vue'
import HomeEngines from './components/HomeEngines.vue'
import HomeSteps from './components/HomeSteps.vue'
import './custom.css'

export default {
  extends: DefaultTheme,
  Layout: () =>
    h(DefaultTheme.Layout, null, {
      'home-hero-image': () => h(HomeHeroCode),
      'home-hero-after': () => h(HomeEngines),
      'home-features-after': () => h(HomeSteps),
    }),
} satisfies Theme
