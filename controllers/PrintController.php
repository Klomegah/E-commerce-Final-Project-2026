<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare product save into the print form: photograph, title, sizes, mediums, and links.
 *
 * Independent thought and direction:
 * - Saving from the admin form comes from the CrownCare product controller. I repurposed it. A print is that product.
 * - I removed softcopy and the "show on portfolio" switch. Uploading the print puts it on the site.
 * - The photograph has to still be there after a restart. I reported live uploads that never appeared, and this save is what had to store the file.
 */

require_once __DIR__ . '/../classes/PrintClass.php';
require_once __DIR__ . '/../classes/SizeClass.php';
require_once __DIR__ . '/../classes/MediumClass.php';
require_once __DIR__ . '/../classes/PrintLinkClass.php';

class PrintController
{
    private $prints;

    public function __construct()
    {
        $this->prints = new PrintClass();
    }

    /**
     * Validates and saves a print with its variants, links and optional image.
     * Returns [printId, error].
     */
    public function saveFromForm($id, array $post, $file)
    {
        $d = [
            'title' => trim($post['title'] ?? ''),
            'story' => trim($post['story'] ?? ''),
            'location' => trim($post['location'] ?? ''),
            'edition_type' => ($post['edition_type'] ?? '') === 'limited' ? 'limited' : 'open',
            'edition_size' => (int) ($post['edition_size'] ?? 0),
            'is_active' => 1,
            'on_homepage' => !empty($post['on_homepage']),
        ];

        $errors = [];
        if ($d['title'] === '') {
            $errors['title'] = 'Title is required.';
        } elseif (mb_strlen($d['title']) > 200) {
            $errors['title'] = 'Title must be 200 characters or fewer.';
        }
        if (mb_strlen($d['location']) > 150) {
            $errors['location'] = 'Location must be 150 characters or fewer.';
        }
        if (mb_strlen($d['story']) > 8000) {
            $errors['story'] = 'Story must be 8000 characters or fewer.';
        }
        if (!in_array($d['edition_type'], ['open', 'limited'], true)) {
            $errors['edition_type'] = 'Choose open or limited.';
        }
        if ($d['edition_type'] === 'limited' && ($d['edition_size'] < 1 || $d['edition_size'] > 10000)) {
            $errors['edition_size'] = 'Enter how many prints are in the limited edition (1–10000).';
        }
        if ($errors) {
            return [0, (string) reset($errors), $errors];
        }

        $allowedSizes = array_column((new SizeClass())->getAll(true), 'label');
        if (!$allowedSizes) {
            return [0, 'Add at least one print size under Admin → Sizes.', []];
        }

        $variants = [];
        foreach ((array) ($post['variants'] ?? []) as $row) {
            $size = trim($row['size_label'] ?? '');
            $price = (float) ($row['price'] ?? 0);
            $medium = (string) ($row['medium'] ?? '');
            if ($size === '' && $price <= 0) {
                continue;
            }
            $mediums = ask_print_mediums();
            if ($size === '' || $price <= 0 || $price > 1000000 || !isset($mediums[$medium])) {
                return [0, 'Each row needs a size, a medium and a price above zero.', []];
            }
            if (!in_array($size, $allowedSizes, true)) {
                return [0, '“' . $size . '” is not in your size list. Add it under Admin → Sizes, or pick A0 / A1.', []];
            }
            $variants[] = [
                'variant_id' => (int) ($row['variant_id'] ?? 0),
                'size_label' => $size,
                'medium' => $medium,
                'price' => $price,
            ];
        }
        if (!$variants) {
            return [0, 'Add at least one size and price.', []];
        }

        [$filename, $error, $orientation] = array_pad(ask_store_image($file, 'print'), 3, null);
        if ($error) {
            return [0, $error, ['image' => $error]];
        }

        $this->prints->begin();
        try {
            $printId = $this->prints->save($id, $d);
            $this->prints->replaceVariants($printId, $variants);
            (new PrintLinkClass())->replaceForPrint($printId, []);
            if ($filename) {
                $this->prints->setImage($printId, $filename, $orientation);
            }
            $this->prints->commit();
        } catch (Throwable $e) {
            $this->prints->rollback();
            throw $e;
        }

        return [$printId, '', []];
    }
}
