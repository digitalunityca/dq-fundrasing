# Design brief: DQ Gâteaux fundraising, public site

Please design the public website of a cake fundraising platform. The site already works; this brief describes what exists today so the design fits the real pages, data and rules. Redesign freely within those rules.

## 1. The product

**DQ Gâteaux** is a bakery in Quebec. It runs fundraising campaigns for **organizations** (schools, sports clubs, scout troupes, choirs, daycares…). During a campaign, family and friends order cakes online through the organization's campaign page, pay by card, then pick the cakes up at a DQ store on a day they choose. The organization earns a percentage of every sale.

Who is involved:

| Who | Role on the public site |
|---|---|
| **Buyers** (parents, grandparents, neighbours, coworkers) | The audience. They arrive from a link shared by the organization or a participant, pick who they support, add cakes, pay. |
| **Organization** | Its name and logo brand each campaign page. It never logs in here. |
| **Participants** (e.g. a student, a player) | Optional list of people selling for the campaign. The buyer picks one so the sale is credited to them. Shown as first name + last initial only ("Léa M."). |
| **DQ store** | Where the cakes are picked up. Its address, hours, phone and map link appear on campaign pages, at checkout and on the confirmation. |

There are **no buyer accounts**: guest checkout only, email confirmation, one order per payment.

## 2. Audience and context

- Mostly **parents on their phones**, opening a link from a school email, a text or Facebook. Design **mobile-first** (375 px), then tablet and desktop.
- **French first** (Quebec French), English available on every page with a language switch.
- Many are buying to help, not because they browse cakes for fun. The path from link to paid order must feel short, warm and trustworthy.
- Wide age range and mixed tech comfort: big tap targets (at least 44 px), clear labels, no hidden gestures.

## 3. Brand and current visual tokens

These are the tokens in `resources/css/app.css` today (shared with the admin). Keep navy and orange as the core identity; you may propose refinements, an extended palette and a warmer, more "bakery" feel.

| Token | Value | Used for |
|---|---|---|
| navy / ink | `#1E1E2C` | Header background, main text, selected states, secondary buttons |
| orange | `#F29F67` | Primary buttons ("Encourager", "Ajouter", "Payer"), cart badge, accents |
| orange-light | `#F6B98F` | Primary button hover |
| orange-deep | `#C8662A` | Text accents, links, prices, step numbers (accessible on white) |
| muted | `#6B6B7B` | Secondary text |
| line | `#E6E6EC` | Borders, dividers |
| surface | `#F4F5F7` | Page background (cards are white on it) |
| success | Tailwind emerald | "✓ Léa M." chosen participant, paid confirmation |
| warning | Tailwind amber | "Your cart holds another campaign" alert |

- Font: **Plus Jakarta Sans** (400 to 700). Open to a pairing (e.g. a display face for headings) if it stays legible and loads fast.
- Shapes today: very rounded cards (24 px), 12 px buttons and inputs, pill chips. No shadows on cards (white on light grey).
- Name shown in the header on non-campaign pages: "DQ Fundraising" (app name). A real DQ Gâteaux logo will be supplied; design a spot for it.
- Note that orange text on white fails contrast, so orange is a fill colour; text accents use orange-deep.

