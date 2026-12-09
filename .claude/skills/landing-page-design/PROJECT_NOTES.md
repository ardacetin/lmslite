# How this skill applies to LMSLite

Source: https://github.com/elayadesign/ai-design-skills (skills/landing-page-design, MIT, see LICENSE).

The homepage (`resources/views/learn/home.blade.php`, `resources/views/home/**`) follows the skill, with these
deliberate exceptions because the project's own design system (BoardUI) takes precedence:

- **Font and icons.** BoardUI uses Inter and the app uses Remix Icon throughout. Switching only the homepage would break
  the "one typeface per site" rule, so both stay.
- **Text styles.** BoardUI typography utilities (`text-title-*`, `text-body-*`, `text-headline-*`) play the role of the
  skill's named text styles. Hero and tagline headings use Tailwind scale steps (`text-4xl` / `text-5xl`, semibold).
- **Hero.** The hero is the admin-managed slider, so headings are white on a flat brand colour or a darkened photo
  rather than the gradient text described in B5.

Applied: flat backgrounds (no gradients), one primary CTA per slide, live proof strip under the hero, benefits,
how it works, mandatory tagline reveal (word by word, `wordReveal` in `resources/js/app.js`), FAQ with FAQPage
structured data, closing CTA with risk reversal, `x-reveal` scroll reveals on the `ease-smooth` curve
(`cubic-bezier(0.22, 1, 0.36, 1)`), `prefers-reduced-motion` support, 680px hero text width, `text-balance` headings,
meta description, Open Graph tags and canonical link.

**Visitor shell.** Signed-out visitors get a landing-style shell on every public page (`layouts/app.blade.php`
`@guest` branch): a compact floating top bar (`partials/public-nav.blade.php`, translucent with backdrop blur), a
full-height mobile menu with an animated toggle and staggered link entrance, a skip-to-content link and a footer
(`partials/public-footer.blade.php`). Signed-in users keep the portal layout with the sidebar. Privacy policy and terms
of use (Studio → Legal pages, `App\Support\LegalPages`) are linked in the footer, the sidebar and the sign-up form only
once they have content (no dead links). An optional accessibility tool (Settings → Accessibility, off by default) adds
text size, contrast, link underline, text spacing, stop-animation, focus and cursor options as classes on `<html>`.
