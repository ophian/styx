<?php
/**
 * PLEASE NOTE:
 *  Since PHP5 it's no longer required to pass objects as reference. References should be removed from Smarty 2 plugins, filter etc.
 *  Starting with Smarty 3.1.28 we can register closures as filter. For that reason the filter functions are now called as callback
 *  with call_user_func() which does not pass the reference.
 *  Smarty 3 does pass the template object instead of the Smarty object to plugins and filter.
 *
 *  It was originally not intended by Smarty, that you can call fetch() and display() on a template object with parameters to get output from another template.
 *  The correct code of your function should then be in this case:
 *      function smarty_function_test($params, Smarty_Internal_Template $template)
 *      {
 *          return $template->smarty->fetch('string:testing');
 *      }
 *
 *  You may use the template object, eg by assign to a current template:
 *      $template->assign($params['bar'], $foo);
 *  OR by assign to a parent template (or the smarty instance):
 *      $template->parent->assign($params['bar'], $foo);
 *  OR by assign to the smarty instance:
 *      $template->smarty->assign($params['bar'], $foo);
 *  OR to load a smarty plugin depended functionality
 *      $template->smarty->loadPlugin('another_smarty_plugin_dependency');
 *
 *  As a general rule, the current evaluated template instanceOf Smarty_Internal_Template object is always passed to the plugins as the last parameter,
 *  with two exceptions:
 *      - modifiers do not get passed the Smarty_Internal_Template object at all
 *      - blocks get passed $repeat after the Smarty_Internal_Template object, to keep backwards compatibility to older versions of Smarty.
 *
 *  ATTENTION: Since having reworked the default-php and default-xml theme this type declaration (Smarty_Internal_Template) of the $template object
 *             has been removed here from all functions that do not need it. You would otherwise need to clone them to the template_api.inc.php file
 *             without the Smarty_Internal_Template type declaration. There are two very special cased functions left:
 *             serendipity_smarty_showCommentForm() and serendipity_smarty_getImageSize(), which both don't need to be used or have better origin methods.
 *
 *  Plugin functions naming convention is "smarty_type_name()" and plugin files must be named as follows: "type.name.php".
 *  Where type is one of these plugin types: [function, modifier, block, compiler, prefilter, postfilter, outputfilter, resource, insert].
 *
 */

declare(strict_types=1);

if (IN_serendipity !== true) {
    die ("Don't hack!");
}

/**
 * Fetch a list of trackbacks for an entry
 *
 * Args:
 *      - The ID of the entry
 *      - How many trackbacks to show
 *      - If true, also non-approved trackbacks will be shown
 * Returns:
 *      - Result set of comments
 * @access public
 */
function &serendipity_fetchTrackbacks(int|string $id, ?string $limit = null, bool $showAll = false) : array {
    global $serendipity;

    if (!$showAll) {
        $and = "AND status = 'approved'";
    }

    $query = "SELECT * FROM {$serendipity['dbPrefix']}comments WHERE entry_id = '". (int)$id ."' AND (type = 'TRACKBACK' OR type = 'PINGBACK') $and ORDER BY id";
    if (isset($limit)) {
        $limit  = serendipity_db_limit_sql($limit);
        $query .= " $limit";
    }

    $comments = serendipity_db_query($query);
    if (!is_array($comments)) {
        $r = array(); // avoid Notice: Only variable references should be returned by reference
        return $r;
    }

    return $comments;
}

/**
 * Show trackbacks for an entry
 *
 * LONG
 *
 * Args:
 *      - The superarray of trackbacks to display
 * Returns:
 *      - HTML string of serendipity_smarty_fetch()
 * @access public
 */
function &serendipity_printTrackbacks(iterable &$trackbacks) : string {
    global $serendipity;

    $serendipity['smarty']->assignByRef('trackbacks', $trackbacks);

    return serendipity_smarty_fetch('TRACKBACKS', 'trackbacks.tpl');
}

/**
 * Formats a HTML5 timestamp; our serendipity_formatTime handler uses strftime() which does not have this shortcut
 *
 * Args:
 *      - The unix timestamp to format
 * Returns:
 *      - timestamp in ISO-format
 * @access public
 */
function serendipity_smarty_html5time(int $timestamp): string {
    return date('c', $timestamp);
}

/**
 * Smarty: Fetch a Smarty block and pass it on to Serendipity Templates
 *
 * Args:
 *      - The name of the block to parse data into ("COMMENTS" - virtual variable like {$COMMENTS})
 *      - The name of the template file to fetch. Only filename, the path is auto-detected
 *      - If true, the output of the Smarty parser will be echoed instead of invisibly treated
 * Returns:
 *      - The parsed HTML code
 * @access public
 */
function &serendipity_smarty_fetch(?string $block, string $file, bool $echo = false): string {
    global $serendipity;

    $output = $serendipity['smarty']->fetch('file:'. serendipity_getTemplateFile($file, 'serendipityPath'), null, null, null, ($echo === true && $serendipity['smarty_raw_mode']));
    if ($block == 'CONTENT') {
        $output = trim($output); // trim here for the FRONTEND only!
    }
    if ($block == 'MEDIA_ITEMS') {
        $output = '    ' . trim($output); // trim here for the BACKEND media_items logic head spaces only and then set the first indent !
    }

    $serendipity['smarty']->assignByRef($block, $output);

    return $output;
}

/**
 * Smarty Modifier: Check if a string is not empty and prepend a prefix in that case. Else, leave empty
 *
 * Args:
 *      - The input string to check
 *      - The prefix to prepend, if $string is not empty
 * Returns:
 *      - The return string
 * @access public
 */
function serendipity_emptyPrefix(?string $string, string $prefix = ': ') : string {
    return (!empty($string) ? $prefix . htmlspecialchars($string) : '');
}

/**
 * Smarty Modifier: Replace unwanted chars and return just letters, numbers, underscores, hyphens
 *                   - ie for broken button info "popup" cases
 *
 * Args:
 *      - Template string content
 * Returns:
 *      - Filtered string content
 * @access public
 */
function serendipity_cleanChars(string $string) : string {
   $string = str_replace(array(' ', '/'), array('-', '_'), $string); // Replaces all spaces with hyphens.

   return preg_replace('/[^A-Za-z0-9_\-]+/', '', $string); // Removes special chars, except the mentioned.
}

/**
 * Smarty Modifier: Return a remembered variable
 *
 * Args:
 *      - The variable name
 *      - The wanted value
 *      - Force default?
 *      - Returned attribute
 * Returns:
 *      - The return string OR false
 * @access public
 * @see serendipity_event_imageselectorplus as example
 */
function serendipity_ifRemember(string $name, string $value, ?bool $isDefault = false, ?string $att = 'checked') : string|false {
    global $serendipity;

    if (!is_array($serendipity['COOKIE']) && !$isDefault) {
        return false;
    }

    if ((!is_array($serendipity['COOKIE']) && $isDefault) ||
        (!isset($serendipity['COOKIE']['serendipity_' . $name]) && $isDefault) ||
        (isset($serendipity['COOKIE']['serendipity_' . $name]) && $serendipity['COOKIE']['serendipity_' . $name] == $value)) {

        return " $att=\"$att\" ";
    }

    return false;
}

