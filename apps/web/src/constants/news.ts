/**
 * @file News and article constants for MCS Network.
 * Mirrors Laravel backend CMS data contracts (Article, ArticleCategory).
 * All articles live in a unified `ARTICLES` registry with `isFeatured` and `isPublished` flags.
 */

import type {
  ArticleCategory,
  BlogPost,
  NewsPageHeaderConfig,
  NewsletterConfig,
} from "@/interface/news";

export type { ArticleCategory, BlogPost, NewsPageHeaderConfig, NewsletterConfig };

/** News page hero header. */
export const NEWS_PAGE_HEADER: NewsPageHeaderConfig = {
  tag: "LATEST NEWS",
  title: "News from MCS Network",
  description: "Updates, tips, and stories from across our engineer network.",
};

/**
 * Categories mirroring backend ArticleCategory model.
 */
export const ARTICLE_CATEGORIES: readonly ArticleCategory[] = [
  { id: 1, name: "Company News", slug: "company-news" },
  { id: 2, name: "Servicing", slug: "servicing" },
  { id: 3, name: "Safety", slug: "safety" },
  { id: 4, name: "Tips", slug: "tips" },
  { id: 5, name: "Engineers", slug: "engineers" },
] as const;

/** Category filter options for UI pills. */
export const NEWS_CATEGORIES: readonly string[] = [
  "All Posts",
  ...ARTICLE_CATEGORIES.map((cat) => cat.name),
] as const;

/**
 * Master collection of articles mirroring Laravel `articles` table.
 * Strictly one published article has `isFeatured: true` at any given time.
 */
