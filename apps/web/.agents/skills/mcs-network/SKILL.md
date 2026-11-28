---
name: mcs-network
description: >-
  Use this skill when working on the MCS Network project — a Next.js 16 service
  website for motorhome and caravan engineer services across the UK. Covers
  CMS-ready architecture, dynamic data contracts, component patterns, styling
  conventions, routing, SEO setup, viewport fold rules, and development workflows.
---

# MCS Network — Project Skill

## Project Overview

**MCS Network** connects motorhome and caravan owners with certified, insured
engineers across the UK. The website is a marketing and service-booking platform
with a public-facing homepage and an internal dashboard.

- **Domain**: `https://mcsnetwork.co.uk`
- **Package name**: `mcs-network`
- **Version**: `0.0.1`

---

## Tech Stack

| Layer          | Technology                                      |
| :------------- | :---------------------------------------------- |
| Framework      | Next.js 16 (App Router, Webpack mode — `next dev --webpack` to avoid Mac Turbopack worker panics) |
| Language       | TypeScript                                      |
| UI Library     | React 19                                        |
| Styling        | Tailwind CSS v4 + `tw-animate-css`              |
| Component Kit  | shadcn/ui (radix-luma style, RSC-enabled)       |
| Icons          | Lucide React & Figma SVG Assets                 |
| Fonts          | Manrope (sans), Geist Sans, Geist Mono (Google) |
| SVG Handling   | `@svgr/webpack` via Turbopack rules             |
| Package Mgr    | Bun (`bun@1.3.14`)                              |
| Linting        | ESLint 9 + `eslint-config-next`                 |

---

## Directory Structure

```text
src/
├── app/
│   ├── globals.css          # Tailwind imports, theme tokens (oklch), shadcn vars
│   ├── favicon.ico
│   ├── (root)/              # Public-facing route group
│   │   ├── layout.tsx       # Root HTML layout with fonts, metadata, SEO
│   │   ├── page.tsx         # Homepage with structured data (JSON-LD)
│   │   ├── about-us/        # About us page
│   │   ├── services/        # Services hub page
│   │   ├── engineer-training/ # Engineer training & recruitment
│   │   ├── contact/         # Contact form page
│   │   ├── engineer-application/ # Engineer partnership application + confirmation
│   │   ├── engineer-login/  # Engineer login page
│   │   ├── set-password/    # First-time password setup (onboarding token)
│   │   ├── forgot-password/ # Password reset flow
│   │   ├── booking/         # 6-step guest booking wizard + Stripe hosted checkout
│   │   ├── book/            # Direct engineer booking (/book/[engineer]) + landing
│   │   ├── repair-request/  # Repair-specific booking variant
│   │   ├── quote/           # Single-use customer repair quote review (/quote/[token]) & invoice (/quote/[token]/invoice)
│   │   ├── reviews/         # Public customer review wall
│   │   ├── review/          # Review submission (/review/[token]) + confirmation
│   │   ├── news/            # News listing & [slug] article details
│   │   ├── terms-and-services/ # Terms & conditions
│   │   ├── privacy-policy/  # Privacy policy
│   │   ├── terms/, privacy/ # Redirect aliases
│   │   ├── error-preview/   # Error page preview (dev only)
│   │   └── [slug]/          # Dynamic CMS pages
│   └── dashboard/           # Authenticated engineer dashboard
│       ├── layout.tsx       # Dashboard layout with sidebar
│       ├── page.tsx         # Dashboard overview (KPIs, today's jobs, availability toggle)
│       ├── jobs/            # Job list, detail (/jobs/[id]), inspection (/jobs/[id]/inspection)
│       │   ├── [id]/book-repair/  # Book repair appointment into diary
│       │   └── [id]/repair-quote/ # Repair quote creation, cost breakdown & video proof submission
│       ├── schedule/        # 7-day working schedule
│       ├── earnings/        # Earnings ledger, bank accounts, payout requests
│       ├── profile/         # Profile view, edit, settings, booking link
│       ├── booking-link/    # Direct booking link + QR code
│       └── settings/        # Account settings
├── components/
│   ├── common/              # Shared reusable components (NavBar, Footer, CtaBanner, etc.)
│   ├── navigation/          # Navigation-specific components
│   ├── homepage/            # Homepage sections (HeroSection, HomepageServiceCard)
│   ├── about/               # About Us page components
│   ├── services/            # Services page components
│   ├── training/            # Engineer training page components
│   ├── contact/             # Contact form components
│   ├── engineer/            # Engineer application components
│   ├── booking/             # Booking wizard components
│   ├── review/              # Review submission components
│   ├── legal/               # Legal document components (LegalHeader, LegalBody)
│   ├── news/                # News components (FeaturedPostCard, PostCard, ArticleContent)
│   ├── auth/                # Auth components (LoginForm, ForgotPassword, SetPassword)
│   ├── dashboard/           # Dashboard-specific components
│   │   ├── inspection/      # 7-step inspection wizard components
│   │   ├── jobs/            # Job list, detail, and status components
│   │   └── repair-quote/    # Repair quote components
│   └── ui/                  # shadcn/ui primitives (auto-managed)
├── interface/               # TypeScript interfaces (18 files matching backend JSON contracts)
│   ├── homepage.ts, about.ts, services.ts, training.ts, contact.ts
│   ├── booking.ts, dashboard.ts, engineer.ts, inspection.ts, repair-quote.ts
│   ├── legal.ts, news.ts, review.ts, navigation.ts, footer.ts, global.ts, error.ts
│   └── index.ts
├── constants/               # Typed fallback data (16 files matching interfaces)
│   ├── homepage.ts, about.ts, services.ts, training.ts, contact.ts
│   ├── booking.ts, dashboard.ts, engineer.ts, inspection.ts, repair-quote.ts
│   ├── legal.ts, news.ts, review.ts, navigation.ts, footer.ts, error.ts
├── context/
│   └── engineer-auth-context.tsx # EngineerAuthContext provider
├── hooks/                   # Custom React hooks
└── lib/
    ├── utils.ts             # Shared utility (cn helper)
    └── api/                 # API client, errors, services (see mcs-frontend-api skill)
```

