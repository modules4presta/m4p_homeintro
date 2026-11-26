{**
 * m4p_homeintro
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}
{* "A", "A and B", "A, B and C", "A, B, C and 2 more" *}
{function name=m4pIntroNames items=[]}{strip}
  {if $items|count > 3}{$shown = 3}{else}{$shown = $items|count}{/if}
  {foreach from=$items item=item name=names}
    {if $smarty.foreach.names.index < $shown}
      {if !$smarty.foreach.names.first}
        {if $smarty.foreach.names.index == $shown - 1 && $items|count <= 3}&#32;{l s='and' d='Modules.M4phomeintro.Shop'}&#32;{else},&#32;{/if}
      {/if}
      {if $item.url}<a href="{$item.url|escape:'html':'UTF-8'}">{$item.name|escape:'html':'UTF-8'}</a>{else}{$item.name|escape:'html':'UTF-8'}{/if}
    {/if}
  {/foreach}
  {if $items|count > 3}&#32;{l s='and %count% more' sprintf=['%count%' => $items|count - 3] d='Modules.M4phomeintro.Shop'}{/if}
{/strip}{/function}
{if $m4pIntro.logged}<div class="m4p-home-customer">{/if}
<section class="m4p-intro{if $m4pIntro.logged} m4p-intro--customer{/if}" aria-labelledby="m4p-intro-title">
  <div class="m4p-intro__ed">
    <h1 class="m4p-intro__title" id="m4p-intro-title">{$m4pIntro.title|escape:'html':'UTF-8'}</h1>
    {if $m4pIntro.logged && ($m4pIntro.changed || $m4pIntro.unavailable)}
      {capture assign=unavailableVerb}{if $m4pIntro.unavailable|count > 1}{l s='are out of the offer' d='Modules.M4phomeintro.Shop'}{else}{l s='is out of the offer' d='Modules.M4phomeintro.Shop'}{/if}{/capture}
      <p class="m4p-intro__lead">
        {if $m4pIntro.changed}
          {if $m4pIntro.changed|count > 1}
            {l s='Since order %reference% the prices have changed:' sprintf=['%reference%' => $m4pIntro.order.reference] d='Modules.M4phomeintro.Shop'}
          {else}
            {l s='Since order %reference% the price has changed:' sprintf=['%reference%' => $m4pIntro.order.reference] d='Modules.M4phomeintro.Shop'}
          {/if}
          {m4pIntroNames items=$m4pIntro.changed}{if $m4pIntro.unavailable}{l s=', while' d='Modules.M4phomeintro.Shop'} {m4pIntroNames items=$m4pIntro.unavailable} {$unavailableVerb}{/if}.
        {else}
          {l s='Since order %reference%' sprintf=['%reference%' => $m4pIntro.order.reference] d='Modules.M4phomeintro.Shop'}
          {m4pIntroNames items=$m4pIntro.unavailable} {$unavailableVerb}.
        {/if}
        {if $m4pIntro.substitutes}
          {if $m4pIntro.substitutes|count > 1}{l s='Substitutes:' d='Modules.M4phomeintro.Shop'}{else}{l s='Substitute:' d='Modules.M4phomeintro.Shop'}{/if}
          {m4pIntroNames items=$m4pIntro.substitutes}.
        {/if}
      </p>
    {elseif $m4pIntro.lead}
      <p class="m4p-intro__lead">{$m4pIntro.lead|escape:'html':'UTF-8'}</p>
    {/if}
    {if !$m4pIntro.logged}
      <div class="m4p-intro__actions">
        {foreach from=$m4pIntro.actions item=action}
          <a class="btn {if $action.primary}btn-primary{else}btn-outline-primary{/if} btn-lg" href="{$action.url|escape:'html':'UTF-8'}">{$action.label|escape:'html':'UTF-8'}</a>
        {/foreach}
      </div>
    {/if}
  </div>

  {if $m4pIntro.logged && ($m4pIntro.order || ($m4pIntro.manager && !$m4pIntro.empty) || $m4pIntro.quick_order)}
    <ul class="m4p-intro__meta">
      {if $m4pIntro.order}
        <li>
          <a class="m4p-intro__chip" href="{$m4pIntro.order.url|escape:'html':'UTF-8'}">
            {include file='module:m4p_homeintro/views/templates/hook/_icon.tpl' icon='receipt' size=16}
            {l s='Order %reference%, %date%' sprintf=['%reference%' => $m4pIntro.order.reference, '%date%' => $m4pIntro.order.date] d='Modules.M4phomeintro.Shop'}
          </a>
        </li>
      {/if}
      {if $m4pIntro.manager && !$m4pIntro.empty}
        <li>
          <a class="m4p-intro__chip" href="mailto:{$m4pIntro.manager.email|escape:'html':'UTF-8'}">
            {include file='module:m4p_homeintro/views/templates/hook/_icon.tpl' icon='contact-round' size=16}
            {l s='Account manager: %name%' sprintf=['%name%' => $m4pIntro.manager.name] d='Modules.M4phomeintro.Shop'}
          </a>
        </li>
      {/if}
      {if $m4pIntro.quick_order}
        <li>
          <a class="m4p-intro__chip" href="{$m4pIntro.quick_order|escape:'html':'UTF-8'}">
            {include file='module:m4p_homeintro/views/templates/hook/_icon.tpl' icon='zap' size=16}
            {$m4pIntro.quick_order_label|escape:'html':'UTF-8'}
          </a>
        </li>
      {/if}
    </ul>
  {/if}

  {if $m4pIntro.logged && $m4pIntro.facts}
    <dl class="m4p-intro__facts">
      <div><dt>{l s='Company' d='Modules.M4phomeintro.Shop'}</dt><dd>{$m4pIntro.facts.company|escape:'html':'UTF-8'}</dd></div>
      <div><dt>{l s='Delivery' d='Modules.M4phomeintro.Shop'}</dt><dd>{$m4pIntro.facts.delivery|escape:'html':'UTF-8'}</dd></div>
      <div>
        <dt>{l s='Time to order' d='Modules.M4phomeintro.Shop'}</dt>
        <dd>
          <span class="m4p-intro__left" data-m4p-deadline="{$m4pIntro.facts.deadline|intval}"
            data-format-hours="{l s='%hours% h %minutes% min' sprintf=['%hours%' => '{h}', '%minutes%' => '{m}'] d='Modules.M4phomeintro.Shop'}"
            data-format-minutes="{l s='%minutes% min' sprintf=['%minutes%' => '{m}'] d='Modules.M4phomeintro.Shop'}">
            {if $m4pIntro.facts.time_left.hours}
              {l s='%hours% h %minutes% min' sprintf=['%hours%' => $m4pIntro.facts.time_left.hours, '%minutes%' => $m4pIntro.facts.time_left.minutes] d='Modules.M4phomeintro.Shop'}
            {else}
              {l s='%minutes% min' sprintf=['%minutes%' => $m4pIntro.facts.time_left.minutes] d='Modules.M4phomeintro.Shop'}
            {/if}
          </span>
        </dd>
      </div>
      {if $m4pIntro.facts.last_total}
        <div><dt>{l s='Last order' d='Modules.M4phomeintro.Shop'}</dt><dd>{$m4pIntro.facts.last_total|escape:'html':'UTF-8'}</dd></div>
      {/if}
    </dl>
  {/if}
