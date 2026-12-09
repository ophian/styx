<?php
# Copyright (c) 2003-2005, Jannis Hermanns (on behalf the Serendipity Developer Team)
# All rights reserved.  See LICENSE file for licensing details

declare(strict_types=1);

if (IN_serendipity !== true) {
    die ("Don't hack!");
}

if (defined('S9Y_FRAMEWORK_RSS')) {
    return;
}
@define('S9Y_FRAMEWORK_RSS', true);

/**
 * Parses entries to display them for RSS/Atom feeds to be passed on to generic Smarty templates
 *
 * This function searches for existing RSS feed template customizations. As long as a template
 * with the same name as the $version variable exists, it will be emitted.
 *
 * Args:
 *      - A superarray of entries to output
 *      - The version/type of a RSS/Atom feed to display (atom1.0, rss2.0 etc.)
 *      - If true, this is a comments feed. If false, it's an Entry feed.
 *      - Indicates if this feed is a fulltext feed (true) or only excerpt (false)
 *      - Indicates if E-Mail addresses should be shown (true) or hidden (false)
 * Returns:
 *      - void
 * @access public
 * @see serendipity_fetchEntries(), rss.php
 */
function serendipity_printEntries_rss(iterable &$entries, string $version, bool $comments = false, bool $fullFeed = false, bool $showMail = true) : void {
    global $serendipity;

    $options = array(
        'version'  => $version,
        'comments' => $comments,
        'fullFeed' => $fullFeed,
        'showMail' => $showMail
    );
    serendipity_plugin_api::hook_event('frontend_entries_rss', $entries, $options);

    if (is_array($entries)) {
        foreach($entries AS $key => $_entry) {
            $entry = &$entries[$key];

            if (isset($entry['entrytimestamp'])) {
                $e_ts = (int) $entry['entrytimestamp'];
            } else {
                $e_ts = (int) ($entry['timestamp'] ?? 0);
            }

            $entry['feed_id'] = !empty($entry['entryid']) ? $entry['entryid'] : ($entry['id'] ?? 0);

            // set feed guid only, if not already defined externally
            if (empty($entry['feed_guid'])) {
                $entry['feed_guid'] = serendipity_rss_getguid($entry, $options['comments']);
            }

            $entry['feed_entryLink'] = serendipity_archiveURL($entry['feed_id'], (string) ($entry['title'] ?? ''), 'baseURL', true, array('timestamp' => $e_ts));

            if ($options['comments'] === true) {
                // Display username as part of the title for easier feed-readability
                if (($entry['type'] ?? '') == 'TRACKBACK' && !empty($entry['ctitle'])) {
                    $entry['author'] = ($entry['author'] ?? '') . ' - ' . ($options['version'] == 'atom1.0' ? htmlspecialchars((string) $entry['ctitle'], ENT_XHTML, LANG_CHARSET, false) : (string) $entry['ctitle']);
                }
                if ($options['version'] == 'atom1.0') {
                    $entry['title'] = str_replace(['&nbsp;', '&#160;', '  '], ' ', (string) ($entry['title'] ?? ''));
                    $entry['title'] = str_replace(' & ', ' + ', $entry['title']); // this weird hotfix is necessary to avoid broken entities (?wherever?) breaking the xml! An entry title is not stored by htmlspecialchars().
                }
                $entry['title'] = (!empty($entry['author']) ? (string) $entry['author'] : ANONYMOUS) . ': ' . ($options['version'] == 'atom1.0' ? htmlspecialchars((string) ($entry['title'] ?? ''), ENT_XHTML, LANG_CHARSET, false) : (string) ($entry['title'] ?? ''));

                if ($options['version'] == 'atom1.0') {
                    // NO NEED to strip for atom, but make sure we don't do any double encoding !!
                } else {
                    // [old] RSS2 only - No HTML allowed here:
                    $entry['body'] = strip_tags((string) ($entry['body'] ?? '')); // see c580fa35d3ab51cb79d41a2a00863ed52aa0a83c
                }
            }

            // Embed a link to extended entry, if existing
            if ($options['fullFeed']) {
                $entry['body'] = (string) ($entry['body'] ?? '') . "\n" . ($options['version'] == 'atom1.0' ? htmlspecialchars((string) ($entry['extended'] ?? ''), ENT_XHTML, LANG_CHARSET, false) : (string) ($entry['extended'] ?? ''));
                $ext = '';
            } elseif (isset($entry['exflag']) && $entry['exflag']) {
                $ext = '<a class="block_level" href="' . $entry['feed_entryLink'] . '#extended">' . sprintf(VIEW_EXTENDED_ENTRY, ($options['version'] == 'atom1.0' ? htmlspecialchars((string) ($entry['title'] ?? ''), ENT_XHTML, LANG_CHARSET, false) : (string) ($entry['title'] ?? ''))) . '</a>';
            } else {
                $ext = '';
            }

            if ($options['comments'] === false && $version == 'atom1.0') {
                $entry['body'] = str_replace('&nbsp;', ' ', (string) ($entry['body'] ?? ''));
            }

            // avoid parsing html comments through NL2BR
            if ($options['comments'] === true && $version == 'atom1.0') {
                if (!empty($serendipity['allowHtmlComment']) || str_contains((string) ($entry['body'] ?? ''), '</p>')) {
                    $entry['properties']['ep_no_nl2br'] = true;
                }
            }
            $addData = array('from' => 'functions_entries:printEntries_rss', 'rss_options' => $options);
            serendipity_plugin_api::hook_event('frontend_display', $entry, $addData);

            // Do some relative -> absolute URI replacing magic. Replaces all HREF/SRC/SRCSET (<a>, <img>, ...) references to only the serendipity path with the full baseURL URI
            // garvin: Could impose some problems. Closely watch this one.
            // onli: Did impose some problems, when having //-links to stuff. following pattern-selection tries to workaround that
            $httpPath = (string) ($serendipity['serendipityHTTPPath'] ?? '');
            $baseURL  = (string) ($serendipity['baseURL'] ?? '');
            if ($httpPath == '/') {
                $pattern = '@(href|src|srcset)=(["\'])/([^/][^"\']*)@imsU';
            } else {
                $pattern = '@(href|src|srcset)=(["\'])' . preg_quote($httpPath, '@') . '([^"\']*)@imsU';
            }
            $entry['body'] = preg_replace($pattern, '\1=\2' . $baseURL . '\3', (string) ($entry['body'] ?? ''));
            $entry['body'] ??= '';
            //$entry['body'] = preg_replace('@(href|src|srcset)=("|\')(' . preg_quote($serendipity['serendipityHTTPPath']) . ')(.*)("|\')(.*)>@imsU', '\1=\2' . $serendipity['baseURL'] . '\4\2\6>', $entry['body']);

            // clean up body for XML compliance and doubled whitespace between (img) attributes as best we can.
            $entry['body'] = str_replace('"  ', '" ', xhtml_cleanup($entry['body']));

            // since XSLT is used as a simple title listing feed xml, we can either remove the full feed and other irrelevant bits OR strip and truncate
            if ($version == 'xsl') {
                #unset($entry['body']);
                $cleaned = preg_replace('/\s\s+/', ' ', strip_tags($entry['body']));
                $entry['body'] = serendipity_truncateString(trim(is_string($cleaned) ? $cleaned : $entry['body']), 180);
            }

            if ($options['comments'] === true && $version == 'atom1.0') {
                // Remember: A comment body is DB stored by using htmlspecialchars() !!
                $entry['body'] = str_replace(['&nbsp;', '&#160;', '  '], ' ', $entry['body']); // allowed to do, since stripped'&#39;',
                // Now, make sure code in pre/code tags is specialchar'ed, thus we need to split it out for atom10 display feeds
                $parts = preg_split('#(<\/?[-:\w]+(?:\s[^<>]+?)?>)#', $entry['body'], -1, PREG_SPLIT_NO_EMPTY | PREG_SPLIT_DELIM_CAPTURE);
                if (is_array($parts)) {
                    $entry['body'] = '';
                    $x = 0;
                    foreach ($parts AS $v) {
                        if (!is_string($v) || trim($v) === '') {
                            $entry['body'] .= is_string($v) ? $v : '';
                            continue;
                        }
                        if ($v[0] === '<' && substr($v, -1) === '>') {
                            if (preg_match('#^<(\/)?(?:code)(?:\s[^<>]+?)?>$#', $v, $m)) {
                                $x = isset($m[1]) && $m[1] === '/' ? 0 : 1;
                            }
                            $entry['body'] .= $v; // this is a HTML tag…
                        } else {
                            $entry['body'] .= !$x ? htmlspecialchars($v) : $v; // process or skip…
                        }
                    }
                }
                $entry['body'] = str_replace('&amp;#39;', '&#39;', $entry['body']); // fix it up
            }

            // extract author information
            if ((isset($entry['no_email']) && $entry['no_email']) || $options['showMail'] === FALSE) {
                $entry['email'] = 'nospam@example.com'; // RSS Feeds need an E-Mail address!
            } elseif (empty($entry['email'])) {
                $authorId = (string) ($entry['authorid'] ?? '');
                $query = "SELECT email FROM {$serendipity['dbPrefix']}authors WHERE authorid = '" . serendipity_db_escape_string($authorId) . "'";
                $results = serendipity_db_query($query);
                $entry['email'] = (is_array($results) && isset($results[0]['email']) && is_string($results[0]['email']))
                    ? $results[0]['email']
                    : '';
            }
            // these silenced non-defined categories is case comments feeds only where no cats are available!
            if (!isset($entry['categories']) || !is_array($entry['categories'])) {
                $entry['categories'] = array(0 => array(
                    'category_name'      => $entry['category_name'] ?? '',
                    'feed_category_name' => serendipity_utf8_encode(htmlspecialchars((string) ($entry['category_name'] ?? ''))),
                    'categoryURL'        => serendipity_categoryURL($entry, 'baseURL')
                ));
            } else {
                foreach($entry['categories'] AS $cid => $_cat) {
                    $cat = &$entry['categories'][$cid];
                    $cat['categoryURL']        = serendipity_categoryURL($cat, 'baseURL');
                    $cat['feed_category_name'] = serendipity_utf8_encode(htmlspecialchars((string) ($cat['category_name'] ?? '')));
                }
            }

            // Prepare variables
            // 1. UTF8 encoding + htmlspecialchars.
            $entry['feed_title']     = serendipity_utf8_encode(htmlspecialchars((string) ($entry['title'] ?? '')));
            $entry['feed_blogTitle'] = serendipity_utf8_encode(htmlspecialchars((string) ($serendipity['blogTitle'] ?? '')));
            $entry['feed_author']    = serendipity_utf8_encode(htmlspecialchars((string) ($entry['author'] ?? '')));
            $entry['feed_email']     = serendipity_utf8_encode(htmlspecialchars((string) ($entry['email'] ?? '')));

            // 2. gmdate
            $ts = (int) ($entry['timestamp'] ?? 0);
            $entry['feed_timestamp']     = gmdate('Y-m-d\TH:i:s\Z', serendipity_serverOffsetHour($ts));
            $entry['feed_last_modified'] = !empty($entry['last_modified'])
                                                ? gmdate('Y-m-d\TH:i:s\Z', serendipity_serverOffsetHour((int) $entry['last_modified']))
                                                : $entry['feed_timestamp'];
            $entry['feed_timestamp_r']   = date('r', $ts);

            // 3. UTF8 encoding
            $entry['feed_body'] = serendipity_utf8_encode((string) ($entry['body'] ?? ''));
            $entry['feed_ext']  = serendipity_utf8_encode($ext);

            $entry_hook = 'frontend_display:unknown:per-entry';
            switch($version) {
                case 'opml1.0':
                    $entry_hook = 'frontend_display:opml-1.0:per_entry';
                    break;

                case '1.0':
                    $entry_hook = 'frontend_display:rss-1.0:per_entry';
                    break;

                case '2.0':
                    $entry_hook = 'frontend_display:rss-2.0:per_entry';
                    break;

                case 'rdf':
                    $entry_hook = 'frontend_display:rss-rdf:namespace';
                    break;

                case 'atom1.0':
                    $entry_hook = 'frontend_display:atom-1.0:per_entry';
                    break;
            }

            serendipity_plugin_api::hook_event($entry_hook, $entry);
            $entry['per_entry_display_dat'] = !empty($entry['display_dat']) ? $entry['display_dat'] : '';
        }
    }

}