```text
public/
├── assets/                  # Exported SVG icons & vector assets from Figma
│   └── icons/               # Mirrors / sub-categorized icons
├── images/                  # Original Figma photos and raster assets (webp/png)
├── favicon.png
└── logo.png
```

---

## Coding Conventions

### CMS & Backend Data-Driven Architecture (Priority Rule)

> [!IMPORTANT]
> **Most of the data/content is coming from backend/CMS.**
> When developing pages and components across the site, treat components as dynamic, data-driven units.
> If you find any component where data/content should come from CMS but is hardcoded inside JSX, **refactor it immediately to accept props**.

1. **Zero Hardcoded Content Policy**:
   - Components must **never hardcode copy** (headings, taglines, paragraphs, checklist points, pricing, buttons, stats, contact info, image paths).
   - All text and media displayed by a component must be supplied via **typed props**.
   - Default prop values should point to typed fallback constants imported from `@/constants/*`.
2. **Contract-First Interfaces in `src/interface/`**:
   - Every data structure that can be delivered by a CMS/API must have an explicit TypeScript interface in `src/interface/<domain>.ts`.
   - **Never declare interfaces inside `src/constants/`** — `src/constants/` is strictly for data payloads that implement those interfaces.
3. **Seamless CMS Plug-and-Play**:
   - By structuring all components to receive typed props, switching from local `src/constants/` data to live headless CMS queries (`fetch()`, GraphQL, Supabase, Strapi, etc.) requires zero edits to presentation components.
4. **Prop Drilling vs. Composition**:
   - Page-level server components (`page.tsx`) or container components fetch/import the data and pass it cleanly into child presentation components.