/**
 * Smarty Function: Fetch and print a single or multiple entries
 *
 * Args:
 *      - Smarty parameter input array:
 *                      [FETCHING]
 *                          category:        (int)     The category ID (separate multiple with ";") to fetch entries from
 *                          viewAuthor:      (int)     The author ID (separate multiple with ";") to fetch entries from
 *                          page:            (int)     The number of the page for paginating entries
 *                          id:              (int)     The ID of an entry. If given, only a single entry will be fetched. If left empty, multiple entries are fetched.
 *                          range:           (mixed)   Restricts fetching entries to a specific timespan. Behaves differently depending on the type:
 *                                           Numeric:
 *                                            YYYYMMDD - Shows all entries from YYYY-MM-DD.
 *                                            If DD is "00", it will show all entries from that month.
 *                                            If DD is any other number, it will show entries of that specific day.
 *                                           2-Dimensional Array:
 *                                            Key #0   - Specifies the start timestamp (UNIX seconds)
 *                                            Key #1   - Specifies the end timestamp (UNIX seconds)
 *                                           Other (null, 3-dimensional Array, ...):
 *                                            Entries newer than $modified_since will be fetched
 *                          full             (boolean) Indicates if the full entry will be fetched (body+extended: TRUE), or only the body (FALSE).
 *                          limit            (string)  Holds a "Y" or "X, Y" string that tells which entries to fetch. X is the first entry offset, Y is number of entries. If not set, the global fetchLimit will be applied (15 entries by default)
 *                          fetchDrafts      (boolean) Indicates whether drafts should be fetched (TRUE) or not
 *                          modified_since   (int)     Holds a UNIX timestamp to be used in conjunction with $range, to fetch all entries newer than this timestamp
 *                          orderby          (string)  Holds the SQL "ORDER BY" statement.
 *                          filter_sql       (string)  Can contain any SQL code to inject into the central SQL statement for fetching the entry
 *                          noCache          (boolean) If set to TRUE, all entries will be fetched from scratch and any caching is ignored
 *                          noSticky         (boolean) If set to TRUE, all sticky entries will NOT be fetched.
 *                          select_key       (string)  Can contain a SQL statement on which keys to select. Plugins can also set this, pay attention!
 *                          group_by         (string)  Can contain a SQL statement on how to group the query. Plugins can also set this, pay attention!
 *                          returncode       (string)  If set to "array", the array of entries will be returned. "flat-array" will only return the articles without their entryproperties. "single" will only return a 1-dimensional array. "assign" will assign this particular entry data to your Smarty template (needs the id parameter). "query" will only return the used SQL.
 *                          joinauthors      (bool)    Should an SQL-join be made to the AUTHORS DB table?
 *                          joincategories   (bool)    Should an SQL-join be made to the CATEGORIES DB table?
 *                          joinown          (string)  SQL-Parts to add to the "JOIN" query
 *                          entryprops       (string)  Condition list of comma separated entryproperties that an entry must have to be displayed (example: "ep_CustomField='customVal',ep_CustomField2='customVal2'")
 *
 *                      [PRINTING]
 *                          template:          (string)  Name of the template file to print entries with
 *                          preview:           (boolean) Indicates if this is a preview
 *                          block              (string   The name of the SMARTY block that this gets parsed into
 *                          use_hooks          (boolean  Indicates whether to apply footer/header event hooks
 *                          use_footer         (boolean  Indicates whether the pagination footer should be displayed
 *                          groupmode          (string   Indicates whether the input $entries array is already grouped in preparation for the Smarty $entries output array [TRUE], or if it shall be grouped by date [FALSE]
 *                          skip_smarty_hooks  (boolean) If TRUE, no plugins will be executed at all
 *                          skip_smarty_hook   (mixed)   Can be set to an array of plugin hooks to NOT execute
 *                          prevent_reset      (boolean) If set to TRUE, the Smarty $entries array will NOT be cleared. (to prevent possible duplicate output of entries)
 *      - Smarty_Internal_Template object and serendipity_smarty_emulator references
 * Returns:
 *      - The Smarty HTML response out string from serendipity_smarty_fetch()
 *            OR print_r() return type string|bool of $params['returncode'] == 'query'
 *            OR false on $params['returncode'] == 'assign'.
 * @access public
 */