</section>

{if $m4pIntro.logged && $m4pIntro.empty}
  <section class="m4p-reorder m4p-reorder--empty" aria-labelledby="m4p-reorder-title">
    <span class="m4p-reorder__empty-icon">
      {include file='module:m4p_homeintro/views/templates/hook/_icon.tpl' icon='package' size=22}
    </span>
    <div class="m4p-reorder__empty-body">
      <h2 class="m4p-reorder__title" id="m4p-reorder-title">{$m4pIntro.empty.title|escape:'html':'UTF-8'}</h2>
      <p class="m4p-reorder__empty-text">{$m4pIntro.empty.text|escape:'html':'UTF-8'}</p>
      <div class="m4p-reorder__empty-actions">
        <a class="btn btn-primary" href="{$m4pIntro.empty.url|escape:'html':'UTF-8'}">{$m4pIntro.empty.label|escape:'html':'UTF-8'}</a>
        {foreach from=$m4pIntro.empty.categories item=category}
          <a class="btn btn-outline-primary" href="{$category.url|escape:'html':'UTF-8'}">{$category.name|escape:'html':'UTF-8'}</a>
        {/foreach}
      </div>
    </div>
    {if $m4pIntro.manager}
      <aside class="m4p-reorder__manager" aria-label="{l s='Your account manager' d='Modules.M4phomeintro.Shop'}">
        {if $m4pIntro.manager.photo && $m4pIntro.manager.photo.src}
          <picture>
            {if isset($m4pIntro.manager.photo.formats.webp)}<source srcset="{$m4pIntro.manager.photo.formats.webp|escape:'html':'UTF-8'}" type="image/webp">{/if}
            <img class="m4p-reorder__manager-photo" src="{$m4pIntro.manager.photo.src|escape:'html':'UTF-8'}" alt="" width="40" height="40" loading="lazy">
          </picture>
        {else}
          <span class="m4p-reorder__manager-photo">
            {include file='module:m4p_homeintro/views/templates/hook/_icon.tpl' icon='contact-round' size=20}
          </span>
        {/if}
        <div>
          <p class="m4p-reorder__manager-role">{l s='Your account manager' d='Modules.M4phomeintro.Shop'}</p>
          <p class="m4p-reorder__manager-name">{$m4pIntro.manager.name|escape:'html':'UTF-8'}</p>
          <a class="m4p-reorder__manager-mail" href="mailto:{$m4pIntro.manager.email|escape:'html':'UTF-8'}">
            {include file='module:m4p_homeintro/views/templates/hook/_icon.tpl' icon='message-circle-more' size=16}
            {l s='Write to the account manager' d='Modules.M4phomeintro.Shop'}
          </a>
        </div>
      </aside>
    {/if}
  </section>
{elseif $m4pIntro.logged && $m4pIntro.cards}
  <section class="m4p-reorder" id="m4p-reorder" aria-labelledby="m4p-reorder-title" data-m4p-reorder
    data-cart-url="{$m4pIntro.cart_url|escape:'html':'UTF-8'}" data-token="{$m4pIntro.token|escape:'html':'UTF-8'}"
    data-msg-working="{l s='Adding to the cart…' d='Modules.M4phomeintro.Shop'}"
    data-msg-added="{l s='Products added to the cart.' d='Modules.M4phomeintro.Shop'}"
    data-msg-failed="{l s='Not added:' d='Modules.M4phomeintro.Shop'}"
    data-msg-cart="{l s='Go to the cart' d='Modules.M4phomeintro.Shop'}">
    <div class="m4p-reorder__head">
      <h2 class="m4p-reorder__title" id="m4p-reorder-title">{$m4pIntro.board_title|escape:'html':'UTF-8'}</h2>
      <div class="m4p-reorder__act">
        {if $m4pIntro.lines|count > $m4pIntro.cards|count}
          <a class="m4p-reorder__all" href="{$m4pIntro.order.url|escape:'html':'UTF-8'}">{l s='All products of the order (%count%)' sprintf=['%count%' => $m4pIntro.lines|count] d='Modules.M4phomeintro.Shop'}</a>
        {/if}
        {if $m4pIntro.orderable}
          <button class="btn btn-primary" type="button" data-m4p-reorder-add>
            {include file='module:m4p_homeintro/views/templates/hook/_icon.tpl' icon='shopping-cart' size=16}
            {$m4pIntro.board_add|escape:'html':'UTF-8'}
          </button>
        {/if}
      </div>
    </div>
    {* Classes m4p-msg / m4p-msg--success, --warning, --danger, --info come from the theme's message component when it has one. *}
    <div class="m4p-reorder__status" role="status" aria-live="polite" data-m4p-reorder-status hidden>
      <svg class="m4p-msg__icon m4p-reorder__status-icon m4p-reorder__status-icon--success" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
      <svg class="m4p-msg__icon m4p-reorder__status-icon m4p-reorder__status-icon--warning" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
      <svg class="m4p-msg__icon m4p-reorder__status-icon m4p-reorder__status-icon--danger" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
      <svg class="m4p-msg__icon m4p-reorder__status-icon m4p-reorder__status-icon--info" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
      <div class="m4p-msg__body m4p-reorder__status-body" data-m4p-reorder-status-body></div>
    </div>
    <div class="m4p-reorder__grid">
      {foreach from=$m4pIntro.cards item=product}
        <div class="m4p-reorder__item">
          {include file='catalog/_partials/miniatures/product.tpl' product=$product}
        </div>
      {/foreach}
    </div>
    {* Every available line of the order; a shown card gives its quantity field, the rest the quantity of that order. *}
    {foreach from=$m4pIntro.orderable item=line}
      <span hidden data-m4p-line data-id-product="{$line.id_product|intval}" data-id-product-attribute="{$line.id_product_attribute|intval}"
        data-qty="{$line.quantity|intval}" data-name="{$line.name|escape:'html':'UTF-8'}"></span>
    {/foreach}
  </section>
{/if}
{if $m4pIntro.logged}</div>{/if}
