<?php
/**
 * Explains the recovery process and the privacy model.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/lib/layout.php';

render_header(['title' => 'How it works', 'active' => 'how']);
?>
<section class="page-hero"><div class="container"><span class="section-kicker">HOW IT WORKS</span><h1>From “lost” to “got it back.”</h1><p>A clear, thoughtful process that keeps the community involved and personal details protected.</p></div></section>

<section class="process-section section-pad"><div class="container"><div class="steps-grid"><article class="step-card"><div class="step-number">01 <span>REPORT</span></div><div class="step-icon step-one">↗</div><h3>Report</h3><p>Tell the community about something you lost or found. Add a photo, name the landmark, describe the details that would make it recognisable.</p></article><article class="step-card"><div class="step-number">02 <span>DISCOVER</span></div><div class="step-icon step-two">⌕</div><h3>Discover</h3><p>Browse the board, filter by category, and spot a possible match. Every listing shows when and where it was last seen.</p></article><article class="step-card"><div class="step-number">03 <span>VERIFY</span></div><div class="step-icon step-three">✓</div><h3>Verify</h3><p>Submit an ownership claim describing the item and exactly where you last had it. A campus admin reviews every claim by hand.</p></article><article class="step-card"><div class="step-number">04 <span>REUNITE</span></div><div class="step-icon step-four">♡</div><h3>Reunite</h3><p>Once a claim is approved, contact details are shared so you can arrange a safe handover in a public place.</p></article></div></div></section>

<section class="privacy-section section-pad"><div class="container privacy-layout"><div class="privacy-copy"><span class="section-kicker">CARE COMES FIRST</span><h2>Finding your things<br>should feel <em>safe.</em></h2><p>Lost property can be deeply personal. The Hub is designed to make reconnecting easier while respecting the people and belongings behind every report.</p></div><div class="privacy-list"><article><span class="privacy-icon">⌑</span><div><h3>Private ownership verification</h3><p>Claim details are only shown to the reviewer, never on the public board.</p></div><span class="privacy-check">✓</span></article><article><span class="privacy-icon">◈</span><div><h3>Protected personal information</h3><p>Email addresses and names never appear on a listing.</p></div><span class="privacy-check">✓</span></article><article><span class="privacy-icon">◎</span><div><h3>Admin-reviewed claims</h3><p>Every claim is checked before any contact details are released.</p></div><span class="privacy-check">✓</span></article><article><span class="privacy-icon">↗</span><div><h3>Secure item recovery</h3><p>Members are encouraged to meet in public, well-lit places.</p></div><span class="privacy-check">✓</span></article></div></div></section>

<section class="section-pad"><div class="container"><div class="section-heading"><div><span class="section-kicker">GOOD TO KNOW</span><h2>Before you start</h2></div></div><div class="faq-grid">
  <article class="faq-card"><h3>What details should I include?</h3><p>Colour, brand, distinguishing marks, and what the item was holding. The more specific, the faster someone recognises it.</p></article>
  <article class="faq-card"><h3>Who can see my contact details?</h3><p>Nobody, until a campus admin approves a matching claim. Listings show only the description, location and dates.</p></article>
  <article class="faq-card"><h3>What if I find something that is not mine?</h3><p>Report it as found. Passing it on through the board is still better than leaving it unclaimed.</p></article>
  <article class="faq-card"><h3>How do I close a listing?</h3><p>Once the item is back with you, open your listing and mark it as reunited so the board stays accurate.</p></article>
</div></div></section>

<section class="cta-section"><div class="container cta-inner"><div class="cta-orbit" aria-hidden="true">✳</div><div><span class="section-kicker">READY WHEN YOU ARE</span><h2>Something missing?</h2><p>Start a listing and let the campus help.</p><div class="cta-actions"><a class="button button-light" href="report.php?type=lost">Report lost item <span>↗</span></a><a class="button button-ghost" href="browse.php">Browse the board</a></div></div><div class="cta-side-note"><span>02 — COMMUNITY</span><p>Every listing is one step closer to a reunion.</p><span class="cta-side-mark">L/F <b>HUB</b></span></div></div></section>
<?php
render_footer();