function serendipity_smarty_fetchPrintEntries(iterable $params, null|string|\Smarty_Internal_Template|\serendipity_smarty_emulator $template) : string|bool {
    global $serendipity;
    static $entrycount = 0;
    static $restore_var_GET_keys = array('category', 'viewAuthor', 'page', 'hide_category');

    $type_map = array(
                        'true'  => true,
                        'false' => false
    );
    // Parameters that should be converted to boolean
    $bool_params = ['full', 'fetchDrafts', 'noCache', 'noSticky', 'preview', 'use_hooks', 'use_footer', 'joinauthors', 'joincategories'];

    // A counter variable to not assign template files multiple times
    $entrycount++;

    // Default values for function calls
    if (empty($params['template'])) {
        $params['template'] = 'entries.tpl';
    }

    if (empty($params['limit'])) {
        $params['limit'] = null;
    }

    if (empty($params['range'])) {
        $params['range'] = null;
    }

    $params['full'] ??= true; // be strict with true fallback sets to match a boolean false

    if (empty($params['fetchDrafts'])) {
        $params['fetchDrafts'] = false;
    }

    if (!empty($params['entryprops'])) {
        if (preg_match_all('@(.*)(!)?=[\'"]*([^\'"]+)[\'"]*(,|$)@imsU', $params['entryprops'], $m)) {
            foreach($m[0] AS $idx => $p) {
                $params['joinown'] .= "\n JOIN {$serendipity['dbPrefix']}entryproperties
                                          AS ep" . $idx . "
                                          ON (ep" . $idx . ".entryid = e.id AND
                                              ep" . $idx . ".property = '" . serendipity_db_escape_string($m[1][$idx]) . "' AND
                                              ep" . $idx . ".value " . $m[2][$idx] . "= '" . serendipity_db_escape_string($m[3][$idx]) . "') \n";
            }
        }
    }

    if (empty($params['modified_since'])) {
        $params['modified_since'] = false;
    }

    if (empty($params['orderby'])) {
        $params['orderby'] = 'timestamp DESC';
    }

    if (empty($params['noCache'])) {
        $params['noCache'] = false;
    }

    if (empty($params['noSticky'])) {
        $params['noSticky'] = false;
    }

    if (empty($params['preview'])) {
        $params['preview'] = false;
    }

    if (empty($params['block'])) {
        $params['block'] = 'smarty_entries_' . $entrycount;
    }

    if (empty($params['use_hooks'])) {
        $params['use_hooks'] = false;
    }

    if (empty($params['use_footer'])) {
        $params['use_footer'] = false;
    }

    if (empty($params['groupmode'])) {
        $params['groupmode'] = 'date';
    }

    $params['skip_smarty_hooks'] ??= true; // be strict with true fallback sets to match a boolean false

    if (empty($params['skip_smarty_hook'])) {
        $params['skip_smarty_hook'] = array();
    }

    if (empty($params['prevent_reset'])) {
        $params['prevent_reset'] = false;
    }

    if (empty($params['select_key'])) {
        $params['select_key'] = null;
    }

    if (empty($params['group_by'])) {
        $params['group_by'] = null;
    }

    if (empty($params['returncode'])) {
        $params['returncode'] = 'array';
    }

    $params['joinauthors'] ??= true; // be strict with true fallback sets to match a boolean false

    $params['joincategories'] ??= true; // be strict with true fallback sets to match a boolean false

    if (empty($params['joinown'])) {
        $params['joinown'] = null;
    }

    if (empty($params['filter_sql'])) {
        $params['filter_sql'] = null;
    }

    // Some functions deal with the $serendipity array. To modify them, we need to store
    // their original contents.
    $old_var = array();
    if (!empty($params['short_archives'])) {
        $old_var['short_archives']     = $serendipity['short_archives'] ?? null;
        $serendipity['short_archives'] = $params['short_archives'];
        // If no parameters for block and template were sent and the 'short_archives=true' param was set,
        // this assumingly is a call for assigning entries_summary content by categories to the 'ENTRIES' smarty block.
        if ($params['short_archives'] == true && $params['template'] == 'entries.tpl' && ($params['block'] == 'smarty_entries_' . $entrycount || $params['block'] == 'ENTRIES')) {
            $params['block']    = 'ENTRIES';
            $params['template'] = 'smarty_entries_short_archives.tpl'; // placed in default as an example and default preset,
            // and as a users theme copy template for a {serendipity_fetchPrintEntries} self added " template="my_very_own_cats_at_startup.tpl" parameter.
        }
    }

    $old_var['skip_smarty_hooks']     = $serendipity['skip_smarty_hooks'] ?? null;
    $serendipity['skip_smarty_hooks'] = $params['skip_smarty_hooks'];

    $old_var['skip_smarty_hook']      = $serendipity['skip_smarty_hook'] ?? null;
    $serendipity['skip_smarty_hook']  = $params['skip_smarty_hook'];

    foreach($restore_var_GET_keys AS $key) {
        if (!empty($params[$key])) {
            $old_var['GET'][$key]     = $serendipity['GET'][$key] ?? null;
            $serendipity['GET'][$key] = $params[$key];
        }
    }

    // Parameters to boolean mapper w/o using serendipity_db_bool() which checks too much or serendipity_get_bool() which might return the string (unwanted)
    foreach ($bool_params as $param) {
        if (isset($params[$param])) {
            $value = $params[$param];

            // If it's a string, check the type map
            if (is_string($value)) {
                $lower = strtolower(trim($value));
                if (isset($type_map[$lower])) {
                    $params[$param] = $type_map[$lower];
                } else {
                    throw new InvalidArgumentException(
                        "Parameter '{$param}' has invalid boolean value: '{$value}'. " .
                        "Expected 'true' or 'false'."
                    );
                }
            }
            // If already a boolean or convertible int/float, keep it
            elseif (!is_bool($params[$param])) {
                // Optional: strict validation - uncomment if needed
                // throw new InvalidArgumentException(
                //     "Parameter '{$param}' must be boolean or string 'true'/'false'."
                // );
            }
        }
    }

    if (!empty($params['id'])) {
        $entry = serendipity_fetchEntry(
            'id',
            (int)$params['id'],
            $params['full'],
            $params['fetchDrafts']);
    } else {
        $entry = serendipity_fetchEntries(
            $params['range'],
            $params['full'],
            $params['limit'],
            $params['fetchDrafts'],
            $params['modified_since'],
            $params['orderby'],
            $params['filter_sql'],
            $params['noCache'],
            $params['noSticky'],
            $params['select_key'],
            $params['group_by'],
            $params['returncode'],
            $params['joinauthors'],
            $params['joincategories'],
            $params['joinown']
        );

        // Check whether the returned entries shall be grouped specifically
        switch ($params['groupmode']) {
            case 'date':
                // No regrouping required, printEntries() does it for us.
                break;

            case 'category':
                // Regroup by primary category

                $groupdata = array();
                foreach($entry AS $k => $_entry) {

                    if (is_array($entry['categories'])) {
                        $groupkey = $entry['categories'][0];
                    } else {
                        $groupkey = 'none';
                    }
                    $groupdata[$groupkey]['entries'] =& $_entry;
                }
                $entry =& $groupdata;
                break;
        }
    }

    if (!empty($params['id']) && $params['returncode'] == 'assign') {
        $serendipity['smarty']->assignByRef('entry', $entry);
        return false;
    }

    if ($params['returncode'] == 'query') {
        return print_r($entry, true);
    }

    serendipity_printEntries(
        $entry,                         // Entry data
        !empty($params['id']),          // Extended data?
        $params['preview'],             // Entry preview?
        'ENTRIES',
        false,                          // Prevent Smarty parsing
        $params['use_hooks'],
        $params['use_footer'],
        $params['groupmode'] === 'date' // Grouping of $entry?
    );

    // Restore the $serendipity array after our modifications.
    if (isset($old_var['short_archives'])) {
        $serendipity['short_archives'] = $old_var['short_archives'];
    }

    if (isset($old_var['GET']) && is_array($old_var['GET'])) {
        foreach($old_var['GET'] AS $key => $val) {
            $serendipity['GET'][$key] = $val;
        }
    }

    // watch out for the upper, conditionally changed 'short_archives' and 'block' parameters to allow serving what the specs intend with 'short_archives'
    $out = serendipity_smarty_fetch($params['block'], $params['template']);

    // Reset array list, because we might be in a nested code call.
    if ($params['prevent_reset'] == false) {
        $serendipity['smarty']->assign('entries', array());
    }
    $serendipity['skip_smarty_hook']  = $old_var['skip_smarty_hook'];
    $serendipity['skip_smarty_hooks'] = $old_var['skip_smarty_hooks'];

    return $out;
}

/**
 * Smarty Function: Shows a commentform
 *
 * Args:
 *      - Smarty parameter input array:
 *                          id:                 An entryid to show the commentform for
 *                          url:                An optional HTML target link for the form
 *                          comments:           Optional array of containing comments
 *                          data:               Possible pre-submitted values to the input values
 *                          showToolbar:        Toggle whether to show extended options of the comment form
 *                          moderate_comments:  Toggle whether comments to this entry are allowed
 *      - Smarty_Internal_Template object reference
 * Returns:
 *      - boolean
 * @access public
 */
function serendipity_smarty_showCommentForm(iterable $params, null|string|\Smarty_Internal_Template $template) : bool {
    global $serendipity;

    if (empty($params['id']) && empty($params['entry'])) {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ": missing 'id' or 'entry' parameter", E_USER_WARNING);
        return false;
    }

    if (empty($params['url'])) {
        $params['url'] = $serendipity['serendipityHTTPPath'] . $serendipity['indexFile'] . '?url=' . $params['entry']['commURL'];
    }

    if (empty($params['comments'])) {
        $params['comments'] = NULL;
    }

    if (empty($params['data'])) {
        $params['data'] = $serendipity['POST'];
    }

    $params['showToolbar'] ??= true; // be strict with true fallback sets to match a boolean false

    $params['moderate_comments'] ??= serendipity_db_bool($params['entry']['moderate_comments']); // be strict with true fallback sets to match a boolean false

    $comment_add_data = array(
        'comments_messagestack' => (array) ($serendipity['messagestack']['comments'] ?? array()),
        'is_comment_added'      => ( (isset($serendipity['GET']['csuccess']) && $serendipity['GET']['csuccess'] == 'true') ? true : false),
        'is_comment_moderate'   => ( (isset($serendipity['GET']['csuccess']) && $serendipity['GET']['csuccess'] == 'moderate') ? true : false)
    );

    $template->assign($comment_add_data);

    serendipity_displayCommentForm(
        $params['id'],
        $params['url'],
        $params['comments'],
        $params['data'],
        $params['showToolbar'],
        $params['moderate_comments'],
        $params['entry']
    );

    return true;
}

/**
 * Smarty Function: Be able to include the output of a sidebar plugin within a Smarty template
 *
 * Args:
 *      - Smarty parameter input array:
 *                          class:  The classname of the plugin to show
 *                          id:     An ID of a plugin to show
 *                          side:   The side of a plugin to show (left|right|hide|and|other|user-defined|sidebars)
 *                          negate: Revert previous filters
 *                          empty:  When the callable plugin is not found, the string in the "empty" parameter will be shown instead,
 *                                  allowing users to get notified of a missing plugin, alike: empty="Twitter plugin not found!"
 *      - Smarty_Internal_Template object reference
 * Returns:
 *      - The Smarty HTML response OR false
 * @access public
 */
