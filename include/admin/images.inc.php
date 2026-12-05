<?php

declare(strict_types=1);

if (IN_serendipity !== true) {
    die ("Don't hack!");
}

if (!serendipity_checkPermission('adminImages')) {
    return;
}

/* IMAGE administration paranoia termination */
if (empty($serendipity['uploadPath']) || (strlen($serendipity['uploadPath']) > 1 && !str_ends_with($serendipity['uploadPath'], '/'))) {
    trigger_error('Whoops! Your serendipity "uploadPath" path variable was not found OR is empty OR its value is not allowed by criteria "x/". This is essential to not read and insert the complete blog or other wrong files into your MediaLibrary. This current operation was terminated to protect your system. The reason for this loss is unknown. Eventually you have to check your serendipity config database table or check the "path" section for the upload directory ("uploads/") and reset/submit the backend configuration. This error termination warning notice was thrown:<br>', E_USER_WARNING);
    return;
}

$data = array();

if (!is_object($serendipity['smarty'])) {
    serendipity_smarty_init();
}

// PLEASE: No non-terminated echo output here, before the switch, since that matters JS renaming alerts!

// unset adminAction type to default, if an image was bulkmoved and the origin page reloaded
if (!is_array($serendipity['POST']) && $serendipity['GET']['adminAction'] == 'multicheck') {
    unset($serendipity['GET']['adminAction']);
}
// Listens on GET hideSubdirFiles non simple filters to list items per directory, or include all sub directory items
if (empty($serendipity['GET']['hideSubdirFiles']) && empty($serendipity['COOKIE']['hideSubdirFiles'])) {
    $serendipity['GET']['hideSubdirFiles'] = 'no'; // default
}
if (!empty($serendipity['COOKIE']['hideSubdirFiles'])) {
    serendipity_restoreVar($serendipity['COOKIE']['hideSubdirFiles'], $serendipity['GET']['hideSubdirFiles']);
}
// CAST to INT - don't do on null
if (isset($serendipity['GET']['fid'])) {
    $serendipity['GET']['fid'] = (int) $serendipity['GET']['fid'];
}

// init all boolean Smarty variables to false
$data['case_doSync'] = $data['case_do_delete'] = false;
$data['case_do_multidelete'] = $data['case_delete'] = false;
$data['case_multidelete'] = $data['case_confirm_deletion'] = false;
$data['case_properties'] = $data['case_add'] = false;
$data['case_directoryDoDelete'] = $data['case_directoryEdit'] = false;
$data['case_directoryDelete'] = $data['case_directoryDoCreate'] = false;
$data['case_directoryCreate'] = $data['case_directorySelect'] = false;
$data['case_rotateCW'] = $data['case_rotateCCW'] = false;
$data['case_scale'] = $data['case_scaleSelect'] = false;
$data['showMLbutton'] = $data['case_default'] = false;
$data['case_changeProp'] = $data['closed'] = false;

$mediaExcludeDirs = array('CVS' => true, '.svn' => true, '.git' => true, '.v' => true); // the last is about Variations