export const ARTICLES: readonly BlogPost[] = [
  {
    id: 1,
    slug: "mcs-network-expands-coverage-south-west",
    title: "MCS Network Expands Coverage to the South West",
    excerpt:
      "We're growing our network of certified engineers to bring habitation checks, gas safety, and repairs to more owners across Devon, Cornwall, and Somerset — with the same transparent pricing and secure booking you already know.",
    categoryId: 1,
    category_id: 1,
    category: "Company News",
    categorySlug: "company-news",
    authorName: "MCS Network Team",
    author_name: "MCS Network Team",
    author: {
      name: "MCS Network Team",
      avatar: "/images/author-team.jpg",
    },
    publishedAt: "2026-07-15T09:00:00Z",
    published_at: "2026-07-15T09:00:00Z",
    date: "15 Jul 2026",
    readTime: "4 min read",
    read_time: "4 min read",
    imageSrc: "/images/news-featured.jpg",
    detailImageSrc: "/images/news-detail-hero.jpg",
    caption:
      "MCS Network mobile engineer van carrying out an on-pitch safety inspection in Devon.",
    isFeatured: true,
    is_featured: true,
    isPublished: true,
    is_published: true,
    content: `<div>
      <p>We're thrilled to announce the expansion of the MCS Network across the South West of England, bringing accredited mobile motorhome and caravan engineers directly to owners throughout Devon, Cornwall, and Somerset.</p>
      
      <h2>Bridging the Servicing Gap Across the South West</h2>
      <p>For leisure vehicle enthusiasts in coastal and rural regions of the South West, securing reliable, qualified servicing has often meant long journeys to main dealerships or months-long waiting lists at busy service centres. Our expanded presence connects local owners with fully vetted, certified mobile engineers equipped to carry out comprehensive habitation checks, gas safety inspections, and mechanical repairs directly at your driveway, storage yard, or campsite pitch.</p>

      <h2>What Services Are Now Available?</h2>
      <p>Owners across the South West can now access our full range of certified mobile services, including:</p>
      <ul>
        <li><strong>Full Habitation Checks:</strong> Comprehensive 66-point safety and damp inspections adhering to national AWS/MCE standards.</li>
        <li><strong>LPG Gas Safety Inspections:</strong> Soundness testing, regulator evaluations, burner flame inspections, and appliance safety sign-offs.</li>
        <li><strong>Electrical System Diagnostics:</strong> 12V leisure battery health checks, 230V mains hook-up testing, and RCD safety verification.</li>
        <li><strong>Water &amp; Damp Ingress Assessments:</strong> Calibrated pinless and pin-probe moisture mapping to detect hidden moisture early.</li>
        <li><strong>General Repairs &amp; Accessories:</strong> Motor mover fitting, solar panel setups, tap replacements, and window seal renewals.</li>
      </ul>

      <blockquote>
        "Our goal is straightforward: leisure vehicle owners should never have to compromise on safety or convenience because of where their vehicle is kept."
      </blockquote>

      <h2>Transparent Pricing &amp; Certified Engineers</h2>
      <p>Every engineer joining the MCS Network is thoroughly vetted for proper qualifications, calibrated testing instrumentation, and comprehensive public liability insurance. Customers booking in the South West will enjoy the exact same transparent fixed pricing and straightforward online confirmation that has made MCS Network the trusted choice nationwide.</p>
      <p>Keep an eye out for MCS service vans across Devon, Cornwall, and Somerset this touring season, or enter your postcode on our booking page to view local availability today.</p>
    </div>`,
  },
  {
    id: 2,
    slug: "5-signs-motorhome-needs-habitation-check",
    title: "5 Signs Your Motorhome Needs a Habitation Check",
    excerpt: "Catch small issues before they become expensive repairs.",
    categoryId: 2,
    category_id: 2,
    category: "Servicing",
    categorySlug: "servicing",
    authorName: "Tom Mitchell",
    author_name: "Tom Mitchell",
    author: {
      name: "Tom Mitchell",
      avatar: "/images/author-team.jpg",
    },
    publishedAt: "2026-08-12T08:30:00Z",
    published_at: "2026-08-12T08:30:00Z",
    date: "12 Aug 2026",
    readTime: "4 min read",
    read_time: "4 min read",
    imageSrc: "/images/news-1.png",
    isFeatured: false,
    is_featured: false,
    isPublished: true,
    is_published: true,
    content: `<div>
      <p>While an MOT and chassis engine service keep your motorhome roadworthy, an annual habitation check ensures the living accommodation remains safe, dry, and compliant. Leisure vehicles endure constant road vibration, abrupt weather shifts, and extended storage periods—all of which gradually compromise body seals, electrical joints, and gas pipework.</p>

      <h2>1. Spongy Flooring or Faint Musty Odours</h2>
      <p>Damp is the single biggest threat to motorhome longevity and resale value. By the time water ingress becomes visible to the naked eye as discoloured wallpaper or black mould, structural delamination has often already begun. If your floor feels unusually soft underfoot or an unshakeable damp smell lingers when stepping inside, moisture has likely penetrated the outer skin.</p>

      <h2>2. Lazy Orange Flames on Gas Burners</h2>
      <p>When operating correctly, LPG burners on your hob, oven, or water heater should produce a crisp, steady blue flame. A floppy yellow or orange flame, or visible soot accumulating above burner heads, signals incomplete combustion and dangerous carbon monoxide risks. An engineer tests gas line pressures and cleans jets to restore safe airflow.</p>

      <h2>3. Rapid Leisure Battery Drain or Flickering Lights</h2>
      <p>If your 12V cabin lights flicker or the leisure battery struggles to hold charge overnight despite being on mains hook-up, you may have an earth fault, parasitic drain, or charger unit failure. Habitation checks thoroughly test both 12V and 230V systems under load.</p>

      <h2>4. Stiff Window Catches and Cracking Sealant</h2>
      <p>Rubber seals around rooflights, Seitz windows, and external locker doors harden and shrink under UV exposure. When seals degrade, rain driven by 60mph motorway speeds will inevitably find an entry point. Routine visual checks often catch deteriorated mastic before ingress occurs.</p>

      <h2>5. More Than 12 Months Since Your Last Inspection</h2>
      <p>Most leisure vehicle manufacturers require documented annual habitation inspections by certified technicians to keep bodywork warranties valid. Even on older vehicles, an annual check provides invaluable peace of mind before long road trips.</p>

      <blockquote>
        "Catching a minor seal defect early typically costs a few pounds to re-mastic. Leaving it unchecked can lead to multi-thousand-pound timber rebuilds."
      </blockquote>

      <h2>What to Expect During Your MCS Check</h2>
      <p>Our mobile engineers arrive with calibrated damp metres, gas manometers, and electrical testers. You receive a detailed multi-page diagnostic report outlining all readings, any advisory warnings, and a clear certificate of inspection.</p>
    </div>`,
  },
  {
    id: 3,
    slug: "gas-safety-at-home-what-every-owner-should-know",
    title: "Gas Safety at Home: What Every Owner Should Know",
    excerpt: "A simple guide to keeping your appliances safe and compliant.",
    categoryId: 3,
    category_id: 3,
    category: "Safety",
    categorySlug: "safety",
    authorName: "Sarah Jenkins",
    author_name: "Sarah Jenkins",
    author: {
      name: "Sarah Jenkins",
      avatar: "/images/author-team.jpg",
    },
    publishedAt: "2026-07-28T10:15:00Z",
    published_at: "2026-07-28T10:15:00Z",
    date: "28 Jul 2026",
    readTime: "4 min read",
    read_time: "4 min read",
    imageSrc: "/images/news-2.png",
    isFeatured: false,
    is_featured: false,
    isPublished: true,
    is_published: true,
    content: `<div>
      <p>LPG (Liquid Petroleum Gas)—whether Propane or Butane—is an indispensable fuel for off-grid cooking, refrigeration, and space heating in modern caravans and motorhomes. However, because leisure vehicles operate in high-vibration mobile environments, their pipework, regulators, and appliance connections require vigilant maintenance.</p>

      <h2>Understanding the Mobile Gas Environment</h2>
      <p>Unlike stationary domestic gas installations, a caravan's gas system experiences constant bumps, twists, and thermal expansion on UK roads. Over time, flared copper joints can loosen, flexible pigtail hoses can perish, and regulator diaphragms can fail due to plasticiser leaching or oil contamination.</p>

      <h2>Key Safety Checks Performed by Certified Engineers</h2>
      <p>During a professional mobile gas safety inspection, qualified technicians perform a sequence of rigorous diagnostic checks:</p>
      <ul>
        <li><strong>Manometer Soundness Testing:</strong> The entire system is pressurised, isolated, and monitored with a precision gauge to confirm zero pressure drop across pipes and shut-off valves.</li>
        <li><strong>Appliance Flame Failure Devices (FFD):</strong> Verifying that each burner automatically cuts off fuel flow within seconds if the flame is extinguished by a gust of wind.</li>
        <li><strong>Regulator &amp; Hose Expiry Inspection:</strong> Confirming that rubber high-pressure pigtails are under 5 years old and regulators meet BS EN 12864 standards.</li>
        <li><strong>Ventilation &amp; Flue Clearance:</strong> Ensuring air vents in locker boxes and floor drops remain unobstructed by gear, mud, or road debris.</li>
      </ul>

      <h2>Carbon Monoxide: The Silent Threat</h2>
      <p>Carbon monoxide (CO) is colourless, odourless, and tasteless. Blocked flue terminals on water heaters or poorly vented space heaters can cause lethal levels of gas to accumulate within minutes in compact leisure vehicle living areas.</p>

      <blockquote>
        "Always carry an audible, BS EN 50291-certified carbon monoxide detector designed specifically for caravans and boats. Never rely on smell alone."
      </blockquote>

      <h2>Emergency Actions if You Smell Gas</h2>
      <p>If you suspect a leak, turn off the main cylinder valve immediately. Extinguish all naked flames, open all doors and windows, and do not switch electrical devices on or off. Have the system inspected by an MCS certified gas engineer before re-opening the cylinder.</p>
    </div>`,
  },
  {
    id: 4,
    slug: "preparing-your-caravan-for-winter-storage",
    title: "Preparing Your Caravan for Winter Storage",
    excerpt: "The checklist we give every customer before the cold sets in.",
    categoryId: 4,
    category_id: 4,
    category: "Tips",
    categorySlug: "tips",
    authorName: "David Vance",
    author_name: "David Vance",
    author: {
      name: "David Vance",
      avatar: "/images/author-team.jpg",
    },
    publishedAt: "2026-07-02T14:00:00Z",
    published_at: "2026-07-02T14:00:00Z",
    date: "02 Jul 2026",
    readTime: "4 min read",
    read_time: "4 min read",
    imageSrc: "/images/news-3.png",
    isFeatured: false,
    is_featured: false,
    isPublished: true,
    is_published: true,
    content: `<div>
      <p>As the touring season draws to a close and autumn temperatures plunge, properly winterising your caravan or motorhome is essential. Sub-zero temperatures, persistent rain, and months of standing idle can cause thousands of pounds of avoidable damage if simple precautions are overlooked.</p>

      <h2>1. Complete Water System Drainage (Preventing Frost Splits)</h2>
      <p>Water expands by roughly 9% when freezing. Residual water trapped inside plastic water heaters (such as Truma or Whale boilers), mixer taps, or shower heads will rupture expensive valves and split brass fittings in a single frosty night.</p>
      <ul>
        <li>Open all drain-down valves on fresh water tanks and water heaters.</li>
        <li>Set all mixer taps to the centre (hot/cold) position and leave them open.</li>
        <li>Remove the shower head and let the hose hang down to drain any trapped water.</li>
        <li>Run the onboard water pump briefly (no more than 15-20 seconds) to purge internal pump chambers of standing liquid.</li>
      </ul>

      <h2>2. Leisure Battery Maintenance &amp; Care</h2>
      <p>Lead-acid and AGM leisure batteries naturally self-discharge when left in cold weather. If a battery voltage drops below 12.0V, harmful plate sulfation accelerates rapidly, drastically shortening battery life. If your storage facility allows, keep the vehicle hooked up to mains on a smart maintenance trickle charger, or remove the battery and keep it charged in a cool, dry garage.</p>

      <h2>3. Mould &amp; Damp Prevention</h2>
      <p>Good air circulation is your best defence against winter mould growth. Stand all upholstery cushions on end away from exterior walls, leave internal locker doors slightly ajar, and clean the refrigerator thoroughly before securing its door in the ventilated night-latch position.</p>

      <blockquote>
        "Never tape over ventilation grilles or floor drops. Caravans are engineered with continuous passive airflow to prevent toxic condensation and moisture build-up."
      </blockquote>

      <h2>4. Tyres, Handbrake, and Hitch Security</h2>
      <p>Leaving a handbrake firmly engaged throughout winter can cause brake shoes to rust and seize onto the drums. Chock the wheels securely and release the handbrake tension where safe to do so. Inflate tyres to the maximum recommended cold pressure to reduce flat-spotting, and apply a robust hitch lock and wheel clamp.</p>

      <h2>Book a Spring Recommissioning Check</h2>
      <p>Before hitching up for your first Easter getaway, have an MCS engineer carry out a spring recommissioning inspection to check gas seals, test damp levels, and verify road lights for stress-free touring.</p>
    </div>`,
  },
  {
    id: 5,
    slug: "meet-the-team-day-in-the-life-of-an-mcs-engineer",
    title: "Meet the Team: A Day in the Life of an MCS Engineer",
    excerpt: "Follow Tom on a real day of habitation checks and repairs.",
    categoryId: 5,
    category_id: 5,
    category: "Engineers",
    categorySlug: "engineers",
    authorName: "MCS Editorial",
    author_name: "MCS Editorial",
    author: {
      name: "MCS Editorial",
      avatar: "/images/author-team.jpg",
    },
    publishedAt: "2026-06-20T11:00:00Z",
    published_at: "2026-06-20T11:00:00Z",
    date: "20 Jun 2026",
    readTime: "5 min read",
    read_time: "5 min read",
    imageSrc: "/images/news-4.png",
    isFeatured: false,
    is_featured: false,
    isPublished: true,
    is_published: true,
    content: `<div>
      <p>Ever wondered what happens when an MCS Network mobile engineer arrives at your home or campsite? We spent a day with Tom Mitchell, one of our senior certified mobile technicians covering Hampshire and West Sussex, to see how mobile workshop vans deliver dealership-quality servicing straight to customers' doorsteps.</p>

      <h2>07:30 – Van Preparation &amp; Instrument Calibration</h2>
      <p>Tom’s morning begins at his mobile workshop van—a custom-fitted Ford Transit stocked with over 600 specialist spare parts, gas pressure gauges, digital damp meters, and torque wrenches. Before setting off, Tom logs daily calibration records to ensure all moisture testing instruments are accurate within &plusmn;1%.</p>

      <h2>09:00 – Full Annual Habitation Check in Winchester</h2>
      <p>Tom’s first appointment is a 2022 Swift motorhome parked on a customer’s suburban driveway. For the next three hours, Tom works methodically through MCS Network’s comprehensive 66-point inspection checklist.</p>
      <ul>
        <li><strong>Moisture Mapping:</strong> Checking over 40 distinct reading zones across roof junctions, window frames, and wheel arches using both radio-frequency non-invasive scanners and deep-pin probes.</li>
        <li><strong>Gas Soundness Testing:</strong> Performing a 5-minute pressure drop test on the LPG manifold and testing the carbon monoxide safety cut-offs on the Combi boiler.</li>
        <li><strong>12V &amp; 230V Diagnostics:</strong> Testing RCD breaker trip times, checking leisure battery health under a simulated load, and inspecting cable insulation.</li>
      </ul>

      <blockquote>
        "The best part of mobile servicing is direct communication with the customer. I can show the owner exactly what I’m testing, explain how appliances work, and answer questions without service desk gatekeepers."
      </blockquote>

      <h2>13:00 – Urgent Campsite Call-out in the New Forest</h2>
      <p>A family touring in a Bailey caravan had their water heater solenoid valve fail, leaving them without hot water. Because MCS vans carry dedicated manufacturer components, Tom arrives on-pitch, isolates the 12V supply, replaces the faulty valve, and restores hot water in under 45 minutes.</p>

      <h2>16:00 – Digital Reporting &amp; Customer Debrief</h2>
      <p>At the end of every inspection, Tom uploads digital test sheets directly to the customer portal. The owner receives an immediate PDF report detailing all moisture percentages, safety certificates, and any advisory notes before Tom packs up and heads to his next destination.</p>

      <p>With engineers like Tom stationed across the UK, MCS Network brings expert mechanical and habitation care directly to you—saving you the hassle of towing to remote dealerships.</p>
    </div>`,
  },
  {
    id: 6,
    slug: "why-we-built-transparent-no-hidden-fees-booking",
    title: "Why We Built a Transparent, No-Hidden-Fees Booking System",
    excerpt: "The thinking behind seeing your price before you book.",
    categoryId: 1,
    category_id: 1,
    category: "Company News",
    categorySlug: "company-news",
    authorName: "James Miller",
    author_name: "James Miller",
    author: {
      name: "James Miller",
      avatar: "/images/author-team.jpg",
    },
    publishedAt: "2026-06-05T09:30:00Z",
    published_at: "2026-06-05T09:30:00Z",
    date: "05 Jun 2026",
    readTime: "4 min read",
    read_time: "4 min read",
    imageSrc: "/images/news-5.png",
    isFeatured: false,
    is_featured: false,
    isPublished: true,
    is_published: true,
    content: `<div>
      <p>When you own a motorhome or caravan, booking a routine service or unexpected repair shouldn't feel like a guessing game. Yet for years, leisure vehicle owners have faced an opaque market plagued by ambiguous hourly rates, surprise call-out fees, and unpredictable mileage charges.</p>

      <h2>The Trouble with Traditional Booking Models</h2>
      <p>Unlike passenger cars with standardized main dealer menu pricing, leisure vehicle servicing has historically suffered from lack of price transparency. Owners frequently reported booking an engineer only to be hit with unexpected travel surcharges on the final invoice, or waiting weeks just to get an estimate for a simple habitation check.</p>

      <h2>The MCS Network Transparent Guarantee</h2>
      <p>We founded MCS Network to eliminate this friction entirely. Our platform introduces clear, upfront fixed pricing for all core services across the UK:</p>
      <ul>
        <li><strong>Upfront Fixed Pricing:</strong> The price you see on our booking platform is the total price you pay for the agreed service. No surprise call-out supplements or mileage penalties.</li>
        <li><strong>Certified &amp; Vetted Local Engineers:</strong> We exclusively partner with qualified, insured, and vetted engineers who uphold the highest national safety standards.</li>
        <li><strong>Convenient Location Matching:</strong> Whether your vehicle is parked on your driveway, tucked in a remote CASSOA storage yard, or pitched at a holiday park, our network matches you with the nearest available technician.</li>
        <li><strong>Clear Digital Inspection Certificates:</strong> Every check concludes with a standardised, comprehensive inspection sheet and warranty-compliant certification delivered straight to your email.</li>
      </ul>

      <blockquote>
        "Fair pricing builds lasting trust. When customers know the exact cost before confirming, they can maintain their leisure vehicles safely without anxiety or second-guessing."
      </blockquote>

      <h2>Empowering Independent UK Engineers</h2>
      <p>Transparency doesn't just benefit caravan and motorhome owners—it empowers talented independent mobile engineers across the UK. By handling platform booking, customer support, and administrative scheduling, MCS Network allows engineers to focus 100% on what they do best: delivering exceptional technical craftsmanship and keep you safe on the road.</p>
    </div>`,
  },
] as const;