5. **Dynamic Media & Icon URLs (No Icon Switch Statements)**:
   - **Never use hardcoded client-side `switch (iconName)` statements** or icon mapping functions that return static icon components (e.g., Lucide icons) for collections that originate from the CMS/backend.
   - Icons and images from the CMS must be passed as dynamic asset URLs (`iconSrc: string` or `iconUrl: string`).
   - Presentation components render them dynamically via Next.js `<Image src={iconSrc} ... unoptimized />` or `<img>`.
   - This ensures content editors can upload, swap, or update SVG/image icons in the CMS without touching application code.
6. **CMS Rich Text & Long-Form Body Content (Single HTML String Contract)**:
   - **All body copy from CMS/backend must be typed as a single string containing semantic HTML** (e.g., `bodyHtml: string` or `content: string`).
   - **Never break down body copy into arbitrary string arrays (`string[]`) or arrays of sub-sections** (e.g., `sections: { heading: string, paragraphs: string[] }[]`) unless explicitly required by a discrete, multi-entity backend schema.
   - **Presentation components must render the HTML string directly** via `dangerouslySetInnerHTML`:
     ```tsx
     <div
       className="prose-clean [&_h2]:text-2xl [&_h2]:font-bold [&_h2]:text-secondary [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-secondary [&_p]:text-muted-foreground [&_p]:leading-relaxed [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-2 [&_li]:text-muted-foreground [&_a]:text-primary [&_a]:underline"
       dangerouslySetInnerHTML={{ __html: content }}
     />
     ```
   - This matches standard headless CMS output (WordPress WYSIWYG, Strapi Rich Text, Sanity Portable Text HTML serializers) and ensures clean integration without manual array mapping.

```tsx
// ✅ Correct: Component accepts typed data via props, fallback to constants
import type { HeroContent, FeatureStripItem } from "@/interface/homepage";
import { HOMEPAGE_HERO, HOMEPAGE_FEATURES } from "@/constants/homepage";

export interface HeroSectionProps {
  content?: HeroContent;
  features?: readonly FeatureStripItem[];
  className?: string;
}

export function HeroSection({
  content = HOMEPAGE_HERO,
  features = HOMEPAGE_FEATURES,
  className,
}: HeroSectionProps) {
  return <h1>{content.title}</h1>;
}
```

```tsx
// ❌ Incorrect: Hardcoding text or values directly in component JSX
export function HeroSection() {
  return <h1>MOBILE MOTORHOME & CARAVAN ENGINEERS</h1>; // Hardcoded copy violation!
}
```

---

### Server Components First

- **Default to React Server Components (RSC).** Every component should be a server component unless it requires client-side interactivity (`useState`, `useEffect`, event handlers, browser APIs).
- Only add `"use client"` when strictly necessary.
- Render data and layout on the server; push interactivity to the smallest possible leaf client component.

---

### Viewport Sizing Rule: Nav + Hero = 100vh

> [!IMPORTANT]
> **Top fold rule: Navbar + Hero Section = 100vh on Desktop.**
> The homepage hero fold must fit within the user's initial screen height without requiring vertical scrolling to see the feature strip.

- **Navbar Height**: `NavBar` in `src/components/common/nav-bar.tsx` has a fixed height of `h-20` (80px / 5rem).
- **Hero Container Sizing**:
  ```tsx
  <section
    className={cn(
      "relative w-full overflow-hidden bg-background min-h-[calc(100vh-5rem)] lg:h-[calc(100vh-5rem)] flex flex-col justify-between",
      className
    )}
  >
  ```
- **Banner Area (Top)**:
  `className="relative w-full flex-1 flex items-center overflow-hidden"`
  Using `flex-1` allows the hero photo and headline content to absorb the remaining viewport height between the navbar and the bottom feature strip.
- **Feature Strip (Bottom)**:
  `className="w-full bg-secondary py-5 sm:py-6 lg:py-6 border-t border-secondary shrink-0"`
  Using `shrink-0` ensures the dark feature strip maintains consistent padding and stays pinned to the bottom of the first fold.