function serendipity_smarty_showPlugin(iterable $params, null|string|\Smarty_Internal_Template $template) : null|string|false {
    global $serendipity;

    if (empty($params['class'])) {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ": missing 'class' parameter", E_USER_WARNING);
        return false;
    }

    if (empty($params['id'])) {
        $params['id'] = null;
    }

    if (empty($params['side'])) {
        $params['side'] = '*';
    }
    if ($params['side'] === 'hidden') {
        $params['side'] = 'hide'; //compat, since being announced false in the docs for a long time
    }

    if (empty($params['negate']) || $params['negate'] === 'null') {
        $params['negate'] = false;
    }
    if ($params['negate'] === 'true' || $params['negate'] === 'false') {
        $params['negate'] = serendipity_db_bool($params['negate']);
    }
    if (empty($params['template'])) {
        $params['template'] = 'sidebar.tpl';
    }

    $out = serendipity_plugin_api::generate_plugins($params['side'], $params['negate'], $params['class'], $params['id'], $params['template']);

    if (empty($out) && !empty($params['empty'])) {
        return $params['empty'];
    }

    return $out;
}

/**
 * Smarty Function: Get total count for specific objects
 *
 * Args:
 *      - Smarty parameter input array:
 *                      what: The type of count to show: "entries", "trackbacks", "comments"
 *      - Smarty_Internal_Template object reference
 * Returns:
 *      - The Smarty HTML response string OR NULL
 * @access public
 */
function serendipity_smarty_getTotalCount(iterable $params, null|string|\Smarty_Internal_Template $template) : ?string {
    if (empty($params['what'])) {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ": missing 'what' parameter", E_USER_WARNING);
        return null;
    }

    $count = serendipity_getTotalCount((string) $params['what']);
    return is_int($count) || is_string($count) ? (string) $count : null;
}

/**
 * Smarty Function: Be able to execute the hook of an event plugin and return its output
 *
 * Listens to specific serendipity global variables:
 *  $serendipity['skip_smarty_hooks'] - If TRUE, no plugins will be executed at all
 *  $serendipity['skip_smarty_hook']  - Can be set to an array of plugin hooks to NOT execute
 *
 * Args:
 *      - Smarty parameter input array:
 *                          hook:       The name of the event hook
 *                          hookAll:    (boolean) Whether unknown hooks shall be executed
 *                          data:       The $eventData to an event plugin
 *                          addData:    The $addData to an event plugin
 *      - Smarty_Internal_Template object reference
 * Returns:
 *      - void
 * @access public
 */
function serendipity_smarty_hookPlugin(iterable $params, null|string|\Smarty_Internal_Template $template) : void {
    global $serendipity;
    static $hookable = array('frontend_header',
                             'entries_header',
                             'entries_footer',
                             'frontend_comment',
                             'frontend_footer');
    if (empty($params['hook'])) {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ": missing 'hook' parameter", E_USER_WARNING);
        return;
    }

    if (!in_array($params['hook'], $hookable) && $params['hookAll'] != 'true') {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ": illegal hook '". $params['hook'] ."' (" . $params['hookAll'] . ")", E_USER_WARNING);
        return;
    }

    // Smarty hooks can be bypassed via an internal variable (temporarily)
    if (isset($serendipity['skip_smarty_hooks']) && $serendipity['skip_smarty_hooks']) {
        return;
    }

    // A specific hook can also be bypassed by creating an associative array like this:
    // $serendipity['skip_smarty_hook'] = array('entries_header');
    // That would only skip the entries_header event hook, but allow all others.
    // Of course it cannot be used in conjunction with the all-blocking skip_smarty_hooks.
    if (isset($serendipity['skip_smarty_hook']) && is_array($serendipity['skip_smarty_hook']) && isset($serendipity['skip_smarty_hook'][$params['hook']])) {
        return;
    }

    if (empty($params['data'])) {
        $params['data'] = &$serendipity;//RQ: ???? really ALL ???, but this should only be eventData something or null shouldn't it ??? (but null gives nothing at certain places)
        #see for example 'backend_header' with echo '<pre>ref-Serendipity: ';print_r($eventData);echo '</pre>'; outputs all and the plugins have a global $serendipity and still need this as params['data'] referenced. WHY???
        #echo '<pre>ref-Serendipity: ';print_r($params['data']);echo '</pre>';
    }

    if (empty($params['addData'])) {
        $params['addData'] = null;
    }

    serendipity_plugin_api::hook_event($params['hook'], $params['data'], $params['addData']);
}

/**
 * Smarty Modifier: Be able to execute the hook of an event plugin and return its output, uses a REFERENCED variable.
 * see Styx Smarty lib patch in bundled-libs/Smarty/libs/sysplugins/smarty_internal_compile_private_modifier.php L54 https://github.com/ophian/styx/commit/36d68e351b678a4bfa659af16b412acfd97f34de
 *
 * Listens to specific serendipity global variables:
 *  $serendipity['skip_smarty_hooks'] - If TRUE, no plugins will be executed at all
 *  $serendipity['skip_smarty_hook']  - Can be set to an array of plugin hooks to NOT execute
 *
 * Args:
 *      - EventData (referenced)
 *      - Event hook name
 *      - Additional data (optional)
 * Returns:
 *      - void
 * @access public
 */
function serendipity_smarty_refhookPlugin(iterable &$eventData, ?string  $hook, ?iterable $addData = null) : void {
    global $serendipity;

    if (empty($hook)) {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ": missing 'hook' parameter", E_USER_WARNING);
        return;
    }

    // Smarty hooks can be bypassed via an internal variable (temporarily)
    if (isset($serendipity['skip_smarty_hooks']) && $serendipity['skip_smarty_hooks']) {
        return;
    }

    // A specific hook can also be bypassed by creating an associative array like this:
    // $serendipity['skip_smarty_hook'] = array('entries_header');
    // That would only skip the entries_header event hook, but allow all others.
    // Of course it cannot be used in conjunction with the all-blocking skip_smarty_hooks.
    if (isset($serendipity['skip_smarty_hook']) && is_array($serendipity['skip_smarty_hook']) && isset($serendipity['skip_smarty_hook'][$hook])) {
        return;
    }

    serendipity_plugin_api::hook_event($hook, $eventData, $addData);
}

/**
 * Smarty Function: Prints a list of sidebar plugins
 *
 * Args:
 *      - Smarty parameter input array:
 *                          side: The plugin side to show (left|right|hide)
 *      - Smarty_Internal_Template object reference
 * Returns:
 *      - The HTML code of a plugin's output OR NULL
 * @access public
 */
function serendipity_smarty_printSidebar(iterable $params, null|string|\Smarty_Internal_Template $template) : ?string {
    if (empty($params['side'])) {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ": missing 'side' parameter", E_USER_WARNING);
        return null;
    }

    if (!empty($params['template'])) {
        return serendipity_plugin_api::generate_plugins($params['side'], false, null, null, $params['template']);
    } else {
        return serendipity_plugin_api::generate_plugins($params['side']);
    }
}

/**
 * Smarty Function: Get the full path to a template file
 *
 * Args:
 *      - Smarty parameter input array:
 *                          file: The filename you want to include (any file within your template directory or the 'default' template if not found)
 *      - Smarty_Internal_Template object reference
 * Returns:
 *      - The requested filename with full path OR bool false OR NULL to start over
 * @access public
 */