/**
 * Single featured post derived from `ARTICLES`.
 * Strictly mirrors the backend business rule:
 * `Article::where('is_featured', true)->first()` (only one featured article at a time).
 */
export const FEATURED_POST: BlogPost =
  ARTICLES.find((article) => article.isFeatured && article.isPublished) ?? ARTICLES[0];

/**
 * List of recent published articles displayed in the 3-column news grid.
 * Excludes the single featured article.
 */
export const RECENT_POSTS: readonly BlogPost[] =
  ARTICLES.filter((article) => !article.isFeatured && article.isPublished);

/** All articles alias for convenience. */
export const ALL_POSTS: readonly BlogPost[] = ARTICLES;

/** Newsletter subscription banner copy. */
export const NEWSLETTER_CONFIG: NewsletterConfig = {
  title: "Stay in the loop",
  description:
    "Get servicing tips, safety guides, and MCS Network updates straight to your inbox.",
  placeholder: "your@email.com",
  buttonText: "Subscribe",
  successMessage: "Thanks for subscribing! Check your inbox to confirm.",
} as const;

// =============================================================================
// Helper Query Functions (Contract matches future /api/news endpoints)
// =============================================================================

/**
 * Fetch all published articles (mimics `GET /api/news`).
 */
export function getPublishedArticles(): readonly BlogPost[] {
  return ARTICLES.filter((article) => article.isPublished);
}

/**
 * Fetch the single featured article (mimics `GET /api/news/featured`).
 */
export function getFeaturedArticle(): BlogPost {
  return FEATURED_POST;
}

/**
 * Find a published article by slug (mimics `GET /api/news/{slug}`).
 */
export function getArticleBySlug(slug: string): BlogPost | undefined {
  return ARTICLES.find((article) => article.slug === slug && article.isPublished);
}

/**
 * Find an article by its numeric database ID.
 */
export function getArticleById(id: number): BlogPost | undefined {
  return ARTICLES.find((article) => article.id === id && article.isPublished);
}

/**
 * Fetch articles filtered by category name or category slug.
 */
export function getArticlesByCategory(categoryOrSlug: string): readonly BlogPost[] {
  if (!categoryOrSlug || categoryOrSlug === "All Posts") {
    return getPublishedArticles();
  }

  return ARTICLES.filter(
    (article) =>
      article.isPublished &&
      (article.category === categoryOrSlug || article.categorySlug === categoryOrSlug)
  );
}