- **Mobile/Tablet Responsiveness**:
  On smaller screens where multi-column cards wrap or stack vertically, `min-h-[calc(100vh-5rem)]` allows the section to expand naturally without clipping text or squashing cards.

---

### SVG & Asset Management

1. **Icons from Figma**:
   - Download or extract icons as clean SVGs and place them in `public/assets/` (and mirror in `public/assets/icons/`).
   - Explicit stroke color: SVGs must specify `stroke="#1c7d2e"` (or proper brand hex) directly on the SVG/paths. When SVGs are loaded via Next.js `<Image src="/assets/..." />` or `<img>`, they render in isolated document contexts where CSS `currentColor` would otherwise resolve to black (`#000`).
2. **Photography and Raster Images**:
   - All raster photos (motorhomes, vans, engineers, training scenes) must be extracted directly from Figma and stored in `public/images/`.
   - **Never create or generate AI images** (e.g. using `generate_image` or external generative tools).
   - Reference images using root-relative paths (e.g. `/images/hero-motorhome.png`).
3. **Next.js `<Image>` Best Practices**:
   - Always supply descriptive `alt` text for accessibility and SEO.
   - Use `fill` with `sizes="..."` for responsive banner images.
   - Specify explicit `width` and `height` on static icons to prevent layout shifts.

---

### Code Quality & JSDoc