function serendipity_smarty_getFile(iterable $params, null|string|\Smarty_Internal_Template $template) : string|false|null {
    if (empty($params['file'])) {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ": missing 'file' parameter", E_USER_WARNING);
        return null;
    }
    return serendipity_getTemplateFile($params['file']);
}

/**
 * Smarty Function: Get a plugins config value by key
 *
 * Args:
 *      - Smarty parameter input array:
 *                          key: The plugin config value
 *      - Smarty_Internal_Template object reference
 * Returns:
 *      - The requested configuration value OR default value boolean OR NULL to start over
 * @access public
 */
function serendipity_smarty_getConfigVar(iterable $params, null|string|\Smarty_Internal_Template $template) : string|bool|null {
    if (empty($params['key'])) {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ": missing 'key' parameter", E_USER_WARNING);
        return null;
    }
    return serendipity_get_config_var($params['key']);
}

/**
 * Smarty Function: Set the valid form token by type or default
 *
 * Args:
 *      - Smarty parameter input array:
 *                          type: The form token by a given type
 *      - Smarty_Internal_Template object reference
 * Returns:
 *      - The requested valid form token string
 * @access public
 */
function serendipity_smarty_setFormToken(iterable $params, null|string|\Smarty_Internal_Template $template) : string {
    if (!empty($params['type'])) {
        return serendipity_setFormToken($params['type']);
    }
    return serendipity_setFormToken();
}

/**
 * Smarty Function: Picks a specified key from an array and returns it
 *
 * Args:
 *      - Smarty parameter input array:
 *                          array: The array you want to check
 *                          key: The keyname
 *                          default: What (string) to return when array does not contain the key.
 *      - The requested valid form token string
 * Returns:
 *      - The requested filename with full path OR NULL to start over
 * @access public
 */
function serendipity_smarty_pickKey(iterable $params, null|string|\Smarty_Internal_Template $template) : string|int|null {
    if (empty($params['array'])) {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ": missing 'array' parameter", E_USER_WARNING);
        return null;
    }

    if (empty($params['key'])) {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ": missing 'key' parameter", E_USER_WARNING);
        return null;
    }

    $params['default'] = $params['default'] ?? null;

    return serendipity_pickKey($params['array'], $params['key'], $params['default']);
}

/**
 * Smarty Function: Get a permalink for an entry
 *
 * Args:
 *      - Smarty parameter input array:
 *                          entry: $entry data to pull title etc. out of
 *                          is_comments: Whether a permalink for a comment feed should be embedded
 *      - Smarty_Internal_Template object reference
 * Returns:
 *      - The permalink OR NULL to start over
 * @access public
 */
function serendipity_smarty_rss_getguid(iterable $params, null|string|\Smarty_Internal_Template $template) : ?string {
    if (empty($params['entry'])) {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ": missing 'entry' parameter", E_USER_WARNING);
        return null;
    }
    if (empty($params['is_comments']) && !is_bool($params['is_comments'])) {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ": missing 'is_comments' parameter", E_USER_WARNING);
        return null;
    }

    return serendipity_rss_getguid($params['entry'], $params['is_comments']);
}

/**
 * Smarty Modifier: Format a timestamp
 *
 * Args:
 *      - The timestamp to format (unix seconds) as ints or strings like from media_items.tpl EXIF/IPTC/XMP meta value data
 *      - The strftime() format options on how to format this string
 *      - Shall timezone conversions be applied? By check if name contains "date" string, eg DigitalDateCreated
 *      - Try to detect a valid timestamp?
 *      - Use strftime or date?
 * Returns:
 *      - Formatted time
 * @access public
 */
function serendipity_smarty_formatTime(int|string $timestamp, string $format, bool $useOffset = true, bool|string $detectTimestamp = false, bool $useDate = false) : int|string {
    // Check we have a real timestamp first, e.g. on EXIF/IPTC/XMP meta value data in media_items.tpl i.e. {$meta_value|formatTime:DATE_FORMAT_SHORT:false:$meta_value@key|default:'&nbsp;'|escape}
    // this sorts out all meta data with either detectTimestamp bool or being named "...date" OR being an int without being a valid timestamp data
    // this in most are meta data strings (catched by first) OR meta data ints that are NOT valid timestamps
    // but ORDER is important: So better first check the API params sets and the substr name while we have more of return type bool(true) than not !
    if ($detectTimestamp !== false && stristr($detectTimestamp, 'date') === false) {
        return $timestamp; // these are most probably meta types w/o date/timestamp context
    }
    // Here we either have valid timestamps OR datetime strings containing the date substr ... but the latter need to be handled different !
    // This also are frontend entry dates AND calendar week days and month name generation
    if (is_string($timestamp)) {
        // special cases like ExpirationDate, DigitalDateCreated - assumption EN date as 20190722 only w/o ./-
        if (strlen($timestamp) === 8) {
            // w/o strlen it is not calendar, but entry dates
            try {
                $dateTime = \DateTime::createFromFormat('Ymd|', $timestamp);
                $timestamp = $dateTime->getTimestamp(); // changes to INT type if valid
            } catch (\Throwable $t) {
                return $timestamp;
            }
        }
        // this still also are entry date string, so sort them out by validated timestamp checkup - but sort out valid INT timestamps from DateTime->getTimestamp() checkup before
        if (!is_int($timestamp) && false === serendipity_isValidTimeStamp($timestamp)) {
            // special case IPTCDateCreated, DateCreated would then otherwise get back converted to 1970
            return $timestamp;
        }
    }
    // Here we either have valid timestamps or datetime strings since they can happen in 'DigitalDateCreated', 'ExpirationDate' and ...?
    if (is_string($timestamp) && strlen($timestamp) === 8) {
        try {
            $dateTime = \DateTime::createFromFormat('Ymd|', $timestamp);
            $timestamp = $dateTime->getTimestamp();
        } catch (\Throwable $t) {
            return $timestamp;
        }
    }

    if (defined($format)) {
        return serendipity_formatTime(constant($format), (int) $timestamp, $useOffset, $useDate);
    } else {
        return serendipity_formatTime($format, (int) $timestamp, $useOffset, $useDate);
    }
}

/**
 * Smarty Function: Show comments to an entry
 *
 * Args:
 *      - Smarty parameter input array:
 *                          entry: The $entry data
 *                          mode: The default viewmode (threaded/linear)
 *      - Smarty_Internal_Template object reference
 * Returns:
 *      - The HTML code with the comments OR NULL to start over
 * @access public
 */
function &serendipity_smarty_printComments(iterable $params, null|string|\Smarty_Internal_Template|\serendipity_smarty_emulator $template) : ?string {
    global $serendipity;

    if (empty($params['entry'])) {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ": missing 'entry' parameter", E_USER_WARNING);
        return null;
    }

    if (empty($params['mode'])) {
        $params['mode'] = VIEWMODE_THREADED;
    }

    if (isset($params['order']) && $params['order'] != 'DESC') {
        $params['order'] = 'ASC';
    }

    $params['limit'] = isset($params['limit']) ? (string) $params['limit'] : null;
    $params['order'] = $params['order'] ?? '';

    $comments = serendipity_fetchComments((int) $params['entry'], $params['limit'], 'co.id ' . $params['order']);

    if (!empty($serendipity['POST']['preview'])) {
        $comments[] =
            array(
                    'email'     => $serendipity['POST']['email'],
                    'author'    => $serendipity['POST']['name'],
                    'body'      => $serendipity['POST']['comment'],
                    'url'       => $serendipity['POST']['url'],
                    'parent_id' => $serendipity['POST']['replyTo'],
                    'timestamp' => time()
            );
    }

    if (empty($params['depth'])) {
        $params['depth'] = 0;
    }

    if (empty($params['trace'])) {
        $params['trace'] = null;
    }

    if (empty($params['block'])) {
        $params['block'] = 'COMMENTS';
    }

    if (empty($params['template'])) {
        $params['template'] = 'comments.tpl';
    }

    $out = serendipity_printComments($comments, $params['mode'], $params['depth'], $params['trace'], $params['block'], $params['template']);
    return $out;
}

