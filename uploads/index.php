<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Returns a 404, so opening the uploads folder does not list every file in it.
 *
 * Independent thought and direction:
 * - I didn't want anyone to open the uploads folder and scroll through every file. A photo shows on the page that uses it.
 * - CrownCare worked the same way, and I kept it. You can see the picture. You just can't open the folder and browse everything.
 */
http_response_code(404);
