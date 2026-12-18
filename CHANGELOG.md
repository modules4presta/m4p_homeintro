# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[semantic versioning](https://semver.org/).

## [1.4.0] - 2026-12-15

### Changed

- New settings page: module header with state tiles, Visitors, Logged-in customers and Behaviour tabs, and a save bar
  that counts changed fields. The category buttons of a customer without orders are chosen with checkboxes.

## [1.3.0] - 2026-12-10

### Added

- A fresh install fills in the heading, lead and buttons for both views of the shop and the greeting of signed-in
  customers, in Polish and English; a shop that already has a heading keeps its texts.

## [1.2.0] - 2026-11-26

### Changed
- The products of the last order are shown with the theme's product card (`catalog/_partials/miniatures/product.tpl`).
  Each presented product carries `m4p_reorder`: the quantity of that order, the price at that order when it changed
  and a substitute when the product is unavailable.
- "Product cards" (1–12, default 4) sets how many cards are shown; the upgrade sets 4 where the setting kept its
  default of 8.
- One button adds every available product of the order; a shown card gives the quantity typed in it.
- Logged-in customers see the module in `displayContentWrapperTop` of the home page, above the home page content and
  the slider; visitors see the heading in `displayHome`. The greeting defaults to "Good morning" and stands beside
  links to the last order and the account manager.
- The delivery day, the time left to order and the last order value are behind a switch, off by default.
- The order date follows the date format of the shop language.

### Added
- A state for customers without orders: heading, text, a catalogue button and category buttons, with the account manager.
- Link to the order page next to the heading when the order has more products than cards.

### Removed
- The reorder button of the greeting and its label setting; the list is right under the greeting.

## [1.1.1] - 2026-11-25

### Changed
- The quick order button with an empty address opens the import from a file in the cart (`m4p_addtocartfromfile`,
  `#m4p-quick-order`) when that module is on; otherwise the field for EAN codes or the cart.

## [1.1.0] - 2026-11-19

### Added
- Visitor texts of the consumer view (sales model of `m4p_core`): title, text and both buttons; an empty field takes the company text.
- Back-office fields for the texts of the reorder button, the quick order button, the heading and the
  add-to-cart button of the last order list, per language.
- Switches for the quick order button (off by default) and the account manager.
- Quick order button address; by default the cart page with adding products from a file and by EAN code.
- Product features shown as packaging under the name and as unit under the price, chosen from the
  shop's features.
- Number of substitutes (0 turns them off) and their source: the main category or the related
  products of the missing product.

### Changed
- The order cut-off and the delivery days come from the "Delivery" section of `m4p_core`
  (M4P > Shared settings), one value for every module that shows them; without `m4p_core` the module uses
  14:00 and Monday to Friday. The upgrade moves the values set so far there.
- The visitor title and the text under it replace {cutoff} with the order cut-off.
- Icons come from the theme's SVG sprite (`_partials/icon.tpl`) when the theme has one; otherwise the module draws its own.
- The account manager comes from the `m4p_customermanager` API (`getManagerForCustomer()`), with its contact
  e-mail and photo; without a photo the icon `contact-round` stands next to the name.
- The quantity field of the last order list reads the theme's `--control-h-sm`, `--border` and `--r-sm`.
- The status of the last order list is a message block with an icon: adding (info), added (success),
  partly added (warning) and not added (error), with the cart link under the text; it takes the theme's
  `m4p-msg` component and falls back to its own tinted block.

## [1.0.0] - 2026-11-19

### Added
- Home page opening on `displayHome`. Visitors see the page's main heading, a lead and two buttons
  (registration and login by default). Texts per language.
- Logged-in customers see a greeting with the delivery day and the order cut-off, the company, the time
  left to order (updated every half minute), the total of the last order and, with `m4p_customermanager`,
  their account manager.
- The lead says in one sentence which products of the last order changed price and which are out of the
  offer, with links, and names up to two substitutes from the same category. Combinations show as
  "Name (colour: black)".
- Reorder board "As last time": the lines of the last order at today's prices, quantities to change, live
  line values and one button that adds everything to the cart. Long orders open under "Show all".
- "Quick order" button when `m4pquickorder` is enabled.
- Order cut-off, delivery days and the number of listed products set in the back office.
- English and Polish catalogues.