/**
 * Smarty Function: Show Trackbacks
 *
 * Args:
 *      - Smarty parameter input array:
 *                          entry: The $entry data for the trackbacks
 *      - Smarty_Internal_Template object reference
 * Returns:
 *      - String out of serendipity_printComments() OR NULL to start over
 * @access public
 */
function &serendipity_smarty_printTrackbacks(iterable $params, null|string|\Smarty_Internal_Template $template) : ?string {
    if (empty($params['entry'])) {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ": missing 'entry' parameter", E_USER_WARNING);
        return null;
    }

    $trackbacks =& serendipity_fetchTrackbacks($params['entry']);

    if (empty($params['depth'])) {
        $params['depth'] = 0;
    }

    if (empty($params['trace'])) {
        $params['trace'] = null;
    }

    if (empty($params['block'])) {
        $params['block'] = 'TRACKBACKS';
    }

    if (empty($params['template'])) {
        $params['template'] = 'trackbacks.tpl';
    }

    $out = serendipity_printComments($trackbacks, VIEWMODE_LINEAR, $params['depth'], $params['trace'], $params['block'], $params['template']);
    return $out;
}

/**
 * Get the Serendipity dimensions for an image
 *
 * Args:
 *      - Smarty parameter input array:
 *                      file: The image file to get image data for
 *                      assign: The variable to assign the image data array to
 *      - Smarty_Internal_Template object reference
 * Returns:
 *      - void
 * @access public
 * @return  string      Empty
 */
function serendipity_smarty_getImageSize(iterable $params, null|string|\Smarty_Internal_Template $template) : void {

    if (empty($params['file'])) {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ": missing 'file' parameter", E_USER_WARNING);
        return;
    }
    if (empty($params['assign'])) {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ": missing 'assign' parameter", E_USER_WARNING);
        return;
    }

    // Is it a correct filesystem absolute path?
    $file = $params['file'];
    // Most likely the user specified an HTTP path
    if (!file_exists($file)) {
        $file = $_SERVER['DOCUMENT_ROOT'] . $file;
    }
    // Maybe wants a template file (returns filesystem path)
    if (!file_exists($file)) {
        $file = serendipity_getTemplateFile($params['file'], 'serendipityPath', true);
    }

    // If no file, trigger an error
    if (!file_exists($file)) {
        trigger_error('Smarty Error: ' . __FUNCTION__ . ': file "' . $params['file'] . '" ' . mb_strtolower(NOT_FOUND) . ' ', E_USER_WARNING);
        return;
    }
    $template->assign($params['assign'], @serendipity_getImageSize($file));
}

/**
 * Smarty Prefilter: Replace constants to direct $smarty.const. access
 *
 * Args:
 *      - Template source content
 *      - Smarty_Internal_Template object reference
 * Returns:
 *      - Filtered string
 * @access public
 */
function serendipity_replaceSmartyVars(string $source, null|string|\Smarty_Internal_Template $template) : string {
     return str_replace('$CONST.', '$smarty.const.', $source);
}

/**
 * Initialize the Smarty framework for use in Serendipity
 *
 * Args:
 *      - (Optional) Smarty vars array
 * Returns:
 *      - True on success, False on fail
 * @access public
 */
