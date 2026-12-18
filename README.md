# Home Intro and Reorder Board for PrestaShop 8 & 9

**The opening of the home page: a clear heading for visitors, and for a logged-in customer a greeting with the last order and its products as product cards, ready to add to the cart again.**

> **Meta description (148 chars):** PrestaShop home page opening: main heading for visitors, last order as product cards with its quantities for customers, one-click reorder. Free, MIT.

---

## Why it matters for your store

A visitor needs one sentence that says what the shop sells and to whom, and one obvious next step.
A returning business customer needs something else: by when to order, when the goods arrive and how to
repeat last week's order without searching the catalogue again.

- **For visitors** – the page's main heading, a short lead and two buttons
- **For customers** – the last order as the theme's product cards at today's prices, with the quantity of that order in each card
- **Reorder in one click** – one button adds every available product of the order, each card also adds on its own

## What the module does

The module adds a block to `displayHome` for visitors and to `displayContentWrapperTop` of the home page for logged-in customers, with its settings on the module configuration page.

### Key features

- **Main heading** – the visitor's title, or the customer's greeting, is the `h1` of the home page; visitors get it in `displayHome` (after the slider when the module follows it), logged-in customers above the home page content in `displayContentWrapperTop`, so above the slider
- **Product cards** – the products of the last order (not cancelled, not failed) are rendered with the theme's `catalog/_partials/miniatures/product.tpl`; each presented product carries `m4p_reorder` (quantity of that order, price at that order when it changed, substitute when unavailable) for themes that show it
- **Price and stock check** – products whose price changed since the last order and products no longer available are named in the lead, with substitutes from the same category or the related products
- **Add available** – every available product of the order goes to the cart through the shop's own cart controller, one after another; a shown card gives the quantity typed in it, the rest the quantity of the order
- **Link to the order** – the order reference and date lead to the order page, which also lists products beyond the cards
- **First order** – a customer without orders sees where to start: a catalogue button and chosen categories
- **Account manager** – with `m4p_customermanager` (2.1.0+) the customer's manager is shown with an e-mail link; a switch hides it
- **Delivery and cut-off** – optional: the delivery day and the time left to order, from the "Delivery" section of `m4p_core` (14:00 and Monday to Friday without it); off by default
- **Quick order** – a button to any address, by default the cart page with adding products from a file (`m4p_addtocartfromfile`) and by EAN code (`m4p_addbyean`, at its field when it has a license key); off by default, a switch shows it
- **Everything in the back office** – texts of every button and heading per language, the product features shown as packaging and unit, the number and source of substitutes
- **Light** – the script loads only for logged-in customers on the home page

### No last order, missing modules, uninstalling

A customer without an order sees the greeting and the "No orders yet" block with the catalogue and category
buttons. Without `m4p_core` the cut-off is 14:00, Monday to Friday; without `m4p_customermanager` the account manager
is left out. An empty visitor title hides the section for visitors. Uninstalling deletes the module settings in
every shop.

## Compatibility

| | |
|---|---|
| PrestaShop | 8.0 – 9.x |
| PHP | 7.4+ |
| Requirements | none; `m4p_core`, `m4p_customermanager` and `m4p_addbyean` are optional |
| Multistore | Settings are saved in the shop context of the back office; the last order is taken from the current shop |
| Themes | A template and a base layout ship in the module; style the `.m4p-intro__*` and `.m4p-reorder__*` classes to match the theme. The products are drawn with the theme's `catalog/_partials/miniatures/product.tpl`; the quantity of the last order, the price then and the substitute (`m4p_reorder`) appear in the card when the theme's template shows them, and "Add available" takes the card's `qty` field when it has one. Icons come from the theme's `_partials/icon.tpl` when it exists (`receipt`, `contact-round`, `zap`, `package`, `message-circle-more`, `shopping-cart`), otherwise from the module |

The module performs no core overrides and adds no database tables; its settings are rows in
`configuration` named `M4P_HI_*`.

## Installation

1. Upload and install the module from **Modules → Module Manager**.
2. Open **Configure**, fill in the visitor title and lead and the texts of the logged-in view.
3. Set the order cut-off and delivery days in **M4P → Shared settings → Delivery** (`m4p_core`).
4. In **Design → Positions → displayHome** place the module right after the slider; the logged-in view stands above it on its own.

## Configuration options

The page opens with the module state: whether visitors see the heading, the number of product cards and substitutes,
and the order cut-off from `m4p_core`. The settings are on three tabs; one **Save changes** bar saves all of them.

| Tab | Card | Fields |
|---|---|---|
| **Visitors** | Heading for visitors | Title (empty: the section is not shown to visitors), text under it, two buttons with label and address – per language; `{cutoff}` becomes the order cut-off. |
| | Consumer view | The same texts for the consumer view of the `m4p_core` sales model; an empty field takes the text above. |
| **Logged-in customers** | Greeting | Greeting (`{delivery}`, `{cutoff}`), text under it, quick order button with its address. |
| | Last order list | Heading, add-to-cart button. |
| | Customer without orders | Text under the greeting, heading, text, main button with its address (empty: the top category), category buttons chosen from the top-level categories. |
| **Behaviour** | Greeting | Switches for the delivery day and the time left to order, the quick order button and the account manager. |
| | Last order list | Product cards (1–12, 4 by default), features shown as packaging and unit, number of substitutes (0 turns them off) and their source: the same main category or the related products. |

## Frequently asked questions

**Which order is offered for reordering?**
The newest order of the customer in the current shop that was not cancelled and did not fail.

**What happens to products that were removed or are out of stock?**
A removed product is only named in the lead. A product out of stock keeps its card, marked by the theme, with a link to a substitute when the theme shows `m4p_reorder.substitute`; it is not added to the cart.

**Does it add a database table?**
No. Uninstalling deletes the module settings in every shop.

---

**Keywords:** PrestaShop reorder, B2B repeat order, order cut-off countdown, delivery day, PrestaShop home page module

## License

MIT – see [LICENSE](LICENSE). Free to use commercially, fork and modify; keep the copyright notice.

## Contributing

Bug reports and pull requests are welcome – see [CONTRIBUTING.md](CONTRIBUTING.md). For security
issues, follow [SECURITY.md](SECURITY.md) instead of opening a public issue.

---

Built by [Nice Code](https://nice-code.com/pl/produkty/sklep-b2b-prestashop) – we build and maintain PrestaShop stores.

© Nice Code sp. z o.o. (Modules4Presta) – released under the MIT license.
