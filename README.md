# AI Search SEO for WordPress

Lightweight SEO for search engines **and** AI assistants. It gives ChatGPT, Claude, Perplexity, Gemini and Google a clear picture of who runs a site and what is on it, and lets the site owner decide which AI crawlers may read it.

No ads, no upsells, no tracking, no external requests. One small plugin that does its job and stays out of the way.

## Why

AI assistants now answer many of the questions people used to type into Google. They decide what to quote and link from what they can read: robots.txt rules, structured data and plain-text summaries. Most SEO plugins were built before that. This one covers the classic SEO basics and the AI side in one place:

- **Which AI crawlers may read the site**, with each crawler's purpose explained (AI search, a user's request, or model training), so you can stay in AI answers while opting out of training.
- **/llms.txt and /llms-full.txt**, built from your pages and posts and kept up to date.
- **One connected JSON-LD graph** that tells AI assistants who you are and links every page back to you.
- **A site check** that shows what still stops the site from appearing in AI answers.

## Features

| Area | What it does |
|---|---|
| Titles and descriptions | Custom SEO title and meta description per page, homepage title and description, title separator, and a character counter in the editor. Falls back to the excerpt or the opening words. |
| Canonical and robots | Canonical link on every view, including archives and paged lists. Per-page noindex, noindex on 404 pages, and optional noindex for author and date archives. |
| Social tags | Open Graph and X (Twitter) cards with a default share image. |
| Structured data | Organization, Person or LocalBusiness, WebSite with SearchAction, WebPage (or About, Contact, FAQ, Collection, Profile and Item pages), BreadcrumbList, BlogPosting and FAQPage, connected with `@id` links. |
| FAQ | Write questions and answers in a simple `Q:` / `A:` box on any page. |
| AI crawlers | 16 known AI crawlers from OpenAI, Anthropic, Perplexity, Google, Apple, Amazon, DuckDuckGo, Mistral, Meta, Common Crawl and ByteDance. Allow or block each one, or use a preset: allow all, allow AI search but block training, or block all. Block any other crawler by name. |
| llms.txt | Served at `/llms.txt` in the [llms.txt format](https://llmstxt.org/), with a summary, contact line and a linked list of your pages and posts. Optional `/llms-full.txt` with the text of each page. Pages marked noindex are left out. Works with any permalink setting. |
| Sitemaps | Leaves user pages and noindex pages out of the WordPress sitemap. |
| Site check | Checks search visibility, HTTPS, robots.txt, AI search access, permalinks, llms.txt, identity, profile links, share image and missing descriptions. |
| Works with other SEO plugins | With Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework, Slim SEO, SmartCrawl or Squirrly SEO active, it leaves titles, meta tags and schema to that plugin, hides the settings that plugin already has, and adds only the AI crawler rules and llms.txt. llms.txt takes the description, email and phone from Rank Math, Yoast SEO, All in One SEO, SEOPress or The SEO Framework. Or switch it off completely. |

## Requirements

- WordPress 6.4 or newer
- PHP 7.4 or newer

## Install

1. Download this repository as a zip, or copy the `ai-search-seo` folder into `wp-content/plugins/`.
2. Activate **AI Search SEO** in Plugins.
3. Open **Settings > AI Search SEO**:
   - **Identity:** who runs the site, a short description, a logo or photo and links to your profiles elsewhere.
   - **AI crawlers:** choose which crawlers may read the site.
   - **llms.txt:** check the summary and which content to include.
   - **Site check:** fix anything marked in yellow or red.
4. Open any page in the editor and fill in the **AI Search SEO** box where it helps: SEO title, meta description, questions and answers, and page type.

## How the AI crawler rules work

WordPress serves `robots.txt` itself unless a real `robots.txt` file sits in the site folder. The plugin adds its rules after the WordPress ones, so the sitemap line and admin rules stay as they are. Allowed AI crawlers get their own group that repeats the admin rules, because a crawler that finds a group with its own name ignores the `User-agent: *` group.

`robots.txt` is a request. Well-behaved crawlers follow it, and it does not stop crawlers that ignore it.

| Purpose | Example crawlers | If you block it |
|---|---|---|
| AI search | OAI-SearchBot, Claude-SearchBot, PerplexityBot | The site stops appearing in that assistant's search answers. |
| User request | ChatGPT-User, Claude-User, Perplexity-User | The assistant can't open your page when someone asks about it. |
| Model training | GPTBot, ClaudeBot, Google-Extended, CCBot | Your content isn't used to train future models. Search answers are not affected. |

## For developers

Every part can be changed with filters:

| Filter | Changes |
|---|---|
| `aiss_bots` | The list of known AI crawlers. |
| `aiss_robots_rules` | The AI section of robots.txt. |
| `aiss_llms_txt` | The finished llms.txt or llms-full.txt text. |
| `aiss_llms_posts` | The posts listed for each post type. |
| `aiss_schema_graph` | The JSON-LD graph before it is printed. |
| `aiss_breadcrumbs` | The breadcrumb trail. |
| `aiss_description` | The meta description. |
| `aiss_canonical` | The canonical URL. |
| `aiss_site_check` | The site check results. |
| `aiss_full_mode` | Whether titles, meta tags and schema are printed. |
| `aiss_other_seo_plugin` | Which other SEO plugin counts as active. |

Per-page fields are stored as post meta and available in the REST API: `_aiss_title`, `_aiss_desc`, `_aiss_faq`, `_aiss_page_type` and `_aiss_noindex`.

A custom SEO title is used as the whole title, so include the site name in it if you want it there.

## Notes on FAQ structured data

Google rarely shows FAQ rich results now, only for a few authoritative sites such as government and health sites. FAQ structured data is still read by AI assistants and other search engines, so it is worth adding where a page really has questions and answers. Use the same questions and answers that are visible on the page.

## Uninstall

Deleting the plugin removes its settings. Per-page fields stay, so nothing is lost if you install it again.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

## Author

Built by [Tanveer Jafri](https://tanveerjafri.com), WordPress and WooCommerce developer and plugin author. I build custom plugins, WooCommerce features and AI-ready WordPress sites for businesses and agencies. Need something like this for your site? [Get in touch](https://tanveerjafri.com/contact/).
