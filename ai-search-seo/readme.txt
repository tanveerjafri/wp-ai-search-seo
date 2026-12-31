=== AI Search SEO ===
Contributors: tanveerjafri
Tags: seo, llms.txt, ai crawlers, schema, robots.txt
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.3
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
* Works next to Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework, Slim SEO, SmartCrawl and Squirrly SEO by adding only the AI parts, and hides the settings those plugins already have.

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

= 1.0.3 =
* Site check: when the site can't ask itself for llms.txt (some hosts block that) and Hostinger Tools is active, it warns that Hostinger's "Create LLMs.txt" option may answer first.

= 1.0.2 =
* Next to another SEO plugin, llms.txt describes each page with that plugin's meta description (Rank Math, Yoast SEO, All in One SEO, SEOPress, The SEO Framework).
* Site check: now also spots a plugin that answers only at the exact llms.txt address, such as Hostinger Tools.
* llms.txt no longer writes "Home: Home" for a front page titled Home.

= 1.0.1 =
* With Rank Math, Yoast SEO, All in One SEO, SEOPress, The SEO Framework, Slim SEO, SmartCrawl or Squirrly SEO active, the General and Identity tabs are hidden, since that plugin already holds those settings. llms.txt takes the description, email and phone from Rank Math, Yoast SEO, All in One SEO, SEOPress or The SEO Framework.
* Site check: shows robots.txt, AI search crawlers and llms.txt as blocked while Settings > Reading discourages search engines.
* Site check: warns when an llms.txt file in the site folder, or another plugin, answers in place of this plugin's llms.txt.
* Site check: warns when WordPress runs in a subfolder, where robots.txt rules have no effect.

= 1.0.0 =
* First release.
