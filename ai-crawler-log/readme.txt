=== AI Crawler Log ===
Contributors: tanveerjafri
Tags: ai crawlers, chatgpt, gptbot, claudebot, analytics
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See which pages ChatGPT, Claude, Perplexity and other AI crawlers read, which errors they get, and how many visitors come from AI assistants.

== Description ==

* Pages read by 20 known AI crawlers, with each crawler's purpose: AI search, a user's request, or model training.
* Visitors who arrive from ChatGPT, Perplexity, Claude, Gemini, Copilot and other AI assistants, and the pages they land on.
* Errors served to AI crawlers, so you can fix or redirect those pages.
* Ranges from 24 hours to 12 months, CSV export and a dashboard widget.

Stores only the time, page, status and crawler or assistant name. No IP addresses, user agents or query strings, and no external requests.

== Installation ==

1. Upload the ai-crawler-log folder to /wp-content/plugins/, or install the zip from Plugins > Add New.
2. Activate the plugin.
3. Open Tools > AI Crawler Log.

== Frequently Asked Questions ==

= Why is nothing logged? =

AI crawlers visit on their own schedule. Full-page caches also serve pages without running WordPress, so those visits can't be seen.

== Changelog ==

= 1.0.0 =
* First release.
