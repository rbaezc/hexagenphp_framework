---
layout: home

hero:
  name: "Boot once."
  text: "Ship features as vertical slices."
  tagline: HexaGen PHP keeps each feature's controller, model, routes and services in one folder, runs them in a persistent FrankenPHP worker, and ships an ORM that behaves the same on PostgreSQL, MySQL and SQLite.
  actions:
    - theme: brand
      text: Get started
      link: /guide/installation
    - theme: alt
      text: Read the architecture
      link: /guide/architecture

features:
  - icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 2 4 14h7l-1 8 9-12h-7z"/></svg>'
    title: FrankenPHP worker mode
    details: The kernel boots once and serves thousands of requests per process, with no cold start on each one.
    link: /guide/worker-mode

  - icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2 21 7v10l-9 5-9-5V7zM12 22V12M21 7l-9 5-9-5"/></svg>'
    title: Vertical slices
    details: Controller, model, routes and services for a feature live together. make:slice scaffolds one in seconds.
    link: /guide/architecture

  - icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6c0-1.7 3.6-3 8-3s8 1.3 8 3-3.6 3-8 3-8-1.3-8-3zM4 6v12c0 1.7 3.6 3 8 3s8-1.3 8-3V6M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/></svg>'
    title: HexaORM
    details: Active Record on PDO with a query builder, eager loading with WHERE IN, casts, soft deletes and a Schema Builder.
    link: /orm/models

  - icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6zM9 12l2 2 4-4"/></svg>'
    title: Security by default
    details: CSRF, JWT, bcrypt with rehash, hidden model attributes and signed queue payloads.
    link: /guide/security

  - icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h18M3 12h18M3 17h18"/></svg>'
    title: Queue, mail, cache, storage
    details: Database and Redis queues, mail, file and Redis cache, local and S3 storage, events and notifications.
    link: /features/queue

  - icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 3h6M10 3v6L4.5 18.5A1.7 1.7 0 0 0 6 21h12a1.7 1.7 0 0 0 1.5-2.5L14 9V3"/></svg>'
    title: Testing built in
    details: HttpTestClient, TestResponse assertions and model factories, ready from the first test.
    link: /features/testing
---
