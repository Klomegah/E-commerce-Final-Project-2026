<?php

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
    public function saveFromForm($id, array $post, $file, $softcopyFile = null)
    {
        $d = [
            'title' => trim($post['title'] ?? ''),
            'collection_id' => (int) ($post['collection_id'] ?? 0),
            'story' => trim($post['story'] ?? ''),
            'location' => trim($post['location'] ?? ''),
            'year_taken' => (int) ($post['year_taken'] ?? 0),
            'edition_type' => ($post['edition_type'] ?? '') === 'limited' ? 'limited' : 'open',
            'edition_size' => (int) ($post['edition_size'] ?? 0),
            'is_featured' => !empty($post['is_featured']),
            'is_active' => !empty($post['is_active']),
        ];

        if ($d['title'] === '') {
            return [0, 'Please give the print a title.'];
        }
        if ($d['edition_type'] === 'limited' && $d['edition_size'] < 1) {
            return [0, 'Enter how many prints are in the limited edition.'];
        }

        $allowedSizes = array_column((new SizeClass())->getAll(true), 'label');
        if (!$allowedSizes) {
            return [0, 'Add at least one print size under Admin → Sizes.'];
        }

        $variants = [];
        foreach ((array) ($post['variants'] ?? []) as $row) {
            $size = trim($row['size_label'] ?? '');
            $price = (float) ($row['price'] ?? 0);
            if ($size === '' && $price <= 0) {
                continue;
            }
            $mediums = ask_print_mediums();
            if ($size === '' || $price <= 0 || !isset($mediums[$row['medium'] ?? ''])) {
                return [0, 'Each row needs a size, a medium and a price above zero.'];
            }
            if (!in_array($size, $allowedSizes, true)) {
                return [0, '“' . $size . '” is not in your size list. Add it under Admin → Sizes, or pick A1 / A2 / A4.'];
            }
            $variants[] = [
                'variant_id' => (int) ($row['variant_id'] ?? 0),
                'size_label' => $size,
                'medium' => $row['medium'],
                'price' => $price,
                'frame_price' => 0,
            ];
        }
        if (!$variants) {
            return [0, 'Add at least one size and price.'];
        }

        $links = [];
        foreach ((array) ($post['links'] ?? []) as $row) {
            $label = trim($row['label'] ?? '');
            $type = $row['link_type'] ?? 'url';
            if ($label === '' && trim($row['url'] ?? '') === '' && (int) ($row['ref_id'] ?? 0) < 1) {
                continue;
            }
            if ($label === '' || !isset(PRINT_LINK_TYPES[$type])) {
                return [0, 'Each Go deeper link needs a label and a valid type.'];
            }
            $links[] = [
                'link_type' => $type,
                'label' => $label,
                'url' => trim($row['url'] ?? ''),
                'ref_id' => (int) ($row['ref_id'] ?? 0),
            ];
        }

        [$filename, $error, $orientation] = array_pad(ask_store_image($file, 'print'), 3, null);
        if ($error) {
            return [0, $error];
        }

        [$softStored, $softOriginal, $softError] = ask_store_softcopy($softcopyFile);
        if ($softError) {
            return [0, $softError];
        }

        $needsSoftcopy = false;
        foreach ($variants as $row) {
            if (($row['medium'] ?? '') === 'softcopy') {
                $needsSoftcopy = true;
                break;
            }
        }

        $this->prints->begin();
        try {
            $printId = $this->prints->save($id, $d);
            $this->prints->replaceVariants($printId, $variants);
            (new PrintLinkClass())->replaceForPrint($printId, $links);
            if ($filename) {
                $this->prints->setImage($printId, $filename, $orientation);
            }
            if ($softStored) {
                $this->prints->setSoftcopyFile($printId, $softStored, $softOriginal);
            }
            $this->prints->commit();
        } catch (Throwable $e) {
            $this->prints->rollback();
            throw $e;
        }

        if ($needsSoftcopy) {
            $saved = $this->prints->getById($printId);
            if (empty($saved['softcopy_file'])) {
                return [$printId, 'Print saved. Upload a softcopy file before customers can buy the digital download.'];
            }
        }
        return [$printId, ''];
    }
}
