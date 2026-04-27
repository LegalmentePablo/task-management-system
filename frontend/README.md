# Frontend — Task Management System

Vue 3 + Pinia + Vue Router + Axios + jQuery + TailwindCSS.

## Quick start

```bash
npm install
cp .env.example .env
npm run dev
```

App on `http://localhost:5173`. The backend must be available at the URL set in `VITE_API_BASE_URL`.

## jQuery integration

Two modules in `src/jquery-modules` use jQuery for genuine value:

- `exporter.js` — CSV download with proper escaping plus a flash highlight helper (`flashElement`).
- `sortableTable.js` — attaches click sorters to a Vue-rendered `<table>`, returns a teardown closure that the Vue component invokes on `onBeforeUnmount`.

## Build

```bash
npm run build
```
