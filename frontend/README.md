# Frontend

Vue 3 + TypeScript SPA for the Plant Hire Management System demo.

Stack:

- Vue 3 Composition API
- Vite
- Vue Router
- Pinia
- Axios
- Tailwind CSS
- ESLint + Prettier

Configuration:

- `VITE_API_BASE_URL` — Laravel API origin (see `.env.example`)

Prefer Docker for day-to-day work:

```bash
make up
make npm-install
```

Useful local scripts (also available via Makefile from the repo root):

```bash
npm run dev
npm run lint
npm run build
```
