<?php
/*
 * AI Contribution: 70%
 * Independent Contribution: 30%
 *
 * AI-assisted sections:
 * - Saves site settings: homepage frames, the about photograph, contact details, and the social links.
 *
 * Independent thought and direction:
 * - I supplied the real destinations for Instagram, TikTok, Pinterest, YouTube, and LinkedIn, and I rejected the placeholder icons.
 * - The homepage stays a full-bleed set of her photographs. I sent back versions that added a second hero or too much text.
 * - Homepage photographs have to remain after a deploy. I reported them missing on the live site and had this save path store the files durably.
 */
/* Admin: homepage slides/subtitle, about, portfolio items. */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/SiteClass.php';

require_admin();

$site = new SiteClass();

switch ($_POST['op'] ?? '') {
    case 'pages':
        $back = BASE_URL . 'views/admin/site.php';
        $before = $site->getSettings();
        $previousSlides = array_column(ask_home_slide_frames($before), 'file');
        $previousAbout = basename((string) ($before['about_image'] ?? ''));

        [$aboutFile, $aboutErr] = ask_store_image($_FILES['about_image'] ?? null, 'about');
        if ($aboutErr) {
            ask_form_error($aboutErr, [], $back);
        }
        $aboutNow = $previousAbout;
        if ($aboutFile) {
            $site->setSetting('about_image', $aboutFile);
            $aboutNow = $aboutFile;
        } elseif (!empty($_POST['remove_about'])) {
            $site->setSetting('about_image', null);
            $aboutNow = '';
        }

        $known = [
            'instagram' => 'social_instagram',
            'tiktok' => 'social_tiktok',
            'pinterest' => 'social_pinterest',
            'pintrest' => 'social_pinterest',
            'youtube' => 'social_youtube',
            'linkedin' => 'social_linkedin',
        ];
        foreach ($known as $settingKey) {
            $site->setSetting($settingKey, '');
        }
        [$pageIn, $pageErrors] = ask_validate([
            'about_title' => ['label' => 'Heading', 'max' => 200],
            'about_body' => ['label' => 'Bio', 'max' => 8000],
            'about_clients' => ['label' => 'Clients', 'max' => 2000],
            'press_names' => ['label' => 'Press', 'max' => 2000],
            'home_services' => ['label' => 'Services on the homepage', 'max' => 2000],
            'owner_timezone' => ['label' => 'Timezone', 'max' => 64],
        ]);
        $tz = $pageIn['owner_timezone'] ?? '';
        if ($tz !== '' && !in_array($tz, timezone_identifiers_list(), true)) {
            $pageErrors['owner_timezone'] = 'Timezone must be a valid zone, for example Africa/Accra.';
        }
        $extraLines = [];
        $socialKnown = [];
        foreach ((array) ($_POST['social_rows'] ?? []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = trim($row['label'] ?? '');
            $url = trim($row['url'] ?? '');
            if ($label === '' && $url === '') {
                continue;
            }
            if ($label === '' || $url === '') {
                $pageErrors['social_rows'] = 'Each social needs both a name and a URL.';
                continue;
            }
            if (mb_strlen($label) > 40) {
                $pageErrors['social_rows'] = 'Social names must be 40 characters or fewer.';
            }
            $url = ask_http_url($url);
            if ($url === '') {
                $pageErrors['social_rows'] = 'Social URLs must be valid web addresses.';
                continue;
            }
            $key = strtolower($label);
            if (isset($known[$key])) {
                $socialKnown[$known[$key]] = $url;
            } else {
                $extraLines[] = $label . ' | ' . $url;
            }
        }
        ask_reject($pageErrors, $back);
        foreach ($socialKnown as $settingKey => $url) {
            $site->setSetting($settingKey, $url);
        }
        $site->setSetting('social_extra', implode("\n", $extraLines));

        foreach (['about_title', 'about_body', 'about_clients', 'press_names',
                  'owner_timezone', 'home_services'] as $key) {
            $site->setSetting($key, $pageIn[$key] ?? '');
        }

        /* Homepage crossfade slides: keep posted order, apply removes/replaces, append new. */
        $removeSet = [];
        foreach ((array) ($_POST['slide_remove'] ?? []) as $rm) {
            $rm = basename((string) $rm);
            if ($rm !== '') {
                $removeSet[$rm] = true;
            }
        }

        $ordered = [];
        $posted = (array) ($_POST['slide_files'] ?? []);
        $postedX = (array) ($_POST['slide_x'] ?? []);
        $postedY = (array) ($_POST['slide_y'] ?? []);
        foreach ($posted as $i => $file) {
            $file = basename((string) $file);
            if ($file === '' || isset($removeSet[$file])) {
                continue;
            }
            $x = ask_clamp_percent($postedX[$i] ?? 50);
            $y = ask_clamp_percent($postedY[$i] ?? 50);
            $replaceKey = 'slide_replace_' . (int) $i;
            if (!empty($_FILES[$replaceKey]) && ($_FILES[$replaceKey]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                [$newName, $err] = ask_store_image($_FILES[$replaceKey], 'home');
                if ($err) {
                    ask_form_error($err, [], $back);
                }
                if ($newName) {
                    $file = $newName;
                    $x = 50;
                    $y = 50;
                }
            }
            $ordered[] = ['file' => $file, 'x' => $x, 'y' => $y];
        }

        if (!empty($_FILES['slide_new'])) {
            $bundle = $_FILES['slide_new'];
            $names = $bundle['name'] ?? [];
            if (!is_array($names)) {
                $names = [$names];
                $bundle = [
                    'name' => $names,
                    'type' => [$bundle['type'] ?? ''],
                    'tmp_name' => [$bundle['tmp_name'] ?? ''],
                    'error' => [$bundle['error'] ?? UPLOAD_ERR_NO_FILE],
                    'size' => [$bundle['size'] ?? 0],
                ];
            }
            foreach ($names as $i => $unused) {
                $one = [
                    'name' => $bundle['name'][$i] ?? '',
                    'type' => $bundle['type'][$i] ?? '',
                    'tmp_name' => $bundle['tmp_name'][$i] ?? '',
                    'error' => $bundle['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $bundle['size'][$i] ?? 0,
                ];
                [$newName, $err] = ask_store_image($one, 'home');
                if ($err) {
                    ask_form_error($err, [], $back);
                }
                if ($newName) {
                    $ordered[] = ['file' => $newName, 'x' => 50, 'y' => 50];
                }
            }
        }

        $site->setSetting('home_slides', json_encode(array_values($ordered)));
        /* Keep legacy hero_image as first slide for older fallbacks. */
        $site->setSetting('hero_image', $ordered[0]['file'] ?? '');

        $kept = array_column($ordered, 'file');
        foreach ($previousSlides as $oldFile) {
            if (!in_array($oldFile, $kept, true)) {
                ask_forget_image($oldFile);
            }
        }
        require_once __DIR__ . '/../classes/MediaClass.php';
        $media = new MediaClass();
        foreach ($media->namesWithPrefix('home_') as $name) {
            if (!in_array($name, $kept, true)) {
                ask_forget_image($name);
            }
        }
        foreach ($media->namesWithPrefix('about_') as $name) {
            if ($name !== $aboutNow) {
                ask_forget_image($name);
            }
        }
        ask_drop_previous_image($previousAbout, $aboutNow);

        ask_form_success($back, 'Page updated.');
        break;

    case 'portfolio':
        $id = (int) ($_POST['item_id'] ?? 0);
        $back = BASE_URL . 'views/admin/portfolio.php' . ($id ? '?edit=' . $id : '');
        [$in, $errors] = ask_validate([
            'title' => ['required' => true, 'label' => 'Title', 'max' => 200],
            'client' => ['label' => 'Client / context', 'max' => 200],
            'description' => ['label' => 'Description', 'max' => 5000],
            'video_url' => ['label' => 'Film link', 'max' => 500],
            'press_label' => ['label' => 'Publication', 'max' => 200],
            'press_url' => ['label' => 'Publication link', 'type' => 'url', 'max' => 500],
            'year_made' => ['label' => 'Year', 'type' => 'int', 'min' => 0, 'maxnum' => (int) date('Y')],
        ]);
        if (($in['year_made'] ?? 0) > 0 && (int) $in['year_made'] < 1950) {
            $errors['year_made'] = 'Year must be 1950 or later.';
        }
        if (($in['video_url'] ?? '') !== '' && video_embed_url($in['video_url']) === '') {
            $errors['video_url'] = 'That film link isn\'t a YouTube or Vimeo video address.';
        }
        ask_reject($errors, $back);
        $d = [
            'title' => $in['title'],
            'client' => $in['client'],
            'year_made' => (int) $in['year_made'],
            'description' => $in['description'],
            'video_url' => $in['video_url'],
            'press_label' => $in['press_label'],
            'press_url' => $in['press_url'],
            'behind_id' => (int) ($_POST['behind_id'] ?? 0),
            'is_active' => 1,
            'on_homepage' => !empty($_POST['on_homepage']),
        ];
        if ($d['press_url'] !== '' && $d['press_label'] === '') {
            $d['press_label'] = 'Featured elsewhere';
        }
        [$filename, $error, $orientation] = array_pad(ask_store_image($_FILES['image'] ?? null, 'work'), 3, null);
        if ($error) {
            ask_form_error($error, [], $back);
        }
        $id = $site->savePortfolioItem($id, $d);
        if ($filename) {
            $site->setPortfolioImage($id, $filename, $orientation);
        }
        foreach ((array) ($_POST['remove_frame'] ?? []) as $frameId) {
            $site->deletePortfolioFrame($frameId, $id);
        }
        $bundle = $_FILES['frames'] ?? null;
        if (is_array($bundle) && isset($bundle['name']) && is_array($bundle['name'])) {
            $existing = count($site->getPortfolioFrames($id));
            foreach ($bundle['name'] as $i => $original) {
                if (($bundle['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $one = [
                    'name' => $original,
                    'type' => $bundle['type'][$i] ?? '',
                    'tmp_name' => $bundle['tmp_name'][$i] ?? '',
                    'error' => $bundle['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $bundle['size'][$i] ?? 0,
                ];
                [$frameName, $frameError] = ask_store_image($one, 'work');
                if ($frameError) {
                    ask_form_error($frameError, [], $back);
                }
                if ($frameName) {
                    $site->addPortfolioFrame($id, $frameName, $existing);
                    $existing++;
                }
            }
        }
        $saved = $site->getPortfolioItem($id);
        if ($saved && trim((string) ($saved['image'] ?? '')) === '') {
            $framesNow = $site->getPortfolioFrames($id);
            if ($framesNow) {
                $site->setPortfolioImage($id, $framesNow[0]['image']);
            }
        }
        ask_form_success(BASE_URL . 'views/admin/portfolio.php', 'Portfolio saved.');
        break;

    case 'move_portfolio':
        $site->movePortfolioItem((int) ($_POST['item_id'] ?? 0), (int) ($_POST['dir'] ?? 0));
        ask_form_success(BASE_URL . 'views/admin/portfolio.php', 'Order saved.');
        break;

    case 'delete_portfolio':
        $site->deletePortfolioItem((int) ($_POST['item_id'] ?? 0));
        ask_form_success(BASE_URL . 'views/admin/portfolio.php', 'Removed from portfolio.');
        break;
}
ask_form_error('Unknown action.');
