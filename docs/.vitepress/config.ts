import { defineConfig } from 'vitepress'

export default defineConfig({
  title: 'HexaGen PHP',
  description: 'High-performance PHP 8.3+ framework optimized for FrankenPHP',
  lang: 'en-US',
  base: '/hexagenphp_framework/',

  ignoreDeadLinks: [
    /^http:\/\/localhost/,
    /^http:\/\/127\.0\.0\.1/,
  ],

  appearance: 'dark',

  head: [
    ['link', { rel: 'icon', type: 'image/svg+xml', href: '/hexagenphp_framework/favicon.svg' }],
    ['meta', { name: 'theme-color', content: '#0B0D12' }],
    ['link', { rel: 'preconnect', href: 'https://fonts.googleapis.com' }],
    ['link', { rel: 'preconnect', href: 'https://fonts.gstatic.com', crossorigin: '' }],
    ['link', { rel: 'stylesheet', href: 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&family=Space+Grotesk:wght@500;600;700&display=swap' }],
  ],

  themeConfig: {
    logo: { light: '/logo-light.svg', dark: '/logo.svg', alt: 'HexaGen PHP' },
    siteTitle: 'HexaGen PHP',

    nav: [
      { text: 'Guide', link: '/guide/installation' },
      { text: 'ORM', link: '/orm/models' },
      { text: 'Features', link: '/features/routing' },
      { text: 'CLI', link: '/cli/' },
      {
        text: 'v2.4.0',
        items: [
          { text: 'Changelog', link: 'https://github.com/rbaezc/hexagenphp_framework/blob/main/CHANGELOG.md' },
          { text: 'Packagist', link: 'https://packagist.org/packages/rbaezc/hexagenphp-framework' },
        ],
      },
    ],

    sidebar: {
      '/guide/': [
        {
          text: 'Getting Started',
          items: [
            { text: 'Installation', link: '/guide/installation' },
            { text: 'Architecture', link: '/guide/architecture' },
            { text: 'Configuration', link: '/guide/configuration' },
            { text: 'Worker Mode (FrankenPHP)', link: '/guide/worker-mode' },
            { text: 'Benchmarks', link: '/guide/benchmarks' },
          ],
        },
        {
          text: 'Security',
          items: [
            { text: 'Security Overview', link: '/guide/security' },
          ],
        },
      ],
      '/orm/': [
        {
          text: 'HexaORM',
          items: [
            { text: 'Models', link: '/orm/models' },
            { text: 'Query Builder', link: '/orm/query-builder' },
            { text: 'Relations', link: '/orm/relations' },
            { text: 'Migrations', link: '/orm/migrations' },
            { text: 'Seeders & Factories', link: '/orm/seeders' },
          ],
        },
      ],
      '/features/': [
        {
          text: 'HTTP',
          items: [
            { text: 'Routing', link: '/features/routing' },
            { text: 'Middleware', link: '/features/middleware' },
            { text: 'Validation', link: '/features/validation' },
            { text: 'HTTP Client', link: '/features/http-client' },
            { text: 'RPC: Connect, gRPC-Web, gRPC', link: '/features/grpc' },
          ],
        },
        {
          text: 'Auth',
          items: [
            { text: 'Authentication', link: '/features/auth' },
            { text: 'Authorization', link: '/features/authorization' },
          ],
        },
        {
          text: 'Services',
          items: [
            { text: 'Mail', link: '/features/mail' },
            { text: 'Queue', link: '/features/queue' },
            { text: 'Cache', link: '/features/cache' },
            { text: 'Storage', link: '/features/storage' },
            { text: 'Events', link: '/features/events' },
            { text: 'Notifications', link: '/features/notifications' },
            { text: 'Broadcasting', link: '/features/broadcasting' },
          ],
        },
        {
          text: 'Views & i18n',
          items: [
            { text: 'Templates (Twig)', link: '/features/templates' },
            { text: 'Internationalization', link: '/features/i18n' },
            { text: 'Live Slices', link: '/features/live-slices' },
          ],
        },
        {
          text: 'Developer Tools',
          items: [
            { text: 'Testing', link: '/features/testing' },
            { text: 'Scheduler', link: '/features/scheduler' },
            { text: 'OpenAPI', link: '/features/openapi' },
          ],
        },
      ],
      '/cli/': [
        {
          text: 'CLI Reference',
          items: [
            { text: 'All Commands', link: '/cli/' },
          ],
        },
      ],
    },

    socialLinks: [
      { icon: 'github', link: 'https://github.com/rbaezc/hexagenphp_framework' },
    ],

    footer: {
      message: 'Released under the MIT License.',
      copyright: 'Copyright © 2025-present Raul Baez',
    },

    search: {
      provider: 'local',
    },

    editLink: {
      pattern: 'https://github.com/rbaezc/hexagenphp_framework/edit/main/docs/:path',
      text: 'Edit this page on GitHub',
    },
  },
})