function serendipity_smarty_init(?iterable $vars = []) : bool  {
    global $serendipity, $template_config, $template_global_config, $template_config_groups;

    if (empty($serendipity['smarty'])) {

        $template_dir = $serendipity['serendipityPath'] . $serendipity['templatePath'] . $serendipity['template'];

        if (!defined('IN_serendipity_admin') && file_exists($template_dir . '/template.inc.php')) {
            // If this file exists, a custom template engine will be loaded.
            // Beware: Smarty is used in the Administration Backend, despite of this.
            // Special case "preview_iframe(d) Backend previews" are configured directly in the serendipity_iframe() function, since being a different "scope"
            include_once $template_dir . '/template.inc.php';
        } else {

            // Backend template overwritten here (NOT earlier due to Frontend specific check)
            if (defined('IN_serendipity_admin')) {
                $template_dir = $serendipity['serendipityPath'] . $serendipity['templatePath'] . $serendipity['template_backend'];
            }

            // Set a session variable if Smarty fails:
            $prev_smarty = $_SESSION['no_smarty'] ?? null;
            $_SESSION['no_smarty'] = true;

            if (LANG_CHARSET != 'UTF-8') {
                @define('SMARTY_MBSTRING', false);
                @define('SMARTY_RESOURCE_CHAR_SET', LANG_CHARSET);
            }

            // define cache resources to load with Smarty - see Smarty cache readme - needs enabled cache, which does not work the way we use Smarty!
            #@define('APC_EXTENSION_LOADED', extension_loaded('apc') && ini_get('apc.enabled'));
            #@define('MEMCACHE_EXTENSION_LOADED', (class_exists('Memcached',false) || class_exists('Memcache',false)) && (extension_loaded("memcached") || extension_loaded("memcache")));

            // Default Smarty Engine will be used
            @define('SMARTY_DIR', S9Y_PEAR_PATH . 'Smarty/libs/');
            if (!class_exists('Smarty')) {
                include_once SMARTY_DIR . 'Smarty.class.php';
            }

            if (!class_exists('Smarty')) {
                return false;
            }

            // include the serendipity smarty constructor
            if (!class_exists('Serendipity_Smarty')) {
                include_once S9Y_INCLUDE_PATH . 'include/serendipity_smarty_class.inc.php';
            }

            if (!class_exists('Serendipity_Smarty')) {
                return false;
            }

            // set smarty instance
            #$serendipity['smarty'] = new \Serendipity_Smarty;
            // initialize smarty object by instance
            $serendipity['smarty'] = Serendipity_Smarty::getInstance();
            // debug moved to class

            // Hooray for Smarty:
            $_SESSION['no_smarty'] = $prev_smarty;

            // enable security policy by instance of the Smarty_Security class
            $serendipity['smarty']->enableSecurity('Serendipity_Smarty_Security_Policy');

            // debugging...
            #echo '<pre>';print_r($serendipity['smarty']);echo '</pre>';#exit;
            #$serendipity['smarty']->testInstall();exit;
            // extreme debugging with undocumented internal flag which enables a trace output from the parser during debugging
            #$serendipity['smarty']->_parserdebug = true; // be careful!

            /**
             * ToDo: Check for possible API changes in Smarty 3.2 [smarty_modifier_foobar, --> [smarty_modifier_foobar, smarty_function_foobar, smarty_block_foobar] (in class)]
             * smarty_modifier_foobar(Smarty $smarty, $string, ...) vs. smarty_modifier_foobar($string, ...)
             **/
            $serendipity['smarty']->registerPlugin('modifier', 'makeFilename', 'serendipity_makeFilename');
            $serendipity['smarty']->registerPlugin('modifier', 'xhtml_target', 'serendipity_xhtml_target');
            $serendipity['smarty']->registerPlugin('modifier', 'emptyPrefix', 'serendipity_emptyPrefix');
            $serendipity['smarty']->registerPlugin('modifier', 'formatTime', 'serendipity_smarty_formatTime');
            $serendipity['smarty']->registerPlugin('modifier', 'serendipity_utf8_encode', 'serendipity_utf8_encode');
            $serendipity['smarty']->registerPlugin('modifier', 'ifRemember', 'serendipity_ifRemember');
            $serendipity['smarty']->registerPlugin('modifier', 'checkPermission', 'serendipity_checkPermission');
            $serendipity['smarty']->registerPlugin('modifier', 'serendipity_refhookPlugin', 'serendipity_smarty_refhookPlugin');
            $serendipity['smarty']->registerPlugin('modifier', 'serendipity_html5time', 'serendipity_smarty_html5time');
            $serendipity['smarty']->registerPlugin('modifier', 'rewriteURL', 'serendipity_rewriteURL');
            $serendipity['smarty']->registerPlugin('modifier', 'cleanChars', 'serendipity_cleanChars');

            // Fixing deprecation notices up from Smarty 4.5.2.
            // Real PHP methods as custom registered modifiers up from Smarty v.4.5.2
            $serendipity['smarty']->registerPlugin('modifier', 'count', 'count');
            $serendipity['smarty']->registerPlugin('modifier', 'nl2br', 'nl2br');
            $serendipity['smarty']->registerPlugin('modifier', 'str_repeat', 'str_repeat');
            $serendipity['smarty']->registerPlugin('modifier', 'print_r', 'print_r');
            $serendipity['smarty']->registerPlugin('modifier', 'sprintf', 'sprintf');

            // Register Serendipity Smarty functions
            $serendipity['smarty']->registerPlugin('function', 'serendipity_printSidebar', 'serendipity_smarty_printSidebar');
            $serendipity['smarty']->registerPlugin('function', 'serendipity_hookPlugin', 'serendipity_smarty_hookPlugin');
            $serendipity['smarty']->registerPlugin('function', 'serendipity_showPlugin', 'serendipity_smarty_showPlugin');
            $serendipity['smarty']->registerPlugin('function', 'serendipity_getFile', 'serendipity_smarty_getFile');
            $serendipity['smarty']->registerPlugin('function', 'serendipity_printComments', 'serendipity_smarty_printComments');
            $serendipity['smarty']->registerPlugin('function', 'serendipity_printTrackbacks', 'serendipity_smarty_printTrackbacks');
            $serendipity['smarty']->registerPlugin('function', 'serendipity_rss_getguid', 'serendipity_smarty_rss_getguid');
            $serendipity['smarty']->registerPlugin('function', 'serendipity_fetchPrintEntries', 'serendipity_smarty_fetchPrintEntries');
            $serendipity['smarty']->registerPlugin('function', 'serendipity_getTotalCount', 'serendipity_smarty_getTotalCount');
            $serendipity['smarty']->registerPlugin('function', 'pickKey', 'serendipity_smarty_pickKey');
            $serendipity['smarty']->registerPlugin('function', 'serendipity_showCommentForm', 'serendipity_smarty_showCommentForm');
            $serendipity['smarty']->registerPlugin('function', 'serendipity_getImageSize', 'serendipity_smarty_getImageSize');
            $serendipity['smarty']->registerPlugin('function', 'serendipity_getConfigVar', 'serendipity_smarty_getConfigVar');
            $serendipity['smarty']->registerPlugin('function', 'serendipity_setFormToken', 'serendipity_smarty_setFormToken');

            $serendipity['smarty']->registerFilter('pre', 'serendipity_replaceSmartyVars'); // see the DOC Note

        }

        if (empty($serendipity['smarty_file'])) {
            $serendipity['smarty_file'] = 'index.tpl';
        }

        $category      = false;
        $category_info = array();
        if (isset($serendipity['GET']['category'])) {
            $category = (int)$serendipity['GET']['category'];
            if (isset($GLOBALS['cInfo'])) {
                $category_info = $GLOBALS['cInfo'];
            } else {
                $category_info = serendipity_fetchCategoryInfo($category);
            }
        }

        $ct = !empty($serendipity['last_template_change']) ? $serendipity['last_template_change'] : time();

        if (empty($serendipity['smarty_vars']['head_link_stylesheet'])) {
            $serendipity['smarty_vars']['head_link_stylesheet_frontend'] = serendipity_rewriteURL('serendipity.css');

            if (defined('IN_serendipity_admin') && IN_serendipity_admin === true) {
                $serendipity['smarty_vars']['head_link_stylesheet'] = serendipity_rewriteURL('serendipity_admin.css');
            } else {
                $serendipity['smarty_vars']['head_link_stylesheet'] = serendipity_rewriteURL('serendipity.css');
            }
        }

        if (empty($serendipity['smarty_vars']['head_link_script'])) {
            if (defined('IN_serendipity_admin') && IN_serendipity_admin === true) {
                $serendipity['smarty_vars']['backend_hook_script'] = $serendipity['smarty_vars']['head_link_script'] = serendipity_rewriteURL('serendipity_admin.js');
            } else {
                $serendipity['smarty_vars']['head_link_script'] = serendipity_rewriteURL('serendipity.js');
            }
        }

        $_force_backendpopups = explode(',', $serendipity['enableBackendPopupGranular'] ?? ''); // fall back to an empty string value if this global is in null state on frontend and unlogged login attempts !
        $force_backendpopups  = array();
        foreach($_force_backendpopups AS $fbp_key => $fbp_val) {
            $fbp_val = trim($fbp_val);
            if (empty($fbp_val)) continue;
            $force_backendpopups[$fbp_val] = $fbp_val;
        }

        $serendipity['smarty']->assign(
            array(
                'head_charset'              => LANG_CHARSET,
                'head_title'                => $serendipity['head_title'],
                'head_subtitle'             => $serendipity['head_subtitle'],
                'head_link_stylesheet'      => $serendipity['smarty_vars']['head_link_stylesheet'],
                'backend_hook_script'       => $serendipity['smarty_vars']['backend_hook_script'] ?? null,
                'head_link_script'          => $serendipity['smarty_vars']['head_link_script'],
                'head_link_stylesheet_frontend' => $serendipity['smarty_vars']['head_link_stylesheet_frontend'] ?? null,

                'use_popups'                => false, // REFACTORING - REMOVE when ready in templates
                'use_backendpopups'         => false, // REFACTORING - REMOVE when ready in templates
                'force_backendpopups'       => $force_backendpopups,
                'is_embedded'               => (empty($serendipity['embed']) || $serendipity['embed'] === 'false' || $serendipity['embed'] === false) ? false : true, // means: independent from POPUP vs embedding !
                'is_raw_mode'               => $serendipity['smarty_raw_mode'],
                'is_logged_in'              => serendipity_userLoggedIn(),

                'entry_id'                  => (isset($serendipity['GET']['id']) && is_numeric($serendipity['GET']['id'])) ? $serendipity['GET']['id'] : false,
                'is_single_entry'           => (isset($serendipity['GET']['id']) && is_numeric($serendipity['GET']['id'])),

                'blogTitle'                 => $serendipity['blogTitle'] ?? '',
                'blogSubTitle'              => (!empty($serendipity['blogSubTitle']) ? $serendipity['blogSubTitle'] : ''),
                'blogDescription'           => $serendipity['blogDescription'] ?? '',

                'serendipityHTTPPath'       => $serendipity['serendipityHTTPPath'] ?? '',
                'serendipityDefaultBaseURL' => $serendipity['defaultBaseURL'] ?? '',
                'serendipityBaseURL'        => $serendipity['baseURL'] ?? '',
                'serendipityRewritePrefix'  => $serendipity['rewrite'] == 'none' ? $serendipity['indexFile'] . '?/' : '',
                'serendipityIndexFile'      => $serendipity['indexFile'],
                'serendipityVersion'        => $serendipity['expose_s9y'] ? $serendipity['version'] : '',

                'lang'                      => $serendipity['lang'],
                'category'                  => $category,
                'category_info'             => $category_info,
                'template'                  => $serendipity['template'],
                'templatePath'              => $serendipity['templatePath'],
                'template_backend'          => $serendipity['template_backend'],
                'wysiwyg_comment'           => ($serendipity['allowHtmlComment'] === true),
                'use_autosave'              => (isset($serendipity['use_autosave']) && serendipity_db_bool($serendipity['use_autosave'])) ? 'true' : 'false',

                'dateRange'                 => (!empty($serendipity['range']) ? $serendipity['range'] : array())
            )
        );

        if (count($vars) > 0) {
            $serendipity['smarty']->assign($vars);
        }

        // For advanced usage, we allow template authors to create a file 'config.inc.php' where they can
        // setup custom Smarty variables, modifiers etc. to use in their templates.

        // If a template engine is defined we need that config.inc.php file as well. The template's actual file is loaded after that to be able to overwrite config.
        if (isset($serendipity['template_engine']) && $serendipity['template_engine'] !== null) {
            $multi_engine_config = [];
            $p = explode(',', $serendipity['template_engine']);
            // Check multi configuration files
            $c = (count($p) > 1) ? true : false;
            // AN ENGINE ORDER set must always be: Parent, Grand - which is equal to the $template_dirs (serendipity_smarty_class) array ORDER, eg "b46", => "bootstrap4" [ => Standard => Backend => Plugin dir => Default ]
            if ($c) {
                // BUT for configuration variable merges we have to change the ORDER to overwrite duplicates with the last set !
                $p = array_reverse($p);
            }
            foreach($p AS $te) {
                $config = $serendipity['serendipityPath'] . $serendipity['templatePath'] . trim($te) . '/config.inc.php';

                if (file_exists($config)) {
                    include_once $config;
                    if ($c && isset($template_loaded_config) && is_array($template_loaded_config)) {
                        $multi_engine_config[] = $template_loaded_config;
                    }
                }
            }
        }

        // FIRST: Load config of the currently configured FRONTEND template. We might actually need this in the Backend (sidebar configuration, IPTC options, some others).
        // SECOND: Load config of the currently set template, which can also be the BACKEND template, or be the same as before. include_once takes care of only including the file once.
        $config = $serendipity['serendipityPath'] . $serendipity['templatePath'] . $serendipity['template'] . '/config.inc.php';
        if (file_exists($config)) {
            include_once $config;
            if (!empty($multi_engine_config)) {
                $multi_engine_config[] = $template_loaded_config;
            }
        }

        $config = $serendipity['smarty']->getConfigDir(0) . '/config.inc.php';
        if (file_exists($config)) {
            include_once $config;
            if (!empty($multi_engine_config)) {
                $multi_engine_config[] = $template_loaded_config;
            }
        }

        if (isset($template_loaded_config) && is_array($template_loaded_config)) {
            if (!empty($multi_engine_config)) {
                // merge multi engine theme configuration together uniquely
                $template_loaded_config = call_user_func_array('array_merge', $multi_engine_config);
            }
            $template_vars =& $template_loaded_config;
            $serendipity['smarty']->assignByRef('template_option', $template_vars);
        } elseif (is_array($template_config)) {
            $template_vars =& serendipity_loadThemeOptions($template_config, $serendipity['smarty_vars']['template_option']);
            $serendipity['smarty']->assignByRef('template_option', $template_vars);
        } else {
            // themes without a config
            $template_vars = array('date_format' => null);
            $serendipity['smarty']->assign('template_option', $template_vars);
        }
    }

    return true;
}

