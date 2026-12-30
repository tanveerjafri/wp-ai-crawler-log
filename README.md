# AI Crawler Log for WordPress

See which of your pages ChatGPT, Claude, Perplexity and other AI crawlers actually read, which errors they get, and how many real visitors arrive from AI assistants.

Google Search Console tells you how Google sees your site. Nothing in WordPress tells you how AI assistants see it. This plugin does, with no IP addresses stored and no external requests.

## What you see

Under **Tools > AI Crawler Log**:

- **Totals** for the last 24 hours, 7, 30 or 90 days, or 12 months: pages read by AI crawlers, how many different crawlers came, errors served to them, and visitors from AI assistants.
- **AI crawlers:** each crawler with its company, what it's for (AI search, a user's request, or model training), pages read, errors and when it was last seen.
- **Pages AI crawlers read most**, with which crawlers read each one.
- **Pages visitors from AI assistants land on**, from ChatGPT, Perplexity, Claude, Gemini, Copilot, Le Chat, DeepSeek, Grok, Meta AI, You.com and Poe.
- **Errors served to AI crawlers:** pages that answered with a 404 or a server error, so you can fix or redirect them.
- **Latest visits**, for every crawler or one at a time.
- **Export** any range as CSV.

A dashboard widget shows the week at a glance.

## Crawlers it knows

| Company | Crawlers |
|---|---|
| OpenAI | OAI-SearchBot, ChatGPT-User, GPTBot |
| Anthropic | Claude-SearchBot, Claude-User, ClaudeBot, anthropic-ai |
| Perplexity | PerplexityBot, Perplexity-User |
| Google | Google-CloudVertexBot |
| Others | Amazonbot, DuckAssistBot, MistralAI-User, meta-externalagent, meta-externalfetcher, cohere-ai, YouBot, CCBot, Bytespider, Diffbot |

Add or remove crawlers with the `aicl_crawlers` filter, and AI assistants with `aicl_referrers`.

## Privacy

For each visit the plugin stores only the time, the page path, the HTTP status and the crawler or assistant name. It never stores IP addresses, user agents, query strings or anything about the person. Signed-in editors and admins are left out by default. Old visits are deleted after 90 days (you can change this).

## Good to know

- **Page caching:** many caching plugins and CDNs serve cached pages without running WordPress, so those visits can't be logged. If you use full-page caching, set it to bypass the cache for the user agents above, or rely on your server logs for cached pages.
- **Spoofed user agents:** a crawler is recognised by the name in its user agent, which anyone can fake. Treat the numbers as a strong guide, not an audit.
- **AI referrals:** some assistants hide the referrer. ChatGPT usually adds `utm_source=chatgpt.com` to links, and the plugin counts that too.

## Requirements

WordPress 6.4 or newer and PHP 7.4 or newer.

## Install

1. Download this repository as a zip, or copy the `ai-crawler-log` folder into `wp-content/plugins/`.
2. Activate **AI Crawler Log** in Plugins.
3. Open **Tools > AI Crawler Log**. AI crawlers visit on their own schedule, so give it a few days.

Pairs well with [AI Search SEO](https://github.com/tanveerjafri/wp-ai-search-seo), which decides which AI crawlers may read the site and serves llms.txt.

## For developers

| Hook | Use |
|---|---|
| `aicl_crawlers` | The known AI crawlers: token => array( company, purpose ). |
| `aicl_referrers` | AI assistants by referrer host: host => name. |
| `aicl_hit` | A hit before it is saved: array( kind, agent, path ). Return false to skip it. |

The log is a single table, `{prefix}aicl_hits`. Deleting the plugin removes the table and its settings.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

## Author

Built by [Tanveer Jafri](https://tanveerjafri.com), WordPress and WooCommerce developer and plugin author. Need something like this for your site? [Get in touch](https://tanveerjafri.com/contact/).
