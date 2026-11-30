# MCS Network — Client User Manual & Admin Guide

> **Plain-English Guide for Business Owners, Administrators & Head Engineers**  
> You do not need any technical or coding knowledge to manage your website, change text or prices, approve engineers, verify jobs, or take payments. Everything is controlled from your Admin Dashboard.

---

## 1. Your Three Website Portals

| Portal | Website Address | Who Uses It |
|---|---|---|
| **Public Customer Website** | `https://mcsnetwork.co.uk` | Customers booking services, reading news/reviews, contacting you, or engineers applying to join |
| **Super Admin Dashboard** | `https://admin.mcsnetwork.co.uk/admin` | You & your Head Engineers — controls all website text, prices, company details, Stripe payments, engineers, jobs, videos, QR codes, and inquiries |
| **Engineer Portal** | `https://mcsnetwork.co.uk/login` | Approved mobile engineers — accept/decline jobs, manage diary, upload photos/videos (up to 2 GB), complete digital inspections, download QR code, request payouts |

### Public Homepage
![MCS Network Public Website Homepage](docs/images/01-website-homepage.png)

### Website Footer (with Facebook & Instagram Icons + Service Links)
![MCS Network Footer with Facebook and Instagram Social Icons](docs/images/02-website-footer-social.png)

---

## 2. How Customers Book Online (Twin Axle Caravan & Postcode Lookup)

Customers follow a simple step-by-step booking wizard — no account required:

1. **Choose Service:** Includes **Motorhome Habitation Check**, **Caravan Servicing**, **Twin Axle Caravan Servicing**, Gas, Electrical, Water & Damp, and Repairs.
2. **Enter Postcode & Address:** Customers click **Find address** to validate their UK postcode via `postcodes.io` (fills Town/City automatically) and, once your **Ideal Postcodes** key is saved in Admin Settings, choose their exact house & street from a dropdown.
3. **Pick Date & Time Slot**, enter vehicle & contact details, and pay securely via Stripe.

![Booking Wizard Service Selection](docs/images/03-booking-services.png)

![Booking Wizard UK Postcode Address Finder](docs/images/04-booking-postcode-lookup.png)

---

## 3. Logging Into the Admin Dashboard & Adding More Admins

1. Go to `https://admin.mcsnetwork.co.uk/admin/login` and sign in with your Admin email and password.
2. The dashboard works on both desktop and mobile phones (use the menu button in the top-left on mobile), and supports **Dark Mode / Light Mode** via the toggle in the top bar.

![Super Admin Dashboard Overview](docs/images/05-admin-overview.png)

### Creating Additional Admin or Head Engineer Logins
1. In the left menu, click **Admin Users**.
2. Fill in **Full Name**, **Email Address**, **Role** (**Super Admin** = full access, **Admin** = standard admin), and **Password** (min 8 characters).
3. Click **Create Admin** — they can log in right away.
4. Click **Deactivate** or **Delete** anytime (the system prevents accidentally deleting or deactivating your own account).

![Admin Users Management Screen](docs/images/13-admin-users.png)

---

## 4. Editing All Website Text, Images & Legal Pages (CMS)

Almost every heading, paragraph, button label, image, and legal page on `mcsnetwork.co.uk` can be edited in seconds:

1. Click **Content** in the left menu.
2. Click **Edit** next to the page you want to update:
   - **Landing Page (Homepage):** Hero headline, tagline (*"Launching across Scotland, coming soon UK-wide"*), selling points (*"You get a video of your whole service"*), and Feature Strip.
   - **Global Layout:** Header logo, Footer description, address, and coverage wording.
   - **About Us / Services / Engineer Training / Contact / Booking Wizard:** Edit any section text or image.
   - **Terms & Services** and **Privacy Policy:** Paste your solicitor-approved legal copy (company name, Scottish company number, ICO registration, cancellation & refund policy).
