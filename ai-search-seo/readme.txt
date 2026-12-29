=== AI Search SEO ===
Contributors: tanveerjafri
Tags: seo, llms.txt, ai crawlers, schema, robots.txt
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight SEO for search engines and AI assistants: AI crawler rules, llms.txt, connected schema, meta tags and a site check.

== Description ==

AI Search SEO gives ChatGPT, Claude, Perplexity, Gemini and Google a clear picture of who runs a site and what is on it, and lets you decide which AI crawlers may read it.

* Allow or block 16 known AI crawlers, each with its purpose explained: AI search, a user's request, or model training. Presets let you stay in AI answers while opting out of training.
* /llms.txt and an optional /llms-full.txt, built from your pages and posts.
* One connected JSON-LD graph: Organization, Person or LocalBusiness, WebSite, WebPage, BreadcrumbList, BlogPosting and FAQPage.
* SEO title, meta description, FAQ, page type and noindex for each page.
* Canonical links, Open Graph and X cards.
* A site check that shows what still stops the site from appearing in AI answers.
* Works next to Yoast SEO, Rank Math, All in One SEO, SEOPress and The SEO Framework by adding only the AI parts.

No ads, no upsells, no tracking and no external requests.

== Installation ==

1. Upload the ai-search-seo folder to /wp-content/plugins/, or install the zip from Plugins > Add New.
2. Activate the plugin.
3. Go to Settings > AI Search SEO and fill in the Identity tab, then open the Site check tab.

== Frequently Asked Questions ==

= Does blocking an AI crawler remove my site from AI answers? =

Only if it is a search or user-request crawler. Blocking a training crawler such as GPTBot or Google-Extended keeps your content out of model training and does not affect search answers.

= I already use Yoast or Rank Math. =

Keep it. AI Search SEO notices it and adds only the AI crawler rules and llms.txt.

= My robots.txt does not change. =

A real robots.txt file in the site folder takes over from WordPress. The Site check tab tells you when one is there.

== Changelog ==

= 1.0.0 =
* First release.
