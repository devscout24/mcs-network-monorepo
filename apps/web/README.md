# MCS Network

> Connecting motorhome and caravan owners with certified, insured engineers — wherever they're parked, across the UK.

[![TypeScript](https://img.shields.io/badge/TypeScript-5-blue?logo=typescript)](https://www.typescriptlang.org)
[![Next.js](https://img.shields.io/badge/Next.js-16.3.4-black?logo=next.js)](https://nextjs.org)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-38bdf8?logo=tailwindcss)](https://tailwindcss.com)
[![Bun](https://img.shields.io/badge/Bun-1.3.14-fbf0df?logo=bun)](https://bun.sh)

---

## Table of Contents

- [About](#about)
- [Features](#features)
- [Tech Stack](#tech-stack)
- [Project Structure](#project-structure)
- [Getting Started](#getting-started)
- [Available Scripts](#available-scripts)
- [Configuration](#configuration)
- [SEO & Metadata](#seo--metadata)

---

## About

**MCS Network** is a UK-based platform that makes it easy for motorhome and caravan owners to find and book certified, insured engineers for on-site servicing and repairs. Whether you're parked at a campsite or on the roadside, MCS Network brings qualified engineers directly to you.

Live site: [https://mcsnetwork.co.uk](https://mcsnetwork.co.uk)

---

## Features

- Book certified and insured motorhome/caravan engineers across the UK
- Services include:
  - Habitation checks
  - Gas safety checks
  - Electrical inspections
  - Water and damp checks
  - General repairs
- Transparent pricing
- Secure booking system
- Fully responsive design (mobile-first)
- SEO optimised with structured data (JSON-LD)
- Open Graph and Twitter Card metadata

---

## Tech Stack

| Category        | Technology                                                                             |
| --------------- | -------------------------------------------------------------------------------------- |
| Framework       | [Next.js 16](https://nextjs.org) (App Router)                                          |
| Language        | [TypeScript 5](https://www.typescriptlang.org)                                         |
| Styling         | [Tailwind CSS v4](https://tailwindcss.com)                                             |
| UI Components   | [shadcn/ui](https://ui.shadcn.com) (radix-luma style)                                  |
| Primitives      | [Radix UI](https://www.radix-ui.com)                                                   |
| Icons           | [Lucide React](https://lucide.dev)                                                     |
| Animations      | [tw-animate-css](https://github.com/jamiebuilds/tailwindcss-animate)                   |
| Fonts           | [Manrope](https://fonts.google.com/specimen/Manrope), [Geist](https://vercel.com/font) |
| Package Manager | [Bun 1.3.14](https://bun.sh)                                                           |
| Linting         | [ESLint 9](https://eslint.org)                                                         |

---

## Project Structure

```
shieldsy777_wptech_champ/
├── public/                  # Static assets (SVGs, icons)
├── src/
│   ├── app/
│   │   ├── favicon.ico
│   │   ├── globals.css      # Global styles & Tailwind directives
│   │   ├── layout.tsx       # Root layout with metadata & fonts
│   │   └── page.tsx         # Home page with JSON-LD structured data
│   ├── components/
│   │   ├── navigation/      # Navigation components
│   │   └── ui/              # shadcn/ui components (Button, etc.)
│   └── lib/
│       └── utils.ts         # Utility functions (cn helper)
├── components.json          # shadcn/ui configuration
├── next.config.ts           # Next.js configuration
├── tsconfig.json            # TypeScript configuration
├── postcss.config.mjs       # PostCSS configuration
├── eslint.config.mjs        # ESLint configuration
└── package.json
```

---

## Getting Started

### Prerequisites

- [Bun](https://bun.sh) v1.3.14 or higher
- Node.js 18+

### Installation

1. Clone the repository:

```bash
git clone <repository-url>
cd shieldsy777_wptech_champ
```

2. Install dependencies:

```bash
bun install
```

3. Start the development server:

```bash
bun dev
```

4. Open [http://localhost:3000](http://localhost:3000) in your browser.

---

## Available Scripts

| Command     | Description                          |
| ----------- | ------------------------------------ |
| `bun dev`   | Start the development server         |
| `bun build` | Build the application for production |
| `bun start` | Start the production server          |
| `bun lint`  | Run ESLint to check for code issues  |

---

## Configuration

### Path Aliases

The project uses `@/*` as a path alias for the `src/` directory, configured in `tsconfig.json`:

```json
{
  "paths": {
    "@/*": ["./src/*"]
  }
}
```

### shadcn/ui

UI components are configured via `components.json`:

- **Style:** `radix-luma`
- **Base color:** `neutral`
- **CSS variables:** enabled
- **Icon library:** Lucide
- **RSC:** enabled

To add new shadcn/ui components:

```bash
bunx shadcn add <component-name>
```

---

## SEO & Metadata

The app includes full SEO setup in `src/app/layout.tsx`:

- Canonical URL
- Open Graph tags (title, description, URL, site name, locale)
- Twitter Card (`summary_large_image`)
- Metadata base set to `https://mcsnetwork.co.uk`

Structured data (JSON-LD) is injected in `src/app/page.tsx`:

- `LocalBusiness` schema — business name, URL, area served, description
- `FAQPage` schema — frequently asked questions about services

---

## License

Private — All rights reserved © MCS Network