3. Click **Save Changes** — your live website updates automatically within seconds.

![Admin Website Content CMS Pages List](docs/images/06-admin-content-cms.png)

---

## 5. Managing Services & Prices (Including Twin Axle Caravan Servicing)

1. Click **Services** in the left menu.
2. On any service card (including **Caravan Servicing** and **Twin Axle Caravan Servicing**), you can update:
   - **Subtitle, Short Description, Full Description & Bullet Points**
   - **Price From (£)** or tick **Price is TBC**
   - **Duration (minutes)** and **Service Image**
   - **Active checkbox:** Untick to hide a service from the website & booking wizard; tick to show it again.
3. Click **Save** — updates appear immediately on the Homepage, Services page, and Booking Wizard.

![Admin Services and Pricing Management](docs/images/07-admin-services.png)

---

## 6. Settings Guide (Company Info, Emails, Social Links, Postcodes & Stripe)

Click **Settings** in the left menu. It has 4 tabs:

### Tab 1: General & Economics
Everything here is your single source of truth — **every automated email** automatically pulls your logo, phone number (`0330 127 6009`), company name, email, and **"Registered in Scotland"** legal footer straight from this page:

- **Company Name, Registration Number, Registered Country (`Scotland`), Registered Address, Email Footer Tagline & Email Logo URL** *(leave Logo URL blank to automatically use your official `/logo.png`)*.
- **Facebook Page URL & Instagram URL:** Controls the Facebook & Instagram icons in your website footer.
- **UK Postcode Address-List API Key (Ideal Postcodes):**
  1. Sign up at `https://ideal-postcodes.co.uk`.
  2. Copy your API Key (starts with `ak_...`).
  3. Paste it into **UK Postcode Address-List API Key (Ideal Postcodes)** and click **Save**.
  4. The booking page **Find address** button immediately starts showing the full UK house & street dropdown.
- **Uncovered Postcode Behaviour (Coverage Gate):**
  - Choose **Strict engineer radius only** during your Scotland launch so customers outside active engineers' radii (e.g. Bristol) cannot complete a paid booking.
  - Switch to **Allow nationwide dispatch fallback** when you expand UK-wide.
- **Admin Notification Email:** Where Contact Form inquiries and Engineer Job-Declined alerts are emailed (e.g. `info@mcsnetwork.co.uk`).

![Admin Settings General Tab](docs/images/08-admin-settings-general.png)

### Tab 2: Mail & SMTP Relay
- Use **Send Test Email** anytime to verify your logo, `0330 127 6009` phone number, and Scottish registration footer look right in your inbox.

### Tab 3: Stripe Payment Gateway
- Switch smoothly between **Test Mode** and **Live Mode** using your Live Stripe keys (`pk_live_...`, `sk_live_...`, `whsec_...`), and click **Test Stripe Connection** to confirm.

![Admin Settings Stripe Payment Gateway](docs/images/09-admin-settings-stripe.png)

### Tab 4: Admin Password
- Change your own Super Admin login password anytime.

---

## 7. Managing Jobs, Watching Videos & Head Engineer Verification

1. Click **Jobs** in the left menu.
2. Use the filter tabs at the top — including **Awaiting Verification** — to find jobs needing Head Engineer review.

![Admin Jobs List with Awaiting Verification Filter](docs/images/10-admin-jobs-list.png)

3. Open any job to access:
   - **Job Verification Panel (Top of Page):** Click **Approve** to sign off the job, or type a reason and click **Reject** to send it back to the engineer.
   - **On-Site Photo & Video Evidence:** Watch engineer videos directly inside the built-in video player or click **Open ↗** to view full-screen in a new tab. Click any photo to view full-size.
   - **Download PDF:** Download the official certified PDF inspection & damp survey report.
   - **Email Report to Customer:** Send the PDF directly to the customer (the popup closes automatically after sending, shows a green confirmation banner, and records the exact sent timestamp).