**Inspiration:** [monsieurrafael.com/fr](https://monsieurrafael.com/fr/), a premium pastry shop. Take the appetite, the generous product photography and the calm, upscale feel. But keep in mind our buyers are supporting a cause and want to finish fast: less luxury boutique, more warm, local and efficient.

## 4. URL structure

French at the root, English under `/en`, each language with its own words. Every page has a counterpart in the other language and the switch keeps you on the same page.

| Page | French | English |
|---|---|---|
| Home | `/` | `/en` |
| Campaign | `/campagne/{slug}` | `/en/campaign/{slug}` |
| Checkout | `/campagne/{slug}/commande` | `/en/campaign/{slug}/checkout` |
| Confirmation | `/campagne/{slug}/commande/{order}` | `/en/campaign/{slug}/checkout/{order}` |
| Content page (e.g. sales policy) | `/{slug-fr}` | `/en/{slug-en}` |

The campaign slug is usually the organization name, e.g. `/campagne/ecole-saint-joseph`.

## 5. Content model (what the design must hold)

- **Organization:** name (can be long: "École primaire Notre-Dame-des-Neiges"), logo (any shape, often a low-quality school crest; may be missing, then we show the first letter).
- **Campaign:** internal name (e.g. "Noël 2026"), optional campaign logo that overrides the organization's, a welcome message in FR and EN (a few lines of plain text, optional), sale dates (start, end), pickup dates (start, end), the store.
- **Products**, grouped in **categories** (e.g. "Bûches de Noël", "Gâteaux glacés", "Petits gâteaux"), each category with an optional short description.
  - **Design** (one cake model): name, short description (often 1 or 2 lines), photo (square-ish, product on white; some have no photo yet and need a tasteful placeholder).
  - **Sizes** per category, each with a name ("6 pouces", "8 pouces"), optional servings ("8 à 10 portions") and a price (one global price per size, e.g. 34,99 $). A design has 1 to 4 sizes.
  - **Flavours** (optional per design): e.g. "Vanille", "Chocolat", "Moka". When a design has flavours, choosing one is required.
- **Store:** name, full address, map link, phone, email, opening hours (multi-line text), pickup instructions (multi-line text). FR and EN.
- **Content pages:** title and rich text (headings, lists, links, quotes) written in the admin, e.g. the sales policy. Listed in the footer.
- Prices in CAD with Quebec formatting (`34,99 $` in FR, `$34.99` in EN). Taxes (GST/QST) are added at checkout.

## 6. Pages and their states

### 6.1 Global frame

- **Sticky header** (navy today):
  - On a campaign page: organization logo + organization name (+ campaign name on desktop), linking back to home ("Toutes les campagnes").
  - Elsewhere: site name/logo.
  - Right side: language switch (FR/EN; short code on phones, full word on desktop) and the **cart button** (orange pill): cart icon, item count and total once the cart has items ("3 · 104,97 $").
  - On non-campaign pages (home, content pages) the cart button still shows if the buyer has a cart in progress. Which campaign it belongs to appears **only on hover/keyboard focus** as a small tooltip ("Panier pour École Saint-Joseph · Noël 2026"). Do not print the campaign name in the header itself.
- **Footer:**
  - On campaign pages: store block (name, address, "Itinéraire" link), contact (phone, email), opening hours.
  - On every page: "Toutes les ventes sont finales." and the footer links to content pages.
- `noindex` everywhere: no SEO or marketing sections needed.

### 6.2 Home: campaigns on now (`/`)

- Intro: "Campagnes de financement" + "Choisissez une campagne à encourager. Chaque gâteau commandé aide l'organisme à atteindre son objectif."
- Grid of **campaign cards** (1 column on phones, 2 on tablets, 3 on desktop), only campaigns currently selling, soonest ending first. Each card: logo (or initial), campaign name, organization name, "Se termine le 14 décembre", button **"Encourager"**.
- **Empty state:** "Aucune campagne en cours pour l'instant" + "Revenez bientôt, ou utilisez le lien envoyé par votre organisme."
- Expect 0 to ~20 campaigns at once.

### 6.3 Campaign page (`/campagne/{slug}`), the main page

Top **intro block**: logo, campaign name as an eyebrow, organization name as the title, welcome message, and two info chips: "Commandes du 1er au 14 décembre" and "Ramassage du 18 au 23 décembre chez DQ Laval".

Then, while the campaign is **selling**:

1. **Category jump links** (horizontal scrollable chips on phones) when there are 2 or more categories.
2. **Step 1: "Qui encouragez-vous ?"** Only when the campaign has participants.
   - A search field ("Chercher un nom") filtering a list of names (accent-insensitive). Can be 5 or 300 names.
   - The first option is always **"Pour l'organisation (général)"**, styled slightly apart, always visible.
   - Once chosen it collapses to a green pill "✓ Léa M." with a "Changer" link. The choice is remembered.
   - No match: "Aucun participant à ce nom. Vous pouvez choisir l'organisation en général."
   - This step is not blocking for browsing, but is required before payment (asked again in checkout if skipped).
3. **Product sections**, one per category: title (with an accent bar today), optional description, then a grid of **product cards, 4 per row on desktop** (2 on tablet, 1 on phones; a 2-column phone layout is open for discussion if cards stay usable). Each card:
   - Photo (or placeholder with a cake icon and the name), and a "2 dans le panier" badge when already in the cart.
   - Name, price (a range "29,99 $ – 44,99 $" until a size is picked, then the exact price), description clamped to 2 lines.
   - Size chips (name + price), servings line for the selected size.
   - Flavour chips when the design has flavours.
   - Quantity stepper (− 1 +) and the **"Ajouter · 34,99 $"** button that shows the running amount; turns into "Ajouté ✓" for a moment.
   - Inline errors when adding without a size ("Choisissez d'abord un format.") or flavour.
4. A **"Commander · 104,97 $"** button at the bottom once the cart has items (plus the header cart). Consider a sticky bottom bar on phones.

**State: cart belongs to another campaign** (one campaign per cart). An amber alert at the top: "Votre panier contient des produits d'une autre campagne. Une commande encourage une seule campagne. Terminez votre commande pour {organisation · campagne}, ou videz ce panier pour magasiner ici." Buttons "Terminer cette commande" and "Vider ce panier" (with confirm). Add buttons are disabled meanwhile.

**State: not started yet.** Same intro, then a friendly panel "Les ventes ouvrent le 1er décembre" + "Revenez à ce moment pour commander vos gâteaux. Merci d'encourager l'organisme !", then **"Campagnes en cours"**: the cards of other campaigns selling now (same card as home).

**State: ended.** Same intro, then "Campagne terminée" + "Les commandes ne sont plus acceptées pour cette campagne." + the pickup period and store reminder (buyers who already ordered come back to check it) + thanks, then **"Campagnes en cours"**.

Never an error page for a published campaign. Drafts and unknown slugs are a 404.

### 6.4 Checkout (`/campagne/{slug}/commande`)

A 3-step single page with a stepper ("Jour de ramassage", "Vos coordonnées", "Paiement"); completed steps fold to a one-line summary with "Modifier". "← Continuer mes achats" back link.

1. **Jour de ramassage** (required): "Chez DQ Laval, 123 boul. X, pendant les heures d'ouverture." Grid of day buttons (e.g. "Jeudi 18 décembre"), 3 to 10 days.
2. **Vos coordonnées**: first name, last name, email, phone (masked "(514) 555-0123"), all required, inline validation. "Nous envoyons la confirmation par courriel. Vos coordonnées servent uniquement à cette commande." If the participant wasn't chosen on the campaign page, a select "Qui encouragez-vous ?" appears here. Then a **Cloudflare Turnstile** check (a small widget ~300×65 px; on desktop it sits under the order summary, on phones above the button) and "Continuer vers le paiement".
3. **Paiement**: the **Stripe Payment Element** (tabs: card, Apple Pay, Google Pay, Link), already themed with our navy/orange, 12 px radius and Plus Jakarta Sans. "Paiement sécurisé par Stripe : carte, Apple Pay ou Google Pay." Loading state, inline payment error, and a full-width **"Payer 104,97 $"** button.

**Order summary** ("Votre commande · Pour École Saint-Joseph"): lines with name, size · flavour, line total, quantity stepper and "Retirer" (locked once at payment), subtotal, taxes, total. On desktop it is a sticky right column; on phones it is a sticky bar folded to "Votre commande · 3 articles · 104,97 $" that expands.

Always visible near the pay action: lock icon "Paiement sécurisé par Stripe" and **"Toutes les ventes sont finales. Aucun remboursement ni changement après le paiement."** with a link to the policy page.

**Empty cart state:** "Votre panier est vide. Choisissez un gâteau pour commencer." + "Voir les gâteaux".

### 6.5 Confirmation (`…/commande/{order}`)

- **Paid:** check icon, "Merci, Marie !", "Votre commande est confirmée. Une confirmation a été envoyée à marie@exemple.com."
- **Pending** (rare, the page refreshes itself every few seconds): spinner, "Paiement en attente".
- Detail block: order number (monospace, e.g. `DQ-7K3M9`), pickup day ("Jeudi 18 décembre 2026"), where (store + address), opening hours, participant supported ("Léa M. · École Saint-Joseph").
- Pickup instructions text, item lines, subtotal/taxes/total, "Toutes les ventes sont finales." This page is bookmarked and reopened at pickup: it should read well as a "ticket" on a phone at the counter.

### 6.6 Confirmation email

Sent when paid, in the buyer's language, Laravel Markdown mail today: "Merci, Marie !", "Votre commande pour la campagne École Saint-Joseph est payée et confirmée.", order number, pickup day, store and hours, participant, items table, pickup instructions, button "Voir ma commande", final-sale notice, store contact. Please propose a branded email template (header with logo, navy/orange, mobile-friendly, works in Gmail/Outlook/Apple Mail).

### 6.7 Content page (e.g. "Politique de vente")

Back link "← Toutes les campagnes", title, rich text (h2, h3, paragraphs, lists, links, quotes) in a readable column (~65 characters).

### 6.8 Errors (404, 500)

Shown in **both languages at once** since the language may be unknown: code, French title and message, divider, English title and message, button "Retour à l'accueil · Back to home". 404 copy: "Cette page n'existe pas ou la campagne n'est plus en ligne. Vérifiez l'adresse du lien reçu." Minimal header with the DQ mark.

## 7. Rules that affect the UI

- **One campaign per cart.** Shopping a second campaign is blocked until the first cart is paid or emptied (see 6.3).
- **Cart on non-campaign pages:** the header cart stays visible and links to that campaign's checkout; the campaign name appears only on hover/focus.
- **Public names:** participants appear as first name + last initial ("Léa M."), never full names.
- **"Pour l'organisation (général)"** is always the first participant choice.
- **No accounts, guest checkout,** email + phone only for the order.
- **All sales are final:** no refunds or changes; this must be visible before paying and on the confirmation, without feeling hostile.
- **Pickup only** at the campaign's store, on a day chosen within the pickup period. No delivery, no shipping fields.
- Campaign states: selling, not started, ended (pickup period), each with its own page (6.3).
- Quantities have no stock limits.

## 8. Technical constraints

- Built with **Laravel Blade + Livewire 4 + Alpine.js + Tailwind CSS v4** (tokens in `@theme`). No React; design with components that map to Blade partials and Tailwind utilities.
- **Mobile-first**, max content width ~1150 px (`max-w-6xl`).
- **Accessible (WCAG 2.2 AA):** contrast, visible focus rings (orange today), 44 px targets, labels on every field, errors linked to fields, radio groups for sizes/flavours/days, `aria-current` on the stepper, reduced motion respected.
- Stripe Payment Element and Turnstile are third-party iframes: only their surroundings and the Stripe appearance variables (colors, radius, font, spacing) can be styled.
- Product photos are uploaded by the bakery, of uneven quality, mostly on white. The design must look good with them and with no photo.
- Light mode only for now.
- Fast on mid-range phones: few fonts, no heavy animation.

## 9. Deliverables I'd like from Claude Design

1. **Visual direction**: 2 or 3 moodboard directions in one page each (colour, type, photo treatment, shapes), with a recommendation.
2. **Design tokens** for the chosen direction: colours (with contrast checks), type scale, spacing, radii, shadows, ready to paste into Tailwind v4 `@theme`.
3. **Component sheet**: header (campaign / non-campaign, cart empty / filled / tooltip), language switch, buttons (primary, secondary, ghost, disabled, loading), chips (size, flavour, category, participant), quantity stepper, product card (all states: no photo, in cart, size picked, error, added), campaign card, participant picker (open, searching, no match, chosen), alerts (info, warning, error, success), stepper, order summary (desktop column, phone folded/expanded), form fields (default, focus, error), footer.
4. **Page mockups, phone (375 px) and desktop (1280 px)**, in French:
   - Home (with campaigns, and empty)
   - Campaign page selling (participant step open, then chosen; a long category of products)
   - Campaign page: cart holds another campaign
   - Campaign page: not started, and ended (with "Campagnes en cours")
   - Checkout steps 1, 2, 3 and empty cart
   - Confirmation paid and pending
   - Content page, 404/500
   - Confirmation email
5. **Stripe appearance settings** matching the design (`variables` and `rules`).
6. Short **implementation notes**: how each component maps to Tailwind classes, and anything that changes the current HTML structure.
