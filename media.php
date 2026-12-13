<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Older stories still link here, so this file just passes the request on to media/index.php.
 *
 * Independent thought and direction:
 * - Older stories still point at this file. After the photos moved, those pictures broke when I reloaded. I needed the old link to keep showing them.
 * - This file is only the old link. The photo itself is saved so it is still there after a reload.
 */
/* Older story HTML still points here. Keep serving those photos. */
require __DIR__ . '/media/index.php';
