# BTH theme: bangkoktreasurehunts.com

A custom classic WordPress theme I built during my web development internship (Nov 2026) for a team-building treasure hunt company in Bangkok. It replaced an Elementor site and went live on 13 Nov 2026.

**Live site:** https://bangkoktreasurehunts.com/

## What it does
- Category and activity pages built from regular WordPress pages (an "Activity box" holds versions and price by group size)
- Quote / contact form without a plugin: nonce, honeypot, time checks, rate limit, `wp_mail`
- Elementor → clean HTML converter that keeps every word of the old SEO text, plus checks for leftover widgets and short pages
- Company pages (About with team cards, Why choose us, How it works, Hunt vs. Escape Room), a client logo strip, blog
- Customizer settings for contact details, and GTM dataLayer events (`whatsapp_click`, `quote_click`, `generate_lead_contact_form`…)
- Speed rules: one minified CSS file (~56 KB), one small script, local fonts

## Tech
Classic theme, PHP 7.4+, WordPress 6.3+, Rank Math. No page builder, no jQuery on the front end. Deployed with Git → Cloudways.

## Structure
```
functions.php    inc/ (features, admin tools)    templates/    template-parts/
assets/css, assets/js, assets/img    data/ (activity content import)    tools/
```

Built for BKK French Touch. Portfolio copy shared with permission: internal notes, history and settings removed.