![Admin Job Detail Verification, PDF and Media](docs/images/11-admin-job-detail-verification.png)

---

## 8. Managing Engineers, Postcode Matching & QR Codes

1. Click **Engineers** in the left menu and select any engineer.
2. **Coverage Area & Base Location (Postcode Matching):**
   - Edit **Base Postcode**, **Service Area Label**, and **Radius (Miles)** and click **Save Location**.
   - The system automatically updates their map coordinates via `postcodes.io` so customer bookings within their radius match immediately.
3. **Engineer QR Codes (Permanent — Never Expire):**
   - On the right-hand card, click **Download QR Code PNG** (ready for flyers, vans, or business cards).
   - Every time you approve a future engineer application, their unique booking link (`/book/engineer-name`) and QR code are created **automatically** and **never expire**.
   - When a customer scans an engineer's QR code, the booking calendar scopes to **that engineer's diary** and automatically assigns the paid job to them.

![Admin Engineer Detail Location Editor and QR Code Download](docs/images/12-admin-engineer-location-qr.png)

---

## 9. News, Inquiries, Applications, Payouts & Reviews

- **News (`Admin → News`):** Delete demo articles (*"South West expansion"*, *"Day in the Life"*) or publish real news articles anytime.
- **Inquiries (`Admin → Inquiries`):** View all Contact page messages. Every inquiry is also emailed immediately to your **Admin Notification Email** with **Reply-To** set to the customer — just click Reply in your email inbox.
- **Applications (`Admin → Applications`):** Approve new engineers (automatically creates their account, map coordinates, QR code, and welcome email) or Reject them.
- **Payouts (`Admin → Payouts`):** Approve or reject engineer withdrawal requests.
- **Reviews (`Admin → Reviews`):** Publish, hide, or delete verified customer testimonials.

![Admin News Articles Management](docs/images/14-admin-news.png)

---

## 10. Automated Emails Cheat Sheet

| What Happened | Who Gets Emailed Automatically |
|---|---|
| Customer submits **Contact form** | **Admin Notification Email** *(Reply-To set to customer)* |
| Customer pays for a **Booking** | **Customer** (Confirmation) + **Matched Engineer** (Job Assigned) |
| Admin manually assigns an Engineer | **Customer** (Engineer Assigned) + **Engineer** (Job Assigned) |
| Engineer **Accepts** a job | **Customer** (Engineer Accepted) |
| Engineer **Declines** a job | **Admin Notification Email** *(with decline reason & job link)* |
| Admin emails **Inspection Report** | **Customer** *(Certified PDF Certificate attached)* |
| Engineer applies / approved / rejected | **Applicant / New Engineer** |
| Admin approves **Payout** | **Engineer** *(Payout receipt)* |

---

## 11. Go-Live Launch Checklist

- [ ] **Admin → Settings → General:** Enter Scottish Company Registration Number & Registered Address, confirm phone (`0330 127 6009`), Admin Notification Email (`info@mcsnetwork.co.uk`), Facebook & Instagram URLs, Ideal Postcodes API key (`ak_...`), and set **Uncovered Postcode Behaviour** to **Strict engineer radius only**.
- [ ] **Admin → Settings → Mail:** Click **Send Test Email** to confirm logo, phone, and Scottish footer.
- [ ] **Admin → Settings → Stripe:** Switch from **Test** to **Live**, enter live keys, and click **Test Stripe Connection**.
- [ ] **Admin → Content:** Replace placeholder text on **Terms & Services** and **Privacy Policy** with solicitor-approved copy.
- [ ] **Admin → News:** Delete any demo articles.
- [ ] **Admin → Services:** Confirm final prices for Motorhome Habitation Check, Caravan Servicing, and Twin Axle Caravan Servicing.
- [ ] **Admin → Engineers:** Verify each active engineer's Base Postcode & Radius and download their QR Code PNGs.
