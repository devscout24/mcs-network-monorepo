<!-- BEGIN:nextjs-agent-rules -->

# This is NOT the Next.js you know

This version has breaking changes — APIs, conventions, and file structure may all differ from your training data. Read the relevant guide in `node_modules/next/dist/docs/` (resolved from this file's directory; in monorepos the `next` package may not be visible from the repo root) before writing any code. Heed deprecation notices.

This block is written and re-added by `next dev` — verify at `node_modules/next/dist/server/lib/generate-agent-files.js`. Removing it from a diff only re-creates the uncommitted change; committing it with your work keeps the tree clean.

<!-- END:nextjs-agent-rules -->

<!-- # Project agent rules for MCS Network

## Project overview

This repository is a custom Next.js 16 service website for MCS Network, focused on motorhome and caravan engineer services across the UK.

## Required conventions

- Use the App Router under `src/app`.
- Prefer TypeScript for all new code.
- Prefer bun for package manager.
- Keep the design consistent with the existing branded UI and service-focused marketing layout.
- Use Tailwind utility classes for styling.
- Keep component structure clean and reusable under `src/components`.
- Put shared helpers in `src/lib`.

## Next.js 16 rules

- Treat Next.js 16 as a breaking-change version; do not rely on old create-next-app assumptions.
- Before modifying routing, layout, metadata, app config, server behavior, or build configuration, read the relevant files in `node_modules/next/dist/docs/`.
- Do not assume `webpack` config is valid without checking Turbopack behavior. In Next 16, Turbopack is enabled by default.
- If a config change is required, prefer the current Next.js 16 documented pattern and avoid legacy setup patterns.

## Architecture expectations

- Keep SEO metadata in the app layout and page-level metadata where relevant.
- Prefer semantic HTML and accessible interactions.
- Use proper metadata for marketing/service pages, including titles, descriptions, and structured data when needed.
- Keep the homepage aligned with MCS Network’s brand: trust, certification, engineer network, transparent pricing, and UK coverage.

## Styling and implementation

- Use the project’s existing utility and font setup rather than introducing unrelated patterns.
- Do not reintroduce default template content from create-next-app.
- Do not leave placeholder text like “To get started...” or “Documentation” in production pages.

## Build and verification

- Validate changes with the smallest relevant command before considering them complete.
- If a change touches Next.js config or bundling, confirm the project still starts correctly under the default Next 16 setup.

## Do not

- Do not remove or rewrite the generated Next.js warning block above.
- Do not use deprecated Pages Router patterns when App Router is the active structure.
- Do not add unnecessary libraries or boilerplate for simple tasks.
- Do not silently break SVG, metadata, routing, or config behavior while trying to “fix” UI work. -->
