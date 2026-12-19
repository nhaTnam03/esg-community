=== ESG Rubric Suite ===
Contributors: esgcommunity
Tags: seo, google-analytics, chatbot, mcp, ai, woocommerce, esg
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Modular WordPress plugin for ESG Community covering SEO/GA4/GSC (A4, B9), WordPress MCP Server + AI Assistant (Bonus), and Live DB Compliance Self-Audit.

== Description ==

ESG Rubric Suite separates compliance, analytics, MCP tooling, and AI features into four small, single-responsibility classes under GPL-2.0-or-later:

1. **SEO & Analytics (`ESG_SEO_Analytics`)**: Google Search Console meta tag, async GA4 `gtag.js`, fallback SEO meta/canonical/OpenGraph + JSON-LD (`Organization` & `Article`, automatically skipped if Yoast SEO or Rank Math is active), `robots_txt` rules, and `wp_sitemaps_posts_query_args` utility-page filtering.
2. **WordPress MCP Server (`ESG_MCP_Server`)**: MCP JSON-RPC 2.0 endpoint (`POST /wp-json/esg-ai/v1/mcp`, `GET` server card) exposing 5 read-only live WP/WooCommerce tools (`search_esg_packages`, `search_esg_articles`, `list_active_coupons`, `get_online_order_guide`, `lookup_online_order_status`).
3. **AI Chatbot (`ESG_AI_Chatbot`)**: Nonce-protected & IP rate-limited REST endpoint (`POST /wp-json/esg-ai/v1/chat`) grounded by live MCP Server data, supporting Google Gemini, Anthropic Claude, Local Ollama, and MCP-backed FAQ synthesis, plus an accessible floating widget (hidden on Checkout).
4. **Compliance Self-Audit (`ESG_Compliance_Checklist`)**: Live database/config audit dashboard under **Settings -> ESG Rubric Suite** enforcing Online-only WooCommerce gateways and providing nonce + `manage_options` protected 1-click safe setup helpers.

== Configuration (wp-config.php Constants) ==

To keep credentials and tokens out of Git, define optional constants in `wp-config.php`:

* `ESG_GSC_TOKEN` - Google Search Console verification token
* `ESG_GA4_ID` - GA4 Measurement ID (`G-XXXXXXXXXX`)
* `ESG_GEMINI_API_KEY` - Google Gemini API key
* `ESG_CLAUDE_API_KEY` - Anthropic Claude API key
* `ESG_MCP_TOKEN` - Optional Bearer token protecting `/wp-json/esg-ai/v1/mcp`

== Changelog ==

= 1.0.0 =
* Initial modular release with SEO/GA4, WordPress MCP Server, AI Chatbot, and Live Rubric Self-Audit.