- **DRY (Don't Repeat Yourself)**: Extract shared patterns into reusable components and utility functions. If a pattern appears 2+ times, abstract it.
- **Separation of Concerns**:
  - `src/interface/`: Schema contracts.
  - `src/constants/`: Mock and fallback data.
  - `src/components/`: Presentational components.
  - `src/lib/`: Reusable utilities.
- **Readability**: Clear, descriptive variable and function names. One component per file.
- **JSDoc**: Add JSDoc comments to every exported component, type interface, and non-trivial function.

---

### Use shadcn/ui Components

- Always prefer **shadcn/ui primitives** (`Button`, `Input`, `Card`, `Badge`, `Separator`, `Sheet`, `Tooltip`, etc.) over hand-rolled HTML.
- Add new shadcn components via `bunx shadcn@latest add <name>`.
- Compose complex UI from shadcn building blocks.

---

### Styling via globals.css

- All **color tokens, typography scales, and spacing patterns** must be defined as CSS custom properties in `src/app/globals.css`.
- Do **not** hardcode arbitrary hex color values in component files — reference CSS variables via Tailwind's mapping (e.g. `text-primary`, `bg-secondary`).
- Use `cn()` from `@/lib/utils` for conditional class merging.

---

## Device Responsiveness

The Figma design is built on a 1920px desktop artboard, but all pages and components must be **fully responsive across mobile, tablet, and desktop**:

### Breakpoint Strategy

- **Mobile (< 640px)**:
  - Single-column stacked layouts (`grid-cols-1`, `flex-col`).
  - Hamburger sheet navigation via shadcn `Sheet`.
  - Full-width touch-friendly CTA buttons (`w-full` or `h-11`, min 44px tap target).
  - Horizontal scrolling filter bars with `overflow-x-auto no-scrollbar`.
  - Responsive hero typography (`text-3xl sm:text-4xl`).
  - Container padding `px-4`.
- **Tablet (640px – 1023px)**:
  - 2-column grids (`sm:grid-cols-2`, `md:grid-cols-2`).
  - Balanced split layouts with comfortable gutters (`gap-8`).
  - Container padding `sm:px-6`.
- **Desktop (1024px – 1439px)**:
  - Full horizontal navigation with desktop action buttons.
  - Multi-column grids: 3-column services, 4-column feature strip, 4-column footer.
  - Container padding `lg:px-8`, max-width `max-w-7xl` or `max-w-6xl`.
  - `NavBar + HeroSection = 100vh` fold alignment.
- **Wide Desktop (1440px – 1920px+)**:
  - Max-width content containers `.section-container` (`max-w-[1720px] w-full mx-auto`) centered with `mx-auto`.
  - Full-bleed background bands (`WhyChooseBand`, `Footer`, `FeatureStrip`) expand to 100% viewport width while inner content remains contained within `.section-container`.

### Responsive Checklist for Every Component

- [x] Uses responsive Tailwind prefixes (`sm:`, `md:`, `lg:`, `xl:`).
- [x] No fixed pixel widths (`w-[1920px]`, `w-[554px]`) on containers — use fluid max-widths (`max-w-7xl w-full`).
- [x] Images use Next.js `<Image fill className="object-cover" sizes="..." />` with responsive `sizes` attribute.
- [x] Interactive elements have accessible tap targets (min 44×44px on touch).
- [x] Navigation gracefully collapses into mobile sheet drawer on screen widths `< 1024px`.

### Container Sizing & Layout Precedence

- **Wide Bands vs. Standard Content**:
  - `.section-container` is defined in `globals.css` as `max-w-[1720px] w-full mx-auto`. Use it for wide homepage bands and full-bleed layout sections.
  - For standard-width content pages (Legal pages, News article details, standard post feeds), **do not combine `.section-container` with `max-w-7xl`**. Use `max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8` directly to avoid CSS max-width conflicts.

### Card Dimension & Aspect Ratio Standards

- **Featured Post Card**: On desktop (`lg`), featured cards must use a fixed height of `lg:h-[480px]` with a 50/50 split (`lg:grid-cols-2`), right-hand copy vertically centered (`justify-center`), and `rounded-2xl overflow-hidden`.
- **Standard Post / Blog Cards**: Card images must maintain a strict 2:1 aspect ratio (`aspect-[2/1]`), `rounded-t-2xl`, `object-cover`, with category displayed as plain green text (`text-primary text-xs font-semibold`) and no redundant divider borders above the author bar.

---

## Typography & Font Style Guidelines

### Font Family: Manrope

The design system exclusively uses **Manrope** as the primary font family for all UI elements (headings, body, buttons, badges, navigation).

- Configured in `(root)/layout.tsx` via `next/font/google`:
  ```tsx
  const manrope = Manrope({
    subsets: ["latin"],
    variable: "--font-sans",
    display: "swap",
    weight: ["400", "500", "600", "700", "800"],
  });
  ```
- Mapped in `globals.css`:
  ```css
  @theme inline {
    --font-sans: var(--font-sans);
    --font-heading: var(--font-sans);
  }
  html {
    @apply font-sans;
  }
  ```

### Hierarchy & Weight Scales

| Element | Weight | Tailwind Class | Mobile Size | Desktop Size | Letter Spacing |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Hero Headline** | ExtraBold / Black (800-900) | `font-black` / `font-extrabold` | `text-3xl` | `text-5xl lg:text-[52px]` | `tracking-tight` |
| **Page Title** | ExtraBold (800) | `font-extrabold` | `text-3xl` | `text-4xl md:text-5xl` | `tracking-tight` |
| **Section Title** | ExtraBold (800) | `font-extrabold` | `text-2xl` | `text-3xl lg:text-4xl` | `tracking-tight` |
| **Card Title** | Bold (700) | `font-bold` | `text-lg` | `text-xl` | `tracking-tight` |
| **Tag / Eyebrow Badge** | SemiBold / Medium (500-600) | `font-semibold` / `font-bold` | `text-[11px]` | `text-xs` | `tracking-widest uppercase` |
| **Subtitles / Taglines** | SemiBold / Medium (500-600) | `font-semibold` / `font-medium` | `text-sm` | `text-base sm:text-lg` | `normal` |
| **Body Paragraphs** | Regular (400) | `font-normal` | `text-sm` | `text-base` | `leading-relaxed` |
| **Buttons** | SemiBold (600) | `font-semibold` | `text-xs` | `text-xs sm:text-sm` | `tracking-wider uppercase` |
| **Meta / Footnotes** | Medium / Regular (400-500) | `font-medium` / `font-normal` | `text-xs` | `text-xs` | `normal` |

---

## Brand Guidelines

- **Trust and certification** — emphasize engineer qualifications and insurance.
- **UK coverage** — nationwide service network.
- **Transparent pricing** — no hidden costs.
- Logo at `public/logo.png`, favicon at `public/favicon.png`.
- Color tokens: Primary Green `oklch(0.5179 0.1448 145.84)` (`#1c7d2e`), Secondary Navy `oklch(0.2393 0.0581 256.66)`.

---

## Development Workflow

### Running the Dev Server

```bash
bun run dev
```

### Building for Production

```bash
bun run build
```

### Linting

```bash
bun run lint
```

### Adding a shadcn Component

```bash
bunx shadcn@latest add <component-name>
```

---

## Next.js 16 Considerations

- **Webpack mode is used** (`next dev --webpack`) due to Turbopack PostCSS worker panics on Mac with `@tailwindcss/postcss`. Do not switch back to Turbopack without testing.
- SVG loader is configured via `@svgr/webpack` in `next.config.ts`.
- `LayoutProps<"/">` typing is the Next.js 16 App Router pattern.
- Always read `node_modules/next/dist/docs/` before making config or server routing changes.
- `dangerouslyAllowLocalIP: true` is required in `images` config for local development (Next.js 16 SSRF protection blocks private IPs).

---

## Do NOT

- **Do NOT hardcode data/content inside components that should be dynamic/CMS-driven** — if found, refactor to accept typed props immediately.
- **Do NOT place TypeScript interfaces in `src/constants/`** — all interface definitions belong strictly in `src/interface/`.
- **Do NOT allow the desktop hero section + navbar to exceed `100vh`** (`Navbar + Hero = 100vh` fold rule).
- **Do NOT introduce Pages Router patterns** — use App Router exclusively.
- **Do NOT manually edit shadcn/ui primitives in `src/components/ui/`** without good reason.
- **Do NOT add placeholder or template text from `create-next-app`**.
- **Do NOT break existing SVG imports, metadata, or routing while making changes**.
- **Do NOT use `npm` or `yarn`** — this project uses **Bun**.
- **Do NOT use `"use client"` without a clear reason** (interactivity, hooks, browser API).
- **Do NOT hardcode color values in component files** — use CSS variables / theme tokens from `globals.css`.
- **Do NOT skip JSDoc** on exported components, types, or utility functions.
- **Do NOT duplicate logic** — extract shared patterns into common components or utilities.
- **Do NOT create desktop-only layouts** — every component must be responsive across mobile (375px+), tablet, and desktop.
- **Do NOT create, generate, or use AI-generated images** — always export and use the original images directly from Figma.
- **Do NOT model CMS body copy or article text as arrays of strings or arbitrary sub-section arrays** — all rich long-form content must be a single HTML string (`bodyHtml: string` or `content: string`).
- **Do NOT combine `.section-container` with `max-w-7xl` or other container widths** — `.section-container` is strictly for 1720px wide layout wrappers.
- **Do NOT add, remove or rename services** — the catalogue is **6 fixed services** (Motorhome Habitation Check, Caravan Servicing, Gas Safety Checks, Electrical Checks, Water & Damp Checks, Repairs). "Motorhome Habitation Check" and "Caravan Servicing" are separate booking choices and must not be merged back into one card.
- **Do NOT reword, re-order or de-duplicate any inspection checklist line** — they are transcriptions of a legal inspection document. See [INSPECTION_BUILD_SPEC.md](../../../../INSPECTION_BUILD_SPEC.md) §5 for the verbatim content and its deliberate quirks.
- **Do NOT reintroduce a boolean checkbox checklist in the engineer dashboard** — inspection responses are P / F / N/A / **R (Rectified)**, and the engineer flow is the 7-step wizard at `/dashboard/jobs/[id]/inspection`.