/**
 * Purge compiled Smarty Templates completely
 *
 * Args:
 *      -
 * Returns:
 *      - void
 * @access public
 */
function serendipity_smarty_purge() : void {
    global $serendipity;

    if (!is_object($serendipity['smarty'])) {
        serendipity_smarty_init();
    }
    $_cdir = new RecursiveDirectoryIterator($serendipity['smarty']->getCompileDir());
    $_dirs = new RecursiveIteratorIterator($_cdir);
    $files = new RegexIterator($_dirs, '@.*\.tpl\.php$@', RegexIterator::GET_MATCH);
    foreach($files AS $file) {
        if (is_writable($file[0])) {
            unlink($file[0]);
        } else {
            if (is_object($serendipity['logger'])) $serendipity['logger']->warning('Could not delete ' . $file[0]);
        }
    }
}

/**
 * Shut down the Smarty Framework, output all parsed data
 *
 * This function is meant to be used in embedded installations, like in Gallery.
 * Function can be called from foreign applications. ob_start() needs to
 * have been called before, and will be parsed into Smarty here
 *
 * Args:
 *      - The path to Serendipity
 * Returns:
 *      - void
 * @access public
 */
function serendipity_smarty_shutdown(string $serendipity_directory = '') : void {
    global $serendipity;

    #$cwd = getcwd();
    chdir($serendipity_directory);
    $raw_data = ob_get_contents();
    ob_end_clean();
    $serendipity['smarty']->assignByRef('content_message', $raw_data);

    serendipity_smarty_fetch('CONTENT', 'content.tpl');
    $serendipity['smarty']->assign('ENTRIES', '');
    if (empty($serendipity['smarty_file'])) {
        $serendipity['smarty_file'] = '404.tpl';
    }
    $serendipity['smarty']->display(serendipity_getTemplateFile($serendipity['smarty_file'], 'serendipityPath'));
}

/**
 * Render a Smarty-template
 *
 * Args:
 *      - $tplfile: path to the template-file
 *      - $data: map with the variables to assign
 *      - $debugtype: If set, debug string is preceded. Can be set to HTML or JS.
 *      - $debug: Possible debug string that is preceded to output
 * Returns:
 *      - compiled file string
 * @access public
 */
function serendipity_smarty_showTemplate(string $tplfile, ?iterable $data = null, ?string $debugtype = null, ?string $debug = null) : string {
    global $serendipity;

    if (!isset($serendipity['smarty']) || !is_object($serendipity['smarty'])) {
        serendipity_smarty_init();
    }

    if ($data !== null) {
        // An iframed preview meeds to remove the loading="lazy" attribute to get the correct height !!
        if ($tplfile == 'preview_iframe.tpl' && isset($data['preview'])) {
            $data['preview'] = str_replace(' loading="lazy"', '', $data['preview']);
        }
        $serendipity['smarty']->assign($data);
    }

    $tfile = ($tplfile == 'preview_iframe.tpl')
                ? serendipity_getTemplateFile($tplfile, 'serendipityPath', true)
                : serendipity_getTemplateFile($tplfile, 'serendipityPath');

    if ($debug !== null) {
        if ($debugtype == 'HTML') {
            $debug = '<!-- Dynamically fetched ' . htmlspecialchars(str_replace($serendipity['serendipityPath'], '', $tfile)) . ' on ' . date('Y-m-d H:i') . ', called from: ' . $debug . " -->\n";
        } else {
            $debug = '/* Dynamically fetched ' . htmlspecialchars(str_replace($serendipity['serendipityPath'], '', $tfile)) . ' on ' . date('Y-m-d H:i') . ', called from: ' . $debug . " */\n";
        }
    }

    return $debug . $serendipity['smarty']->fetch('file:'. $tfile);
}
