<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - The sun and moon button.
 *
 * Independent thought and direction:
 * - I asked for a sun and a moon, not a text switch, and for no box around the icon. The account icon is treated the same way.
 * - Light and dark both have to show the control. I sent it back when the icon disappeared into the header.
 */
 $themeOnPhoto = !empty($themeOnPhoto); ?>
<button type="button" class="theme-toggle<?= $themeOnPhoto ? ' theme-toggle-on-photo' : '' ?>" data-theme-toggle aria-pressed="false" aria-label="Switch to light mode">
    <svg class="theme-toggle-dark" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.2" fill="currentColor"/><g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M12 1.8v2.6M12 19.6v2.6M1.8 12h2.6M19.6 12h2.6M4.6 4.6l1.8 1.8M17.6 17.6l1.8 1.8M19.4 4.6l-1.8 1.8M6.4 17.6l-1.8 1.8"/></g></svg>
    <svg class="theme-toggle-light" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M21 14.5A8.5 8.5 0 1 1 9.5 3 7 7 0 0 0 21 14.5z"/></svg>
</button>