switch ($serendipity['GET']['adminAction']) {

    case 'doSync':
        $data['case_doSync'] = true;
        $data['perm_adminImagesSync'] = true;
        // I don't know how it could've changed, but let's be safe.
        if (!serendipity_checkPermission('adminImagesSync')) {
            $data['perm_adminImagesSync'] = false;
            break;
        }

        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        @ignore_user_abort();

        // Keep in mind: this does not always actually mean "delete"...
        $deleteThumbs = false;
        if (isset($serendipity['POST']['deleteThumbs'])) {
            switch ($serendipity['POST']['deleteThumbs']) {
                case 'yes':
                    $deleteThumbs = true;
                    break;
                case 'check':
                    $deleteThumbs = 'checksize';
                    break;
                case 'convert':
                    $deleteThumbs = 'convert';
                    break;
                case 'build':
                    $deleteThumbs = 'variation';
                    break;
                case 'cleanup':
                    $deleteThumbs = 'purge'; // delete all variations
                    break;
            }
        }

        // guard clause - and force a strict check, since we want (bool)true to not touch this part!
        if ($deleteThumbs === 'convert') {
            $i = serendipity_convertThumbs();
            $data['print_SYNC_DONE'] = sprintf(SYNC_DONE, $i);
            $data['convertThumbs'] = true;
            flush();
            break; // stop here
        }
        // guard clause - ditto
        if ($deleteThumbs === 'variation') {
            $i = serendipity_generateVariations();
            $data['print_VARIATIONBUILDS_DONE'] = sprintf(SYNC_DONE, $i . ' (WebP / AVIF)');
            $data['buildVariation'] = true;
            flush();
            break; // stop here
        }
        // guard clause - ditto
        if ($deleteThumbs === 'purge') {
            $i = serendipity_purgeVariations($serendipity['serendipityPath'] . $serendipity['uploadPath']);
            $data['purgeVariation'] = true;
            flush();
            break; // stop here
        }

        // this is: Maintenance ML cleanup for sync
        $i = serendipity_syncThumbs($deleteThumbs);
        $data['print_SYNC_DONE'] = sprintf(SYNC_DONE, $i);
        flush();

        // this is: Maintenance ML re-generate for sync
        $i = serendipity_generateThumbs();
        $data['print_RESIZE_DONE'] = sprintf(RESIZE_DONE, $i);
        flush();
        break;

    case 'doSyncPurgeVariations':
        if (!serendipity_checkFormToken() || !serendipity_checkPermission('adminImagesDelete')) {
            break;
        }
        $i = serendipity_purgeVariations($serendipity['serendipityPath'] . $serendipity['uploadPath'], true);
        if ($i > 0){
            $serendipity['upgrade_variation_done'] = false;
            serendipity_set_config_var('upgrade_variation_done', 'false', 0);
        }
        $data['print_VARIATIONPURGE_DONE'] = sprintf(SYNC_DONE, $i . ' (WebP / AVIF)');
        $data['purgedVariations'] = true;
        break;

    case 'doDelete':
        if (!serendipity_checkFormToken() || !serendipity_checkPermission('adminImagesDelete')) {
            break;
        }

        $messages = array();
        $data['case_do_delete'] = true;
        $messages[] = serendipity_deleteImage((int) $serendipity['GET']['fid']);
        $messages[] = sprintf('<span class="msg_notice"><span class="icon-info-circled" aria-hidden="true"></span> ' . RIP_ENTRY . "</span>\n", $serendipity['GET']['fid']);

        $data['messages'] = $messages;
        unset($messages);
        break;

    case 'doMultiDelete':
        if (!serendipity_checkFormToken() || !serendipity_checkPermission('adminImagesDelete')) {
            break;
        }

        $messages = array();
        $parts = array_values(array_filter(
            array_map('intval', explode(',', (string) ($serendipity['GET']['id'] ?? ''))),
            static fn (int $id): bool => $id > 0
        ));

        if ($parts === []) {
            break;
        }

        $data['case_do_multidelete'] = true;
        foreach($parts AS $id) {
            $id = (int) $id;
            if ($id > 0) {
                $image = serendipity_fetchImageFromDatabase($id);
                $messages[] = serendipity_deleteImage($id);
                if (isset($image['id'])) {
                    $messages[] = sprintf('<span class="msg_notice"><span class="icon-info-circled" aria-hidden="true"></span> ' . RIP_ENTRY . "</span>\n", $image['id'] . ' - ' . htmlspecialchars($image['realname']));
                }
            }
        }
        $data['showML'] = showMediaLibrary();
        $data['messages'] = $messages;
        unset($messages);
        break;

    case 'delete':
        $file = serendipity_fetchImageFromDatabase((int) $serendipity['GET']['fid']);

        if (!is_array($file) || !serendipity_checkPermission('adminImagesDelete')
        || (!serendipity_checkPermission('adminImagesMaintainOthers') && $file['authorid'] != '0' && $file['authorid'] != $serendipity['authorid'])) {
            return;
        }

        $data['case_delete'] = true;
        if (!isset($serendipity['adminFile'])) {
            $serendipity['adminFile'] = 'serendipity_admin.php';
        }
        $abortLoc = $serendipity['serendipityHTTPPath'] . $serendipity['adminFile'] . '?serendipity[adminModule]=images';
        $newLoc   = $abortLoc . '&serendipity[adminAction]=doDelete&serendipity[fid]=' . $serendipity['GET']['fid'] . '&' . serendipity_setFormToken('url');
        $data['file']     = $file['name'] . '.' . $file['extension'];
        $data['abortLoc'] = $abortLoc;
        $data['newLoc']   = $newLoc;
        break;

    case 'multiselect':
        if (!serendipity_checkFormToken()) {
            return; // blank content page, but default token check parameter is presenting a XSRF message when false
        }
        if (!isset($serendipity['POST']['multiSelect']) || (empty($serendipity['POST']['multiSelect']) || !is_array($serendipity['POST']['multiSelect'])) && isset($_POST['gallery_insert'])) {
            echo '<div class="msg_notice"><span class="icon-attention-circled" aria-hidden="true"></span> ' . sprintf(MULTICHECK_NO_ITEM, htmlspecialchars(($_SERVER['HTTP_REFERER'] ?? ''), ENT_QUOTES | ENT_HTML401)) . '</div>'."\n";
            return; // blank content page exit
        }
        $_multiSelectImages = $serendipity['POST']['multiSelect'];
        unset($serendipity['POST']['multiSelect']);
        $files = [];
        foreach($_multiSelectImages AS $media_id) {
            $file = serendipity_fetchImageFromDatabase((int) $media_id);
            if (is_array($file)) {
                serendipity_prepareMedia($file);
                $file['props'] =& serendipity_fetchMediaProperties((int) $media_id);
                #if (is_object($serendipity['logger'])) { $serendipity['logger']->debug("ML_SELECTMULTIGALLERYITEMS: Images MediaProperties: " . print_r($file['props'],true)); }
                serendipity_plugin_api::hook_event('media_getproperties_cached', $file['props']['base_metadata'], $file['realfile']);
                // serendipity_fetchMediaProperties() returns either with subgroup key properties or without, by case having saved the media items properties page before. Do not trust viewed items, since they may be copy-placed EXIF data of the image itself not having been saved.
                $file['prop_imagecomment'] = htmlspecialchars(($file['props']['base_property']['ALL']['COMMENT1'] ?? ($file['props']['base_property']['COMMENT1'] ?? '')));
                $file['prop_alt']          = htmlspecialchars(($file['props']['base_property']['ALL']['ALT']      ?? ($file['props']['base_property']['ALT']      ?? '')));
                $file['prop_title']        = htmlspecialchars(($file['props']['base_property']['ALL']['TITLE']    ?? ($file['props']['base_property']['TITLE']    ?? '')));
                unset($file['props']); // we don't need this bloat, except the three above
                unset($file['thumb_header']); // img (encoded) header data will make json_encode() fail and return nothing
                unset($file['header']);
                $files[] = &$file;
            }
            unset($file); // keep this to prevail overwrite!!!!
        }
        $media['files'] = $files;
        unset($files);

        // Send information that the "picture" submit was requested and to add the mediaPictureSubmit() call
        $media['addMediaPictureSubmitFnc'] = ($_POST['picturerequest'] == '1') ? true : false;

        $media = array_merge($serendipity['POST'], $media);
        $jsmedia = json_encode($media); // image header(s) let the encoder fail to return nothing (see above)

        $media['supportsWebP'] = $serendipity['useWebPFormat'] ?? false; // for the galleryinsert template
        $media['supportsAVIF'] = $serendipity['useAvifFormat'] ?? false; // for the galleryinsert template
        $media['fast_select'] = true;

        $media = array_merge($serendipity['GET'], $media);
        $serendipity['smarty']->assignByRef('media', $media);
        $serendipity['smarty']->assignByRef('jsmedia', $jsmedia);
        echo $serendipity['smarty']->display('admin/media_gallery.tpl', $data);
        break;

    case 'multicheck':
        if (!serendipity_checkFormToken() || !serendipity_checkPermission('adminImagesDirectories')) {
            return; // blank content page, but default token check parameter is presenting a XSRF message when false
        }
        if (!isset($serendipity['POST']['multiCheck']) || (!is_array($serendipity['POST']['multiCheck']) && (isset($_POST['toggle_move']) || isset($_POST['toggle_delete'])))) {
            echo '<div class="msg_notice"><span class="icon-attention-circled" aria-hidden="true"></span> ' . sprintf(MULTICHECK_NO_ITEM, htmlspecialchars(($_SERVER['HTTP_REFERER'] ?? ''), ENT_QUOTES | ENT_HTML401)) . '</div>'."\n";
            return; // blank content page exit
        }
        if (is_array($serendipity['POST']['multiCheck']) && isset($serendipity['POST']['oldDir']) && empty($serendipity['POST']['newDir']) && isset($_POST['toggle_move'])) {
            echo '<div class="msg_notice"><span class="icon-attention-circled" aria-hidden="true"></span> ' . sprintf(MULTICHECK_NO_DIR, htmlspecialchars(($_SERVER['HTTP_REFERER'] ?? ''), ENT_QUOTES | ENT_HTML401)) . '</div>'."\n";
            return; // blank content page exit
        }
        // case bulk multimove (leave the faked oldDir being send as an empty dir string)
        if (isset($serendipity['POST']['oldDir']) && !empty($serendipity['POST']['newDir'])) {
            $messages = array();
            $multiMoveImages = $serendipity['POST']['multiCheck'];
            unset($serendipity['POST']['multiCheck']); // since used later for delete

            // oldDir is relative to Uploads/, since we can not specify a directory of a ML bulk move directly
            $nDir = htmlspecialchars((string)str_replace('//', '/', $serendipity['POST']['newDir'])); // relative to Uploads/
            // set and check for a given trailing slash! (see media directory renames)
            $nDir = (!empty($nDir) && $nDir != '/') ? rtrim($nDir, '/') . '/' : $nDir;
            // $nDir "set empty" check for the fake-named "uploadRoot" directory is done via functions_images.inc, since we need it for comparison checks before conversion

            if ($serendipity['POST']['oldDir'] != $nDir) {
                $i = 0;
                foreach($multiMoveImages AS $mkey => $move_id) {
                    $file = serendipity_fetchImageFromDatabase((int) $move_id);
                    $oDir = $file['path']; // this now is the exact oldDir path of this ID
                    $mMDr = serendipity_moveMediaDirectory($oDir, $nDir, 'file', (int) $move_id, $file);
                    ++$i;
                }
                $rDir = ($nDir == 'uploadRoot/') ? $serendipity['uploadHTTPPath'] : $serendipity['uploadHTTPPath'] . $nDir;
                if ($mMDr) {
                    $messages[] = sprintf('<span class="msg_success"><span class="icon-ok-circled" aria-hidden="true"></span> ' . $i . ' ' . MEDIA_DIRECTORY_MOVED . "</span>\n", serendipity_spotify($rDir));
                } else {
                    $messages[] = sprintf('<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> ' . MEDIA_DIRECTORY_MOVE_ERROR . "</span>\n", serendipity_spotify($rDir));
                }
            }
            $data['messages'] = $messages;
            unset($messages);
            // remember to return to last selected MediaLibrary directory
            serendipity_restoreVar($serendipity['COOKIE']['serendipity_only_path'], $serendipity['GET']['only_path']);
            // fall back
            $data['case_default'] = true;
            $data['showML'] = showMediaLibrary(true); // the true drives us back to selected directory :)
            break;
        }

        // case bulk multicheck delete
        $ids = [];
        $data['rip_image'] = [];
        foreach($serendipity['POST']['multiCheck'] AS $id) {
            $image = serendipity_fetchImageFromDatabase((int) $id);
            if (!is_array($image) || !isset($image['id'], $image['realname'])) {
                continue;
            }

            $ids[] = (int) $image['id'];
            $data['rip_image'][] = sprintf(
                DELETE_SURE,
                $image['id'] . ' - ' . htmlspecialchars($image['realname'])
            );
        }

        if ($ids === []) {
            break;
        }
        $data['case_multidelete'] = true;

        if (!isset($serendipity['adminFile'])) {
            $serendipity['adminFile'] = 'serendipity_admin.php';
        }
        $abortLoc = $serendipity['serendipityHTTPPath'] . $serendipity['adminFile'] . '?serendipity[adminModule]=images';
        $newLoc   = $serendipity['serendipityHTTPPath'] . $serendipity['adminFile'] . '?' . serendipity_setFormToken('url') . '&amp;serendipity[action]=admin&amp;serendipity[adminModule]=images&amp;serendipity[adminAction]=doMultiDelete&amp;serendipity[id]=' . implode(',', $ids);
        $data['case_confirm_deletion'] = true;
        $data['abortLoc'] = $abortLoc;
        $data['newLoc']   = $newLoc;
        break;

    case 'rename':
        $file = serendipity_fetchImageFromDatabase((int) $serendipity['GET']['fid']);

        if (LANG_CHARSET == 'UTF-8') {
            // yeah, turn on content to be a real utf-8 string, which it isn't at this point! Else serendipity_makeFilename() can not work!
            $serendipity['GET']['newname'] = mb_convert_encoding($serendipity['GET']['newname'], 'UTF-8', 'ISO-8859-1'); // string, to, from
        }
        $serendipity['GET']['newname'] = str_replace(' ', '_', $serendipity['GET']['newname']); // keep serendipity_uploadSecure(URL) whitespace convert behaviour, when using serendipity_makeFilename()
        $serendipity['GET']['newname'] = serendipity_uploadSecure(serendipity_makeFilename($serendipity['GET']['newname']), true);

        // Split the realfilename for an upcounted unique target name - simply following serendipity_imageAppend() approach
        list($filebase, $ext) = serendipity_parseFileName($serendipity['GET']['newname']);

        // Check ML DB realfiles for naming doubles
        $fx = serendipity_fetchImagesByName($filebase);
        // check for same name rename and force a stop
        if (isset($fx['name']) && $fx['name'] === $serendipity['GET']['newname']) {
            $file = '<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> ' . ERROR_FILE_EXISTS . "</span>\n";
            echo $file;
        }
        if (!is_array($file) || !serendipity_checkFormToken() || !serendipity_checkPermission('adminImagesDelete')
        || (!serendipity_checkPermission('adminImagesMaintainOthers') && $file['authorid'] != '0' && $file['authorid'] != $serendipity['authorid'])) {
            // yeah, it sucks..., but there is no easy way to put out a permission failed message into the js stream, which is processed either or.
            return;
        }
        // since this is a javascript action only, all event success/error action messages have moved into js
        serendipity_moveMediaDirectory(null, $serendipity['GET']['newname'], 'file', $serendipity['GET']['fid'], $file);
        break;

    case 'changeProperties':
        if (!serendipity_checkFormToken() || !serendipity_checkPermission('adminImagesAdd')) {
            return;
        }

        $data['case_changeProp'] = true;
        $messages = array();
        // $serendipity['POST']['mediaFormat'] is a permissive array - NOT for EDITOR users
        if (isset($serendipity['POST']['adminSubAction']) && $serendipity['POST']['adminSubAction'] == 'properties') {
            if (isset($serendipity['POST']['mediaFormat']) && $serendipity['POST']['mediaFormat'][0]['oldMime'] != $serendipity['POST']['mediaFormat'][0]['newMime']
            &&  $serendipity['POST']['mediaDirectory'][0]['oldDir'] != $serendipity['POST']['mediaDirectory'][0]['newDir']) {
                echo '<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> ' . ERROR_SELECTION . "</span>\n";
                break;
            }
            // PROPERTIES CHANGE SUB CASE: image format convert/rename extension
            if (isset($serendipity['POST']['mediaFormat']) && $serendipity['POST']['mediaFormat'][0]['oldMime'] != $serendipity['POST']['mediaFormat'][0]['newMime']
            && serendipity_checkPermission('adminImagesDelete') && serendipity_checkPermission('adminImagesMaintainOthers')) {
                // fetch file
                $file = serendipity_fetchImageFromDatabase((int) $serendipity['POST']['mediaProperties'][0]['image_id']);
                // convert file format and all relevant follow-up actions, which are real file change, real file thumb change, database changes, entry changes, ep cache changes, staticpage changes
                if (false === serendipity_convertImageFormat($file, $serendipity['POST']['mediaFormat'][0]['oldMime'], $serendipity['POST']['mediaFormat'][0]['newMime'])) {
                    echo '<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> ' . FORMAT_NOT_ALLOWED . "</span>\n";
                    break;
                }
            }
            // properties default on save
            serendipity_restoreVar($serendipity['COOKIE']['serendipity_only_path'], $serendipity['GET']['only_path']); // restore last set directory path, see true parameter
            $properties        = serendipity_parsePropertyForm();
            $image_id          = $properties['image_id'];
            $data['showML']    = showMediaLibrary(true); // the true drives us back to selected ...
            $propdone          = sprintf(MEDIA_PROPERTIES_DONE, $image_id);
            $data['messages']  = '<span class="msg_success"><span class="icon-ok-circled" aria-hidden="true"></span> '.DONE.'! ' . $propdone . "</span>\n";
        }
        break;

    case 'properties':
        $data['case_properties'] = true;
        $new_media = array(array('image_id' => $serendipity['GET']['fid']));
        echo serendipity_showPropertyForm($new_media);
        break;

    // add single image variations per image
    case 'variations':
        if (serendipity_generateVariations($serendipity['GET']['fid'])) {
            $data['messages'] = '<span class="msg_success"><span class="icon-ok-circled" aria-hidden="true"></span> ' . SYNC_OPTION_BUILDVARIATIONS . ' (#'.htmlspecialchars((string) $serendipity['GET']['fid']) . '). ' . DONE.'! ' . "</span>\n";
        } else {
            $data['messages'] = '<div class="msg_notice"><span class="icon-attention-circled" aria-hidden="true"></span> Generating additional variations by this image not possible or available!' . "</span>\n";
        }
        break;

    case 'doDeleteVariations':
        if (!serendipity_checkFormToken() || !serendipity_checkPermission('adminImagesDelete')) {
            break;
        }

        $data['messages'] = serendipity_deleteImageVariations($serendipity['GET']['fid']);
        break;

    case 'add':
        if (!serendipity_checkFormToken() || !serendipity_checkPermission('adminImagesAdd')) {
            return;
        }
        $data['case_add'] = true;

        $new_media  = array();
        $messages   = array();
        $authorid   = 0; // Only use access-control based on media directories, not images themselves
        $messages[] = '<span class="msg_notice"><span class="icon-info-circled" aria-hidden="true"></span> ' . ADDING_IMAGE . "</span>\n";
        $_imageurl  = htmlspecialchars(($serendipity['POST']['imageurl'] ?? ''));

        // First find out whether to fetch a download hotlink or accept an upload file
        $pattern = '~^(?:ht|f)tps?://[a-z0-9.-_\/](?:(?!.{3}+\?|#|\+).)+\.(?:jpe?g|png|gif|webp)~Ui'; // each protocol, a negative look behind to not match malicious URIs and the 4 most common img extensions
        if ($_imageurl != '' && $_imageurl != 'http://' && preg_match($pattern, $_imageurl)) {
            // case DOWNLOAD file
            if (!empty($serendipity['POST']['target_filename'][2])) {
                // Faked hidden form 2 when submitting with JavaScript
                $tfile   = $serendipity['POST']['target_filename'][2];
                $tindex  = 2;
            } elseif (!empty($serendipity['POST']['target_filename'][1])) {
                // Fallback key when not using JavaScript
                $tfile   = $serendipity['POST']['target_filename'][1];
                $tindex  = 1;
            } else {
                $tfile   = $_imageurl;
                $tindex  = 1;
            }

            $tfile = str_replace(' ', '_', basename($tfile)); // keep serendipity_uploadSecure(URL) whitespace convert behaviour, when using serendipity_makeFilename()
            $lastd = strrpos($tfile, '.');
            $tfile = str_replace('.', '-', substr($tfile, 0, $lastd)) . substr($tfile, $lastd); // Replace possible filename dots by a hyphen
            $tfile = serendipity_uploadSecure(serendipity_makeFilename($tfile));

            if (serendipity_isActiveFile($tfile)) {
                $messages[] = '<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> ' . ERROR_FILE_FORBIDDEN . " <strong>$tfile</strong></span>\n";
                break;
            }

            $serendipity['POST']['target_directory'][$tindex] = serendipity_uploadSecure($serendipity['POST']['target_directory'][$tindex], true, true);
            $target = $serendipity['serendipityPath'] . $serendipity['uploadPath'] . $serendipity['POST']['target_directory'][$tindex] . $tfile;

            if (!serendipity_checkDirUpload($serendipity['POST']['target_directory'][$tindex])) {
                $messages[] = '<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> ' . PERM_DENIED . "</span>\n";
                return;
            }

            // Split the realfilename for an upcounted unique target name - simply following serendipity_imageAppend() approach
            list($filebase, $ext) = serendipity_parseFileName($tfile);

            // Check ML DB realfiles for naming doubles
            $cnum = serendipity_fetchImagesByName($filebase.'%', true);

            if ($cnum !== false) {
                // Simplified serendipity_imageAppend() approach to avoid having duplicate filenames regardless where located in the physical ML
                if ($cnum[0] > 20) {
                    $target = $serendipity['serendipityPath'] . $serendipity['uploadPath'] . $serendipity['POST']['target_directory'][$tindex] . $filebase . md5(time() . $filebase) . (empty($ext) ? '' : '.' . $ext);
                    $tfile = $filebase . md5(time() . $filebase) . (empty($ext) ? '' : '.' . $ext); // build new tfile and realname reference
                } else if ($cnum[0] > 0) {
                    $target = $serendipity['serendipityPath'] . $serendipity['uploadPath'] . $serendipity['POST']['target_directory'][$tindex] . $filebase . $cnum[0] . (empty($ext) ? '' : '.' . $ext);
                    $tfile = $filebase . $cnum[0] . (empty($ext) ? '' : '.' . $ext); // build new tfile and realname reference
                }
            }

            $realname = $tfile;
            if (file_exists($target)) {
                $messages[] = '<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> ' . $target . ' - ' . ERROR_FILE_EXISTS_ALREADY . "</span>\n";
                $realname = serendipity_imageAppend($tfile, $target, $serendipity['serendipityPath'] . $serendipity['uploadPath'] . $serendipity['POST']['target_directory'][$tindex]);
            }

            if (!serendipity_url_allowed($_imageurl)) {
                $messages[] = sprintf('<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> ' . REMOTE_FILE_INVALID . "</span>\n", $_imageurl);
            } else {
                // Try to get the URL
                try {
                    $fContent = serendipity_request_url($_imageurl, addData: 'image');
                    if (!isset($serendipity['last_http_request']) || $serendipity['last_http_request']['responseCode'] != '200') {
                        throw new Exception("Something wrong with responseCode: {$serendipity['last_http_request']['responseCode']}?");
                    } else {
                        if ($serendipity['POST']['imageimporttype'] == 'hotlink') {
                            $tempfile = $serendipity['serendipityPath'] . $serendipity['uploadPath'] . 'hotlink_' . time();
                            $fp = fopen($tempfile, 'w');
                            fwrite($fp, $fContent);
                            fclose($fp);

                            $image_id = @serendipity_insertHotlinkedImageInDatabase($tfile, $_imageurl, $authorid, null, $tempfile);
                            if ($image_id > 0) {
                                $messages[] = sprintf('<span class="msg_success"><span class="icon-ok-circled" aria-hidden="true"></span> ' . HOTLINK_DONE . "</span>\n", $_imageurl, $tfile);
                                serendipity_plugin_api::hook_event('backend_image_addHotlink', $_imageurl);
                            } else {
                                $messages[] = '<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> HOTLINK '.$_imageurl . "($tfile) failed.</span>\n";
                            }
                        } else {
                            $fp = fopen($target, 'w');
                            fwrite($fp, $fContent);
                            fclose($fp);

                            $messages[] = sprintf('<span class="msg_success"><span class="icon-ok-circled" aria-hidden="true"></span> ' . FILE_FETCHED . "</span>\n", $_imageurl , $tfile . '');

                            // Prep for full file Variations
                            $info = pathinfo($tfile);
                            if (!isset($info['extension'])) {
                                $messages[] = '<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> File extension missing or failed!</span>'."\n";
                                $info['extension'] = '';
                            }
                            // Create ORIGIN TARGET full file Variations, if file is supported to have Variations!
                            if (in_array(strtoupper(explode('/', serendipity_guessMime($info['extension']))[1]), serendipity_getSupportedFormats())) {
                                $messages = serendipity_createFullFileVariations($target, $info, $messages);
                            }

                            if (serendipity_checkMediaSize($target)) {
                                $thumbs = array(array(
                                    'thumbSize' => $serendipity['thumbSize'],
                                    'thumb'     => $serendipity['thumbSuffix']
                                ));
                                serendipity_plugin_api::hook_event('backend_media_makethumb', $thumbs, $target); // addData target added to support the responsiveimage event plugin

                                // is one run only
                                foreach($thumbs AS $thumb) {
                                    // Create thumbnail
                                    if ($created_thumbnail = serendipity_makeThumbnail($tfile, $serendipity['POST']['target_directory'][$tindex], (int) $thumb['thumbSize'], $thumb['thumb'])) {
                                        $messages[] = sprintf('<span class="msg_success"><span class="icon-ok-circled" aria-hidden="true"></span> ' . THUMB_CREATED_DONE . "</span>\n", "<em class=\"media_msg v\">{$thumb['thumb']}</em> &#8660; <em class=\"media_msg v\">$tfile</em>");
                                    }
                                }

                                // Insert into database
                                $image_id = serendipity_insertImageInDatabase($tfile, $serendipity['POST']['target_directory'][$tindex], $authorid, null, $realname);
                                serendipity_plugin_api::hook_event('backend_image_add', $target, array('image_id' => $image_id));
                                $new_media[] = array(
                                    'image_id'          => $image_id,
                                    'target'            => $target,
                                    'created_thumbnail' => $created_thumbnail
                                );
                            }
                        }
                    }
                } catch (\Throwable $t) {
                    $messages[] = sprintf('<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> ' . REMOTE_FILE_NOT_FOUND . ". Status returned is: \"{$serendipity['last_http_request']['responseCode']}\".</span>\n", $_imageurl);
                }
            }
        } else {
            if (!is_array($_FILES['serendipity']['name']['userfile']) || empty($_FILES['serendipity']['name']['userfile'][1])) {
                $messages[] = '<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> ' . ERROR_SOMETHING . "</span>\n";
                $data['messages'] = $messages;
                unset($messages);
                break;
            }

            // case UPLOAD file(s)
            foreach($_FILES['serendipity']['name']['userfile'] AS $idx => $uploadfiles) {
                if (! is_array($uploadfiles)) {
                    $uploadfiles = array($uploadfiles);
                }

                $uploadFileCounter = -1;
                foreach($uploadfiles AS $uploadfile) {
                    $uploadFileCounter++;
                    $target_filename = $serendipity['POST']['target_filename'][$idx] ?? null;
                    $uploadtmp = $_FILES['serendipity']['tmp_name']['userfile'][$idx];
                    if (is_array($uploadtmp)) {
                        $uploadtmp = $uploadtmp[$uploadFileCounter];
                    }
                    if (!empty($target_filename)) {
                        $tfile = $target_filename;
                    } elseif (!empty($uploadfile)) {
                        $tfile = $uploadfile;
                    } else {
                        // skip empty array
                        continue;
                    }

                    // fetch string|array conversion cases for multi file uploads
                    $uploadtmp  = is_array($uploadtmp)  ? $uploadtmp[0]  : $uploadtmp;  // the servers tmp file
                    $uploadfile = is_array($uploadfile) ? $uploadfile[0] : $uploadfile; // the name to bail out / upload
                    $tfile      = is_array($tfile)      ? $tfile[0]      : $tfile;      // the (template) real blog file

                    $tfile = str_replace(' ', '_', basename($tfile)); // keep serendipity_uploadSecure(URL) whitespace convert behaviour, when using serendipity_makeFilename()
                    $lastd = strrpos($tfile, '.');
                    $lastd = (false === $lastd) ? 0 : $lastd; // avoid possible substr errors on false
                    $tfile = str_replace('.', '-', substr($tfile, 0, $lastd)) . substr($tfile, $lastd); // Replace possible filename dots by a hyphen
                    $tfile = htmlspecialchars($tfile); // needed to prevent ability for uploader to inject javascript https://github.com/s9y/Serendipity/commit/f295a3b123bd7840ae65ccb2050ee93e5fbbcd93#diff-96c5729a7a3cb8af240c8d9fee9f023fR
                    $tfile = serendipity_uploadSecure(serendipity_makeFilename($tfile));

                    if (serendipity_isActiveFile($tfile)) {
                        $messages[] = '<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> ' . ERROR_FILE_FORBIDDEN . " <strong>$tfile</strong></span>\n";
                        continue;
                    }

                    // Avoid uploading images files without extensions, which quite often is done on Macs, since that is bad for the MediaLibrary Management
                    $tmpfileinfo = @serendipity_getImageSize($uploadtmp);
                    if (empty(strtolower(pathinfo($tfile, PATHINFO_EXTENSION)))
                    && $tmpfileinfo[0] > 0 && $tmpfileinfo[1] > 0 /* check width and height */
                    && in_array($tmpfileinfo[2], [IMAGETYPE_BMP, IMAGETYPE_GIF, IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_TIFF_II, IMAGETYPE_TIFF_MM, IMAGETYPE_WEBP, IMAGETYPE_AVIF])) {
                        $ext = explode('/', $tmpfileinfo['mime']);
                        $tfile = $tfile . '.' . $ext[1];
                    }

                    $serendipity['POST']['target_directory'][$idx] = isset($serendipity['POST']['target_directory'][$idx])
                                                                        ? serendipity_uploadSecure($serendipity['POST']['target_directory'][$idx], true, true)
                                                                        : null;

                    if (!serendipity_checkDirUpload($serendipity['POST']['target_directory'][$idx])) {
                        $messages[] = '<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> ' . PERM_DENIED . "</span>\n";
                        continue;
                    }

                    // last chance to lower the upload file extension part
                    $info = pathinfo($tfile);
                    if (!isset($info['extension'])) {
                        echo '<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> File extension missing or failed!</span>'."\n";
                        $info['extension'] = '';
                    }
                    $tfile  = $info['filename'] . '.' . strtolower($info['extension']);

                    $target = $serendipity['serendipityPath'] . $serendipity['uploadPath'] . $serendipity['POST']['target_directory'][$idx] . $tfile;

                    // Split the realfilename for an upcounted unique target name - simply following serendipity_imageAppend() approach
                    list($filebase, $ext) = serendipity_parseFileName($tfile); // may get refactored/combined with $info later

                    // Check ML DB realfiles for naming doubles
                    $cnum = serendipity_fetchImagesByName($filebase.'%', true);

                    // Simplified serendipity_imageAppend() approach to avoid having duplicate filenames regardless where located in the physical ML
                    if (isset($cnum[0]) && $cnum[0] > 20) {
                        $target = $serendipity['serendipityPath'] . $serendipity['uploadPath'] . $serendipity['POST']['target_directory'][$idx] . $filebase . md5(time() . $filebase) . (empty($ext) ? '' : '.' . $ext);
                        $tfile = $filebase . md5(time() . $filebase) . (empty($ext) ? '' : '.' . $ext); // build new tfile and realname reference
                    } else if (isset($cnum[0]) && $cnum[0] > 0) {
                        $target = $serendipity['serendipityPath'] . $serendipity['uploadPath'] . $serendipity['POST']['target_directory'][$idx] . $filebase . $cnum[0] . (empty($ext) ? '' : '.' . $ext);
                        $tfile = $filebase . $cnum[0] . (empty($ext) ? '' : '.' . $ext); // build new tfile and realname reference
                    }

                    $realname = $tfile;
                    if (file_exists($target)) {
                        $messages[] = '<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> ' . $target . ' - ' . ERROR_FILE_EXISTS_ALREADY . "</span>\n";
                        $realname   = serendipity_imageAppend($tfile, $target, $serendipity['serendipityPath'] . $serendipity['uploadPath'] . $serendipity['POST']['target_directory'][$idx]); // tfile & target referenced
                    }

                    // Accept file
                    if (is_uploaded_file($uploadtmp) && serendipity_checkMediaSize($uploadtmp) && move_uploaded_file($uploadtmp, $target)) {
                        $uploadfile = htmlspecialchars($uploadfile); // @see $tfile L 439 - and we DO WANT the ORIGIN NAME here!
                        $messages[] = sprintf('<span class="msg_success"><span class="icon-ok-circled" aria-hidden="true"></span> ' . FILE_UPLOADED . "</span>\n", "<em class=\"media_msg o\">$uploadfile</em>", "<em class=\"media_msg t\">$target</em>");
                        @umask(0000);
                        @chmod($target, 0664);

                        // I KNOW. WAY TOO LOOONG... But it helps to clear and remember all adventures on my way...  ;-)
                        // Here the target is created and the uploaded image has moved from /temp to /uploads. The next follow-up tasks do create all kind of variants and save the image data to DB.
                        // ... WHAT is the main problem here..?
                        // Imagine you have a smartphone shot image taken in portrait form. It internally sizes wrong outlined vice versa as width : 4000 and height : 1846,
                        // but HAS an EXIF orientation of portrait (6 or 8). The displaying programm (in our case the browser) reads and displays "Portrait".
                        // The Upload happens as is, but then will do the following:
                        //  - The uploaded (jpg or tiff) file orients fine as portrait because it is the untouched origin and the browser render display probably reads "portrait"
                        //    and then turns it correct when to be displayed.
                        //  - But all further direct Styx resizing or formatting variants, which are ALL thumb formats and the (webp, avif) variations from this uploaded origin file,
                        //    will be created and displayed as a landscape format oriented at the W/H sizes. Then even the database added dimension pixel measures for the width and the height are wrong.
                        // This is nothing that should exist. When it is WRONG, it should be WRONG for all (so to be fixed later on), OR exist and display in the right mode in all existent pleasures.
                        // Pre-resized images by Programms on User-Side (or the Serendpity JS Upload resizer) in most cases just remove the EXIF data and so the upload with all variants
                        // behaves consistent.
                        // We - DO NEED - consistency to NOT run into problems when different variant data is displayed, outlined as size "whatever", or when we scale and rotate images.
                        // This is what - "correctImageOrientation" - is doing, based on the capability of the used image Library (GDLib, ImageMagick Binary or Imagick Module):
                        //  - It reads the EXIF data if the image has it in the Metadata and then rewrites (rotates or flips) the upload first image to the correct orientation.
                        //  - And in case it does with success:
                        //              - the GDlib purges the EXIF Metadata,
                        //              - and the ImageMagick CLI/EXT Variants sort of keep or better say rewrites the EXIF data:
                        //                          - the ImageMagick Binary and the Imagick Module both reset it to the default (1) orientation,
                        //                            which later in the Serendipity image properties is read-out as "landscape" orientation, even when now a consistent portrait image.
                        //                            And we have learned from the GD mimic that is is really mandatory to reset it to the default (1) orientation.
                        //                          - Both reset most of the GROUPED properties except some single properties, and just set an "exif:*" prefix group. 
                        //                            They still have the wrong dimensions in "Exif Image Height" : 1846 and "Exif Image Width" : 4000 which are PixelXDimension and PixelYDimension,
                        //                            but DO NOW have set a correct "Image Width" : 1846, "Image Height" : 4000 and "Image Size" : 1846x4000 (example read out by exiftool).
                        // There is a forum thread under https://jqmagick.imagemagick.org/discourse-server/viewtopic.php?t=27037 which takes these different sets into account.
                        // It was promised to have this inconsistency looked up for later improvement but this was 2015 and we now have 2026...
                        // Conclusion is to either better remove the EXIF data to not have such inconsistencies, as many programs or libraries do, or have to live with it.

                        // Check digital camera images EXIF rotation needs, then ...
                        // set and save the image with a quality by size
                        //  * do quality compression on exact rotation case [3, 6, 8],
                        //  * do quality compression on uncased orientation flips [2, 4, 5, 7] for the ORIGIN
                        //  * do quality compression on normal orientation [1] for the ORIGIN
                        //  * do quality compression on no EXIF for the ORIGIN
                        // do quality compression for other filetypes [ToDo: Tiff may have EXIF too], PNG needs a special compression rate, etc. JPG2000....

                        // Flip and/or rotate the virgin uploaded target file auto-oriented to the EXIF orientation regarded to dimensions of the origin JPG/JPEG files
                        if ($serendipity['magick'] !== true) {
                            // if the file is re-written it will additionally be saved "quality optimized" by BPP size - (...including the follow-up format variations)
                            serendipity_correctImageOrientationGD($target); // GD rotate and write a new file - w/o EXIF Metadata after saved with imagejpeg() !
                        } else {
                            if (function_exists("exif_imagetype")) {
                                $type = exif_imagetype($target); // normally this
                            } else {
                                $type = getimagesize($target)[2]; // as fallback; could as well be serendipity_getImageSize
                            }
                            $type ??= null;

                            // ToDo: Tiff EXIF case
                            if (function_exists('exif_read_data') && $type === IMAGETYPE_JPEG) {
                                $mime = 'image/jpeg';
                                $pass   = [ $serendipity['convert'], ['-auto-orient'], [], [], -1, -1 ]; // rotate image, shot by a non-default orientation and use the optimized default quality
                                // Check Imagick module extension vs binary CLI usage
                                // ImageMagick's -auto-orient performs the transform on the pixel data and then resets the EXIF orientation to Normal (1).
                                if (serendipity_checkImagickAsModule()) {
                                    $result = serendipity_passToModule($mime, $target, $target, $pass);
                                    if (is_array($result) && $result[0] == 0) {
                                        if (is_object($serendipity['logger'])) {
                                            $logtag = 'ML_FIXORIENTATION::';
                                            $serendipity['logger']->debug("\n" . str_repeat(" <<< ", 10) . "DEBUG START ML images.inc SEPARATOR" . str_repeat(" <<< ", 10) . "\n");
                                            $serendipity['logger']->debug("L_".(__LINE__ - 5).":: $logtag UPLOAD On EXIF transformation From/To: $target");
                                            $serendipity['logger']->debug("ImageMagick (MOD) EXIF orientation fix succeeded: {$result[2]}");
                                        }
                                    }
                                } else {
                                    // If the file is re-written it will be saved "quality optimized" by size - this needed -quality 0 for none = auto quality optimized and compression
                                    $result = serendipity_passToCMD($mime, $target, $target, $pass);
                                    if (is_array($result) && $result[0] == 0) {
                                        if (is_object($serendipity['logger'])) {
                                            $logtag = 'ML_FIXORIENTATION::';
                                            $serendipity['logger']->debug("\n" . str_repeat(" <<< ", 10) . "DEBUG START ML images.inc SEPARATOR" . str_repeat(" <<< ", 10) . "\n");
                                            $serendipity['logger']->debug("L_".(__LINE__ - 5).":: $logtag UPLOAD On EXIF transformation From/To: $target");
                                            $serendipity['logger']->debug("ImageMagick (CLI) EXIF orientation fix succeeded: {$result[2]}");
                                        }
                                    }
                                }
                            }
                        }

                        if (is_object($serendipity['logger'])) { $serendipity['logger']->debug("\n" . str_repeat(" <<< ", 10) . "DEBUG START ML case UPLOAD file(s) CREATE VARIATIONS SEPARATOR" . str_repeat(" <<< ", 10) . "\n"); }

                        // Create ORIGIN TARGET full file Variations, if file is supported to have Variations!
                        if (in_array(strtoupper(explode('/', serendipity_guessMime($info['extension']))[1]), serendipity_getSupportedFormats())) {
                            $messages = serendipity_createFullFileVariations($target, $info, $messages);
                        }

                        // Special case ORIGIN is a WebP file upload and we DO want to have the full AVIF variation
                        // AVIF case - NOT with animated GIF/WEBP conversions since this is a waste of CPU time for the result of a static AVIF (when in bundle with an animated webP variation)
                        if (strtolower($info['extension']) === 'webp') {
                            $isAnimated = $serendipity['magick'] !== true ? false : 1 !== serendipity_getAnimationFrameCount($target); // GD case no check - declare as static image
                            if (!$isAnimated && $serendipity['useAvifFormat']) {
                                $crtby ??= serendipity_checkImagickAsModule() ? 'MOD' : 'CLI';
                                $variat = serendipity_makeImageVariationPath($target, 'avif');
                                $debug = false; // DEV: Enable on the fly-debug to log debug
                                $result = serendipity_convertToAvifFormat($target, $variat['filepath'], $variat['filename'], 'image/avif', false);
                            } else {
                                $result = null;
                            }

                            if (is_array($result)) {
                                // capture GD result
                                $_relative_result_outfile = str_replace($serendipity['serendipityPath'] . $serendipity['uploadPath'], '', $result[1]);
                                // capture IM (CLI) result ($out) array
                                $_vname = str_replace('"', '', substr($result[2], strpos($result[2], "+profile 'exif,iptc,comment' ") + 29));
                                if (in_array(strrchr($_vname, '.'), ['.webp', '.avif']) && empty($_relative_result_outfile)) {
                                    $_relative_result_outfile = str_replace(['"', $serendipity['serendipityPath'] . $serendipity['uploadPath']], '', $_vname);
                                }
                                // catch Imagick (MOD) success return case to return the relative path w/ file instead
                                if (is_array($_relative_result_outfile) && $_relative_result_outfile[0] == 'Imagick: success') {
                                    $_relative_result_outfile = str_replace($serendipity['serendipityPath'], '', $variat['filepath']) . '.v/' . $variat['filename'];
                                }
                                $_relative_result_outfile = is_array($_relative_result_outfile) ? $_relative_result_outfile[0] : $_relative_result_outfile;
                                // DO NOT if empty
                                if (!empty($_relative_result_outfile)) {
                                    $messages[] = '<span class="msg_success"><span class="icon-ok-circled" aria-hidden="true"></span> AVIF image format variation \'<em class="media_msg v">'.$_relative_result_outfile."</em>' created!</span>\n";
                                }
                                if ($result[0] == 0) {
                                    if (is_string($result[1])) {
                                        if ($debug) { $serendipity['logger']->debug("ML_CREATEVARIATION: GD Image AVIF format creation success {$result[2]} from $target | " . DONE); }
                                    } else {
                                        if ($debug) { $serendipity['logger']->debug("ML_CREATEVARIATION: ImageMagick {$crtby} Image AVIF format creation success {$result[2]} from $target | " . DONE); }
                                    }
                                }
                            }
                        }

                        $thumbs = array(array(
                            'thumbSize' => $serendipity['thumbSize'],
                            'thumb'     => $serendipity['thumbSuffix']
                        ));
                        serendipity_plugin_api::hook_event('backend_media_makethumb', $thumbs, $target);

                        // is one run only
                        foreach($thumbs AS $thumb) {
                            // Create thumbnail
                            if ($created_thumbnail = serendipity_makeThumbnail($tfile, $serendipity['POST']['target_directory'][$idx], (int) $thumb['thumbSize'], $thumb['thumb'])) {
                                $messages[] = sprintf('<span class="msg_success"><span class="icon-ok-circled" aria-hidden="true"></span> ' . THUMB_CREATED_DONE . "</span>\n", "<em class=\"media_msg v\">{$thumb['thumb']}</em> &#8660; <em class=\"media_msg v\">$uploadfile</em>");
                            }
                        }

                        // Insert into database
                        $image_id = serendipity_insertImageInDatabase($tfile, $serendipity['POST']['target_directory'][$idx], $authorid, null, $realname);
                        serendipity_plugin_api::hook_event('backend_image_add', $target, $created_thumbnail);
                        $new_media[] = array(
                            'image_id'          => $image_id,
                            'target'            => $target,
                            'created_thumbnail' => $created_thumbnail
                        );

                    } else {
                        // necessary for the ajax-uploader to show upload errors
                        header("Internal Server Error", true, 500);
                        $messages[] = '<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> ' . ERROR_UNKNOWN_NOUPLOAD . "</span>\n";
                    }
                }
            }
        }

        if (isset($_REQUEST['go_properties'])) {
            $serendipity['GET']['adminAction'] = 'properties'; // sets metaActionBar false in serendipity_showMedia() build $media array
            echo serendipity_showPropertyForm($new_media);
        } else {
            $hidden = array(
                'author'   => $serendipity['serendipityUser'],
                'authorid' => $serendipity['authorid']
            );

            foreach($new_media AS $nm) {
                serendipity_insertMediaProperty('base_hidden', '', (int) $nm['image_id'], $hidden);
            }
            $data['showML'] = showMediaLibrary(true);
        }
        $data['messages'] = $messages;
        unset($messages);
        break;

    case 'directoryDoDelete':
        if (!serendipity_checkFormToken() || !serendipity_checkPermission('adminImagesDirectories')) {
            return;
        }

        $data['case_directoryDoDelete'] = true;
        $vlddir = serendipity_uploadSecure($serendipity['GET']['dir'], true); // returns a valid directory name
        $vdpath = $serendipity['serendipityPath'] . $serendipity['uploadPath'] . $vlddir;
        if (is_dir($vdpath)) {
            if (!is_writable($vdpath)) {
                $data['print_DIRECTORY_WRITE_ERROR'] = sprintf(DIRECTORY_WRITE_ERROR, "<span class=\"msg-spot\">$vlddir</span>");
            } else {
                ob_start();
                // Directory exists and is writable. Now dive within subdirectories and nuke them all
                serendipity_nukePath($serendipity['serendipityPath'] . $serendipity['uploadPath'], $vlddir, (isset($serendipity['POST']['nuke']) ? true : false));
                $data['ob_serendipity_nukePath'] = ob_get_contents();
                ob_end_clean();
                serendipity_cleanCache(); // directoryDoDelete
           }
        } else {
            $data['print_ERROR_NO_DIRECTORY'] = sprintf(ERROR_NO_DIRECTORY, "<span class=\"msg-spot\">$vlddir</span>");
        }

        serendipity_plugin_api::hook_event('backend_directory_delete', $vlddir);
        break;

    case 'directoryEdit':
        if (!serendipity_checkPermission('adminImagesDirectories')) {
            return;
        }

        $data['case_directoryEdit'] = true;
        $data['closed'] = true;

        $use_dir   = serendipity_uploadSecure($serendipity['GET']['dir']);
        $checkpath = array(
            array(
                'relpath' => $use_dir
            )
        );

        if (!serendipity_directoryACL($checkpath, 'write')) {
            return;
        }

        if (!empty($serendipity['POST']['save'])) {
            // preserve moving subdir directories to serendipity_makeFilename(), preserves dir/subdir/ for example
            $_newDir = $serendipity['POST']['newDir'];
            $newfile = serendipity_makeFilename(basename($_newDir));
            $newDir  = (dirname($_newDir) != '.') ? dirname($_newDir) . '/' . $newfile : $newfile;
            $oldDir  = serendipity_uploadSecure($serendipity['POST']['oldDir']);

            if ($oldDir != $newDir) {
                // is this possible? Ian: YES! Change an already set directory.
                ob_start();
                serendipity_moveMediaDirectory($oldDir, $newDir);
                $data['messages'] = ob_get_contents();
                ob_end_clean();
                $use_dir = (!empty($newDir) && $newDir != '/') ? rtrim($newDir, '/') . '/' : $newDir;
            }

            serendipity_ACLGrant(0, 'directory', 'read', ($serendipity['POST']['read_authors'] ?? null), $use_dir);
            serendipity_ACLGrant(0, 'directory', 'write', ($serendipity['POST']['write_authors'] ?? null), $use_dir);
            $data['savedirtime'] = serendipity_strftime('%H:%M:%S');
        }

        $groups = serendipity_getAllGroups();
        $read_groups  = serendipity_ACLGet(0, 'directory', 'read', $use_dir);
        $write_groups = serendipity_ACLGet(0, 'directory', 'write', $use_dir);

        if (!empty($serendipity['POST']['update_children'])) {
            $dir_list = serendipity_traversePath(
                $serendipity['serendipityPath'] . $serendipity['uploadPath'],
                $use_dir,
                true,
                NULL,
                1,
                NULL,
                'write',
                $mediaExcludeDirs
            );
            foreach($dir_list AS $f => $dir) {
                // Apply parent ACL to children.
                serendipity_ACLGrant(0, 'directory', 'read', ($serendipity['POST']['read_authors'] ?? null), $dir['relpath']);
                serendipity_ACLGrant(0, 'directory', 'write', ($serendipity['POST']['write_authors'] ?? null), $dir['relpath']);
            }
        }
        $data['groups']       = $groups;
        $data['use_dir']      = $use_dir;
        $data['formtoken']    = serendipity_setFormToken();
        $data['dir']          = htmlspecialchars($serendipity['GET']['dir']);
        $data['rgroups']      = (isset($read_groups[0]) ? true : false);
        $data['wgroups']      = (isset($write_groups[0]) ? true : false);
        $data['read_groups']  = $read_groups;
        $data['write_groups'] = $write_groups;
        break;

    case 'directoryDelete':
        if (!serendipity_checkPermission('adminImagesDirectories')) {
            return;
        }
        $data['case_directoryDelete'] = true;
        $data['dir']          = htmlspecialchars($serendipity['GET']['dir']);
        $data['formtoken']    = serendipity_setFormToken();
        $data['basename_dir'] = basename(htmlspecialchars($serendipity['GET']['dir']));
        break;

    case 'directoryDoCreate':
        if (!serendipity_checkFormToken() || !serendipity_checkPermission('adminImagesDirectories')) {
            return;
        }

        $data['case_directoryDoCreate'] = true;

        $new_dir = serendipity_uploadSecure($serendipity['POST']['parent'] . '/' . serendipity_makeFilename($serendipity['POST']['name']), true);
        $new_dir = str_replace(array('..', '//'), array('', '/'), $new_dir);

        $nd      = $serendipity['serendipityPath'] . $serendipity['uploadPath'] . $new_dir;
        serendipity_plugin_api::hook_event('backend_directory_create', $nd);

        /* TODO: check if directory already exist */
        if (is_dir($nd) || @mkdir($nd)) {
            $data['print_DIRECTORY_CREATED'] = sprintf(DIRECTORY_CREATED, htmlspecialchars($new_dir));
            @umask(0000);
            @chmod($nd, 0777);
            serendipity_cleanCache(); // directoryDoCreate

            // Apply parent ACL to new child.
            $array_parent_read  = serendipity_ACLGet(0, 'directory', 'read',  $serendipity['POST']['parent']);
            $array_parent_write = serendipity_ACLGet(0, 'directory', 'write', $serendipity['POST']['parent']);
            if (!is_array($array_parent_read) || count($array_parent_read) < 1) {
                $parent_read = array(0);
            } else {
                $parent_read = array_keys($array_parent_read);
            }
            if (!is_array($array_parent_write) || count($array_parent_write) < 1) {
                $parent_write = array(0);
            } else {
                $parent_write = array_keys($array_parent_write);
            }

            serendipity_ACLGrant(0, 'directory', 'read', $parent_read, $new_dir . '/');
            serendipity_ACLGrant(0, 'directory', 'write', $parent_write, $new_dir . '/');
        } else {
            $data['print_DIRECTORY_WRITE_ERROR'] = sprintf(DIRECTORY_WRITE_ERROR, $new_dir);
        }

        break;

    case 'directoryCreate':
    case 'directoryCreateSub':
        if (!serendipity_checkPermission('adminImagesDirectories')) {
            return;
        }

        $folders = serendipity_traversePath(
            $serendipity['serendipityPath'] . $serendipity['uploadPath'],
            '',
            true,
            NULL,
            1,
            NULL,
            'write',
            $mediaExcludeDirs
        );
        usort($folders, 'serendipity_sortPath');
        $data['case_directoryCreate'] = true;
        $data['formtoken'] = serendipity_setFormToken();
        $data['folders'] = $folders;
        $data['dir'] = $serendipity['GET']['dir'] ?? null;
        break;

    case 'directorySelect':
        if (!serendipity_checkPermission('adminImagesDirectories')) {
            return;
        }

        $folders = serendipity_traversePath(
            $serendipity['serendipityPath'] . $serendipity['uploadPath'],
            '',
            true,
            NULL,
            1,
            NULL,
            'write',
            $mediaExcludeDirs
        );
        usort($folders, 'serendipity_sortPath');
        $data['case_directorySelect'] = true;
        $data['folders'] = $folders;
        $data['threadedDirs'] = in_array(1, array_column($folders, 'depth'));
        $data['pathitems'] = array_column(serendipity_getTotalCount('mediabypath'), 'num', 'cat');
        break;

    case 'addSelect':
        if (!serendipity_checkPermission('adminImagesAdd')) {
            return;
        }

        $folders = serendipity_traversePath(
            $serendipity['serendipityPath'] . $serendipity['uploadPath'],
            '',
            true,
            NULL,
            1,
            NULL,
            'write',
            $mediaExcludeDirs
        );
        usort($folders, 'serendipity_sortPath');

        $form_hidden = '';
        if (isset($image_selector_addvars) && is_array($image_selector_addvars)) {
            // These variables may come from serendipity_admin_image_selector.php to show embedded upload form
            foreach($image_selector_addvars AS $imgsel_key => $imgsel_val) {
                $form_hidden .= '        <input type="hidden" name="serendipity[' . htmlspecialchars($imgsel_key) . ']" value="' . htmlspecialchars($imgsel_val) . '">' . "\n";
            }
        }

        // Case upload form media file parameters
        $mediaFiles = array(
            'token'             => serendipity_setFormToken(),
            'form_hidden'       => $form_hidden,
            'folders'           => $folders,
            'addmedia_lastdir'  => $serendipity['COOKIE']['addmedia_directory'] ?? '',
            'max_file_size'     => $serendipity['maxFileSize'],
            'maxImgHeight'      => $serendipity['maxImgHeight'],
            'maxImgWidth'       => $serendipity['maxImgWidth'],
            'extraParems'       => serendipity_generateImageSelectorParems(),
            'manage'            => true,
            'multiperm'         => serendipity_checkPermission('adminImagesDirectories')
        );
        // ToDo later: merge $data and $media
        $serendipity['smarty']->assign('media', $mediaFiles);
        $serendipity['smarty']->display(serendipity_getTemplateFile('admin/media_upload.tpl', 'serendipityPath')); // no need for a compile file
        break;

    case 'rotateCW':
        $file = serendipity_fetchImageFromDatabase((int) $serendipity['GET']['fid']);

        if (!is_array($file) || !serendipity_checkPermission('adminImagesDelete')
        || (!serendipity_checkPermission('adminImagesMaintainOthers') && $file['authorid'] != '0' && $file['authorid'] != $serendipity['authorid'])) {
            return;
        }

        if (empty($serendipity['adminFile_redirect'])) {
            $serendipity['adminFile_redirect'] = htmlspecialchars($_SERVER['HTTP_REFERER'] ?? '');
        }

        $data['case_rotateCW'] = true;
        if (serendipity_rotateImg($serendipity['GET']['fid'], 90)) { // TURN RGT
            $data['rotate_img_done']    = true;
            $data['adminFile_redirect'] = $serendipity['adminFile_redirect'];
        }
        break;

    case 'rotateCCW':
        $file = serendipity_fetchImageFromDatabase((int) $serendipity['GET']['fid']);

        if (!is_array($file) || !serendipity_checkPermission('adminImagesDelete')
        || (!serendipity_checkPermission('adminImagesMaintainOthers') && $file['authorid'] != '0' && $file['authorid'] != $serendipity['authorid'])) {
            return;
        }

        if (empty($serendipity['adminFile_redirect'])) {
            $serendipity['adminFile_redirect'] = htmlspecialchars($_SERVER['HTTP_REFERER'] ?? '');
        }

        $data['case_rotateCCW'] = true;
        if (serendipity_rotateImg($serendipity['GET']['fid'], -90)) { // TURN LFT
            $data['rotate_img_done']    = true;
            $data['adminFile_redirect'] = $serendipity['adminFile_redirect'];
        }
        break;

    case 'scale':
        $file = serendipity_fetchImageFromDatabase((int) $serendipity['GET']['fid']);

        if (!is_array($file) || !serendipity_checkFormToken() || !serendipity_checkPermission('adminImagesDelete')
        || (!serendipity_checkPermission('adminImagesMaintainOthers') && $file['authorid'] != '0' && $file['authorid'] != $serendipity['authorid'])) {
            return;
        }

        $data['case_scale'] = true; // this allows to use the showML fallback too
        if ($serendipity['GET']['width'] == $file['dimensions_width'] && $serendipity['GET']['height'] == $file['dimensions_height']) {
            $data['messages'] = '<span class="msg_notice"><span class="icon-info-circled" aria-hidden="true"></span> ' . MEDIA_RESIZE_EXISTS . '</span>';
        } else {
            $data['print_SCALING_IMAGE'] = sprintf(
                SCALING_IMAGE,
                $file['path'] . $file['name'] .'.'. $file['extension'],
                (int) $serendipity['GET']['width'],
                (int) $serendipity['GET']['height']
            );
            $scaleImg = serendipity_scaleImg($serendipity['GET']['fid'], (int) $serendipity['GET']['width'], (int) $serendipity['GET']['height'], (bool)($serendipity['GET']['scaleThumbVariation'] ?? false));
            if (!empty($scaleImg) && is_string($scaleImg)) {
                $data['scaleImgError'] = $scaleImg;
            }
            $data['is_done'] = true;
        }
        // fall back to ML
        $serendipity['GET']['fid'] = null; // reset to nil after done, to be able to get the tools metaActionBar on showML via $media.metaActionBar
        $data['showML'] = showMediaLibrary();
        break;

    case 'scaleSelect':
        $file = serendipity_fetchImageFromDatabase((int) $serendipity['GET']['fid']);
        $_file['is_image'] = serendipity_isImage($file);

        if (!is_array($file) || !$_file['is_image'] || !serendipity_checkPermission('adminImagesDelete')
        || (!serendipity_checkPermission('adminImagesMaintainOthers') && $file['authorid'] != '0' && $file['authorid'] != $serendipity['authorid'])) {
            return;
        }

        if ($_file['is_image'] && strlen($file['extension']) > PATHINFO_EXTENSION) {
            echo '<span class="msg_error"><span class="icon-attention-circled" aria-hidden="true"></span> '. ERROR_SOMETHING . "\n<p>";
                printf(MEDIA_EXTENSION_FAILURE, $file['realname'], $file['mime'], $file['extension'], strlen($file['extension']), PATHINFO_EXTENSION);
            echo "</p>\n" . MEDIA_EXTENSION_FAILURE_REPAIR . "</span>\n";
            return;
        }

        $data['case_scaleSelect'] = true;
        $s = getimagesize($serendipity['serendipityPath'] . $serendipity['uploadPath'] . $file['path'] . $file['name'] . ($file['extension'] ? '.'. $file['extension'] : ''));

        $data['unscalable']      = !(is_array($s) && in_array(strtolower($file['extension']), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif']));
        $data['scaleFileName']   = $file['name'];
        $data['scaleOriginSize'] = is_array($s) ? array('width' => $s[0], 'height' => $s[1]) : array('width' => null, 'height' => null);
        $data['formtoken']       = serendipity_setFormToken();
        $data['file']            = $serendipity['uploadHTTPPath'] . $file['path'] . $file['name'] .($file['extension'] ? '.'. $file['extension'] : '');
        $data['file_webp']       = file_exists($serendipity['uploadHTTPPath'] . $file['path'] . '.v/' . $file['name'] . '.webp')
                                    ? $serendipity['uploadHTTPPath'] . $file['path'] . '.v/' . $file['name'] . '.webp'
                                    : '';
        $data['file_avif']       = file_exists($serendipity['uploadHTTPPath'] . $file['path'] . '.v/' . $file['name'] . '.avif')
                                    ? $serendipity['uploadHTTPPath'] . $file['path'] . '.v/' . $file['name'] . '.avif'
                                    : '';
        // compare Variation filesizes for srcsets
        if (!empty($data['file_avif']) && !empty($data['file_webp'])) {
            $data['file_avif'] = (filesize($data['file_avif']) > filesize($data['file_webp']))
                                    ? ''
                                    : $data['file_avif'];
            $data['file_webp'] = (filesize($data['file_webp']) > filesize($data['file']))
                                    ? ''
                                    : $data['file_webp'];
        }
        break;

    case 'choose':
        $file          = serendipity_fetchImageFromDatabase((int) $serendipity['GET']['fid']);
        $media['file'] = &$file;
        if (!is_array($file)) {
            $media['perm_denied'] = true;
            break;
        }

        serendipity_prepareMedia($file); // adds: is_image

        $media['supportsWebP']  = $serendipity['useWebPFormat'] ?? false;
        $media['supportsAVIF']  = $serendipity['useAvifFormat'] ?? false;
        $media['file']['props'] =& serendipity_fetchMediaProperties((int) $serendipity['GET']['fid']);
        serendipity_plugin_api::hook_event('media_getproperties_cached', $media['file']['props']['base_metadata'], $media['file']['realfile']);

        if ($file['is_image']) {
            $file['finishJSFunction'] = $file['origfinishJSFunction'] = 'serendipity.serendipity_imageSelector_done(\'' . htmlspecialchars($serendipity['GET']['textarea']) . '\')';

            if (!empty($serendipity['GET']['filename_only']) && $serendipity['GET']['filename_only'] !== 'true') {
                $file['fast_select'] = true;
            }
        }
        $media = array_merge($serendipity['GET'], $media);
        $serendipity['smarty']->assignByRef('media', $media);
        echo serendipity_smarty_showTemplate('admin/media_choose.tpl', $data);
        break;

    default:
        $data['case_default'] = true;
        $data['showML'] = showMediaLibrary();
        break;

}

if (! isset($data['showML'])) {
    if (isset($_REQUEST['go_properties'])) {
        $data['showMLbutton'] = true;
    } else {
        // always having the ML available is useful when switching the filter after adding an image, thus being in the add-case (hotlink/upload)
        if (isset($serendipity['POST']['imageurl'])) {
            $data['showML'] = showMediaLibrary();
        }
    }
}

$data['get']['fid']       = $serendipity['GET']['fid'] ?? null; // don't trust {$smarty.get.vars} if not proofed, as we often change GET vars via serendipity['GET'] by runtime
$data['get']['only_path'] = $serendipity['GET']['only_path'] ?? '';

echo serendipity_smarty_showTemplate('admin/images.inc.tpl', $data);

/* vim: set sts=4 ts=4 expandtab : */
