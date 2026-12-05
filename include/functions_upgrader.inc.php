<?php
# Copyright (c) 2003-2005, Jannis Hermanns (on behalf the Serendipity Developer Team)
# All rights reserved.  See LICENSE file for licensing details

declare(strict_types=1);

if (IN_serendipity !== true) {
    die ("Don't hack!");
}

if (defined('S9Y_FRAMEWORK_UPGRADER')) {
    return;
}
@define('S9Y_FRAMEWORK_UPGRADER', true);

/**
 * This is a list of functions that are used by the upgrader. Define functions here that
 * are not used within usual Serendipity control flow
 */

/* A list of old WYSIWYG-Editor lib directories which got obsolete in 2.0 */
$dead_htmlarea_dirs = array(
    $serendipity['serendipityPath'] . 'htmlarea/contrib',
    $serendipity['serendipityPath'] . 'htmlarea/examples',
    $serendipity['serendipityPath'] . 'htmlarea/images',
    $serendipity['serendipityPath'] . 'htmlarea/lang',
    $serendipity['serendipityPath'] . 'htmlarea/modules',
    $serendipity['serendipityPath'] . 'htmlarea/plugins',
    $serendipity['serendipityPath'] . 'htmlarea/popups',
    $serendipity['serendipityPath'] . 'htmlarea/skins',
    $serendipity['serendipityPath'] . 'htmlarea/ckeditor/samples'
);

/* A list of old Serendipity files which were not marked obsolete with 2.0.0 upgrade - now 2.0.2 */
$dead_files_200 = array(
    'serendipity_editor.js',
    'serendipity_define.js.php',
    'bundled-libs/dragdrop.js',
    'bundled-libs/imgedit.js',
    'bundled-libs/Smarty/libs/sysplugins/smarty_config_source.php',
    'bundled-libs/Smarty/libs/sysplugins/smarty_internal_config.php',
    'bundled-libs/YahooUI/treeview/license.txt',
    'bundled-libs/YahooUI/treeview/treeview.js',
    'bundled-libs/YahooUI/treeview/YAHOO.js',
    'deployment/serendipity_editor.js',
    'deployment/serendipity_define.js.php',
    'docs/CHANGED_FILES',
    'docs/INSTALL_EMBEDED',
    'docs/INSTALL_SHARED',
    'docs/UPGRADE',
    'docs/upgrade.sh',
    'htmlarea/ChangeLog',
    'htmlarea/dialog.js',
    'htmlarea/release-notes.html',
    'include/plugin_internal.inc.php',
    'templates/HOWTO',
    'templates/blue/htmlarea.css',
    'templates/default/htmlarea.css',
    'templates/default-rtl/htmlarea.css'
);

/* A list of old lib directories which were not marked obsolete with 2.0.0 upgrade - now 2.0.2 */
$dead_dirs_200 = array(
    $serendipity['serendipityPath'] . 'htmlarea/plugins/ImageManage',
    $serendipity['serendipityPath'] . 'htmlarea/plugins',
    $serendipity['serendipityPath'] . 'bundled-libs/YahooUI/treeview',
    $serendipity['serendipityPath'] . 'bundled-libs/YahooUI'
);

/* A list of old or beta Serendipity files, which were not marked obsolete with the 2.0.2 upgrade, or were removed by 2.1.0 */
$dead_files_202 = array(
    'composer.phar',
    'bundled-libs/katzgrau/klogger/phpunit.xml',
    'bundled-libs/PEAR5.php',
    'bundled-libs/Smarty/.travis.yml',
    'bundled-libs/Smarty/composer.json',
    'bundled-libs/Smarty/COPYING.lib',
    'bundled-libs/Smarty/libs/sysplugins/smarty_internal_extension_clear.php',
    'bundled-libs/Smarty/libs/sysplugins/smarty_internal_extension_codeframe.php',
    'bundled-libs/Smarty/libs/sysplugins/smarty_internal_extension_config.php',
    'bundled-libs/Smarty/libs/sysplugins/smarty_internal_extension_defaulttemplatehandler.php',
    'bundled-libs/Smarty/libs/sysplugins/smarty_internal_filter_handler.php',
    'bundled-libs/Smarty/libs/sysplugins/smarty_internal_function_call_handler.php',
    'bundled-libs/Smarty/libs/sysplugins/smarty_internal_get_include_path.php',
    'bundled-libs/Smarty/libs/sysplugins/smarty_internal_runtime_inline.php',
    'bundled-libs/Smarty/libs/sysplugins/smarty_internal_utility.php',
    'bundled-libs/Smarty/libs/sysplugins/smarty_internal_write_file.php',
    'bundled-libs/Smarty/travis.ini',
    'docs/CHANGED_FILES',
    'docs/INSTALL_EMBEDED',
    'docs/INSTALL_SHARED',
    'docs/UPGRADE',
    'docs/upgrade.sh',
    'htmlarea/autoload.php',
    'htmlarea/ckeditor/ckeditor/build-config.js',
    'htmlarea/composer.json',
    'htmlarea/composer.lock',
    'plugins/serendipity_event_gravatar/ycon/UTF-8/lang_pl.inc.php',
    'plugins/serendipity_event_gravatar/UTF-8/documentation_cz.html',
    'plugins/serendipity_event_gravatar/UTF-8/documentation_cs.html',
    'plugins/serendipity_event_creativecommons/UTF-8/documentation_cz.html',
    'plugins/serendipity_event_creativecommons/UTF-8/documentation_cs.html',
    'templates/default/dragdrop.js',
    'templates/default/imgedit.js',
    'templates/default/admin/admin_scripts.js',
/*    'templates/default/admin/entries.tpl',*/
    'templates/default/admin/header_spawn.js',
    'templates/default/admin/image_selector.js',
    'templates/default/admin/imgedit.css',
/*    'templates/default/admin/index.tpl',
    'templates/default/admin/media_choose.tpl',*/
    'templates/default/admin/media_imgedit.tpl',
    'templates/default/admin/media_imgedit_done.tpl',
/*    'templates/default/admin/media_items.tpl',
    'templates/default/admin/media_pane.tpl',
    'templates/default/admin/media_properties.tpl',*/
    'templates/default/admin/media_showitem.tpl',
/*    'templates/default/admin/media_upload.tpl',*/
    'templates/default/admin/pluginmanager.css',
/*    'templates/default/admin/style.css',*/
    'templates/default/admin/img/accept.png',
    'templates/default/admin/img/admin_msg_error.png',
    'templates/default/admin/img/admin_msg_note.png',
    'templates/default/admin/img/admin_msg_success.png',
    'templates/default/admin/img/background.jpg',
    'templates/default/admin/img/banner_background.png',
    'templates/default/admin/img/big_delete.png',
    'templates/default/admin/img/big_rename.png',
    'templates/default/admin/img/big_resize.png',
    'templates/default/admin/img/big_rotate_ccw.png',
    'templates/default/admin/img/big_rotate_cw.png',
    'templates/default/admin/img/big_zoom.png',
    'templates/default/admin/img/button_background.png',
    'templates/default/admin/img/clock.png',
    'templates/default/admin/img/clock_future.png',
    'templates/default/admin/img/configure.png',
    'templates/default/admin/img/delete.png',
    'templates/default/admin/img/downarrow.png',
    'templates/default/admin/img/edit.png',
    'templates/default/admin/img/folder.png',
    'templates/default/admin/img/grablet.gif',
    'templates/default/admin/img/grablet_over.gif',
    'templates/default/admin/img/imgedit_area.gif',
    'templates/default/admin/img/imgedit_orientation.gif',
    'templates/default/admin/img/imgedit_slider.gif',
    'templates/default/admin/img/imgedit_varea.gif',
    'templates/default/admin/img/infobar_background.png',
    'templates/default/admin/img/install.png',
    'templates/default/admin/img/install_now.png',
    'templates/default/admin/img/install_now_spartacus.png',
    'templates/default/admin/img/install_template.png',
    'templates/default/admin/img/menu_background.png',
    'templates/default/admin/img/menuheader_background.png',
    'templates/default/admin/img/menuitem.png',
    'templates/default/admin/img/next.png',
    'templates/default/admin/img/previous.png',
    'templates/default/admin/img/rotate.png',
    'templates/default/admin/img/unconfigure.png',
    'templates/default/admin/img/uparrow.png',
    'templates/default/admin/img/upgrade_now.png',
    'templates/default/admin/img/user_admin.png',
    'templates/default/admin/img/user_chief.png',
    'templates/default/admin/img/user_editor.png',
    'templates/default/admin/img/zoom.png',
    'templates/2k11/admin/media_showitem.tpl',
    'templates/Sagittarius-A/admin/media_showitem.tpl'
);

/* A list of old non-empty directories which were removed with 2.1.0 */
$dead_dirs_202 = array(
    $serendipity['serendipityPath'] . 'bundled-libs/docs',
    $serendipity['serendipityPath'] . 'bundled-libs/katzgrau/klogger/tests',
    $serendipity['serendipityPath'] . 'bundled-libs/psr/log/Psr/Log/Test',
    $serendipity['serendipityPath'] . 'bundled-libs/Text',
    $serendipity['serendipityPath'] . 'htmlarea/ckeditor/ckeditor',
    $serendipity['serendipityPath'] . 'htmlarea/composer',
    $serendipity['serendipityPath'] . 'plugins/serendipity_event_gravatar/ycon/UTF-8',
    $serendipity['serendipityPath'] . 'templates/2k11/admin/img',
    $serendipity['serendipityPath'] . 'templates/default/treeview',
    $serendipity['serendipityPath'] . 'templates/default/YahooUI',
/*    $serendipity['serendipityPath'] . 'templates/bulletproof/admin',*/
    $serendipity['serendipityPath'] . 'templates/default-rtl/admin',
    $serendipity['serendipityPath'] . 'templates/carl_contest/admin',
    $serendipity['serendipityPath'] . 'templates/competition/admin',
    $serendipity['serendipityPath'] . 'templates/contest/admin'
);

/* A list of Serendipity files, which were removed by 2.2.0 */
$dead_files_220 = array(
    'bundled-libs/simplepie/simplepie.inc'
);

/* A list of Serendipity plugin .htaccess files, which are not necessary to keep with the 2.3.0 upgrade any more */
$dead_files_230hta = array(
    'plugins/serendipity_event_aggregator/.htaccess',
    'plugins/serendipity_event_amazonchooser/.htaccess',
    'plugins/serendipity_event_assigncategories/.htaccess',
    'plugins/serendipity_event_autotitle/.htaccess',
    'plugins/serendipity_event_autoupdate/.htaccess',
    'plugins/serendipity_event_backend/.htaccess',
    'plugins/serendipity_event_blogpdf/.htaccess',
    'plugins/serendipity_event_browserid/.htaccess',
    'plugins/serendipity_event_cal/.htaccess',
    'plugins/serendipity_event_categorytemplates/.htaccess',
    'plugins/serendipity_event_ckeditor/.htaccess',
    'plugins/serendipity_event_comics/.htaccess',
    'plugins/serendipity_event_commentedit/.htaccess',
    'plugins/serendipity_event_commentsearch/.htaccess',
    'plugins/serendipity_event_commentspice/.htaccess',
    'plugins/serendipity_event_communityrating/.htaccess',
    'plugins/serendipity_event_contactform/.htaccess',
    'plugins/serendipity_event_cpgselector/.htaccess',
    'plugins/serendipity_event_cronjob/.htaccess',
    'plugins/serendipity_event_customarchive/.htaccess',
    'plugins/serendipity_event_dbclean/.htaccess',
    'plugins/serendipity_event_disqus/.htaccess',
    'plugins/serendipity_event_downloadmanager/.htaccess',
    'plugins/serendipity_event_email_bot_obfuscator/.htaccess',
    'plugins/serendipity_event_emoticonchooser/.htaccess',
    'plugins/serendipity_event_externalauth/.htaccess',
    'plugins/serendipity_event_facebook/.htaccess',
    'plugins/serendipity_event_faq/.htaccess',
    'plugins/serendipity_event_faq/img/.htaccess',
    'plugins/serendipity_event_filter_entries/.htaccess',
    'plugins/serendipity_event_findmore/.htaccess',
    'plugins/serendipity_event_flattr/.htaccess',
    'plugins/serendipity_event_flickr/.htaccess',
    'plugins/serendipity_event_forgotpassword/.htaccess',
    'plugins/serendipity_event_forum/.htaccess',
    'plugins/serendipity_event_forum/img/.htaccess',
    'plugins/serendipity_event_freetag/.htaccess',
    'plugins/serendipity_event_geotag/.htaccess',
    'plugins/serendipity_event_geourl/.htaccess',
    'plugins/serendipity_event_geshi/.htaccess',
    'plugins/serendipity_event_getid3/.htaccess',
    'plugins/serendipity_event_google_analytics/.htaccess',
    'plugins/serendipity_event_google_sitemap/.htaccess',
    'plugins/serendipity_event_gravatar/.htaccess',
    'plugins/serendipity_event_guestbook/.htaccess',
    'plugins/serendipity_event_imageselectorplus/.htaccess',
    'plugins/serendipity_event_includeentry/.htaccess',
    'plugins/serendipity_event_karma/.htaccess',
    'plugins/serendipity_event_lightbox/.htaccess',
    'plugins/serendipity_event_linklist/.htaccess',
    'plugins/serendipity_event_linktoolbar/.htaccess',
    'plugins/serendipity_event_linktrimmer/.htaccess',
    'plugins/serendipity_event_livecomment/.htaccess',
    'plugins/serendipity_event_lsrstopper/.htaccess',
    'plugins/serendipity_event_markdown/.htaccess',
    'plugins/serendipity_event_metadesc/.htaccess',
    'plugins/serendipity_event_microformats/.htaccess',
    'plugins/serendipity_event_mobile_output/.htaccess',
    'plugins/serendipity_event_multilingual/.htaccess',
    'plugins/serendipity_event_mycalendar/.htaccess',
    'plugins/serendipity_event_mymood/.htaccess',
    'plugins/serendipity_event_oembed/.htaccess',
    'plugins/serendipity_event_openid/.htaccess',
    'plugins/serendipity_event_page_nugget/.htaccess',
    'plugins/serendipity_event_podcast/.htaccess',
    'plugins/serendipity_event_popfetcher/.htaccess',
    'plugins/serendipity_event_proxy_realip/.htaccess',
    'plugins/serendipity_event_recaptcha/.htaccess',
    'plugins/serendipity_event_searchhighlight/.htaccess',
    'plugins/serendipity_event_smartymarkup/.htaccess',
    'plugins/serendipity_event_spamblock_bayes/.htaccess',
    'plugins/serendipity_event_staticpage/.htaccess',
    'plugins/serendipity_event_statistics/.htaccess',
    'plugins/serendipity_event_suggest/.htaccess',
    'plugins/serendipity_event_template_editor/.htaccess',
    'plugins/serendipity_event_tinymce/.htaccess',
    'plugins/serendipity_event_todolist/.htaccess',
    'plugins/serendipity_event_trackback/.htaccess',
    'plugins/serendipity_event_wikilinks/.htaccess',
    'plugins/serendipity_event_xmlrpc/.htaccess',
    'plugins/serendipity_event_dpsyntaxhighlighter/.htaccess',
    'plugins/serendipity_plugin_twitter/.htaccess'
);

/* A list of Styx files, which were removed or renamed by 2.4.0 */
$dead_files_240 = array(
    'bundled-libs/Smarty/libs/plugins/shared.mb_wordwrap.php',
/*    'bundled-libs/Smarty/libs/sysplugins/smarty_internal_compile_block_child.php',
    'bundled-libs/Smarty/libs/sysplugins/smarty_internal_compile_block_parent.php',*/
    'sql/dbpre.sql'
);

/* A list of old or removed directories for 2.4.0 */
$dead_dirs_240 = array(
    $serendipity['serendipityPath'] . 'plugins/serendipity_event_cleanspam'
);

/* A list of Styx files, to be removed or renamed by 2.5.0 */
$dead_files_250 = array(
    'bundled-libs/HTTP/Request.php',
    'bundled-libs/NET/CheckIP.php',
    'bundled-libs/NET/Socket.php',
    'bundled-libs/NET/URL.php',
    'templates/2k11/feed_0.91.tpl',
    'templates/2k11/feed_1.0.tpl',
    'templates/2k11/feed_2.0.tpl',
    'templates/2k11/feed_atom0.3.tpl',
    'templates/2k11/feed_atom1.0.tpl',
    'templates/2k11/feed_opml1.0.tpl',
    'templates/2k11/UTF-8/lang_en.inc.php',
    'templates/bootstrap4/UTF-8/lang_en.inc.php',
    'templates/bulletproof/UTF-8/lang_en.inc.php',
    'templates/default/admin/img/readonly.png',
    'templates/next/UTF-8/lang_en.inc.php'
);

/* A list of old or removed directories for 2.5.0 */
$dead_dirs_250 = array(
    $serendipity['serendipityPath'] . 'bundled-libs/HTTP/Request',
    $serendipity['serendipityPath'] . 'plugins/serendipity_event_browsercompatibility'
);

/* A list of Styx files, to be removed or renamed by 2.6.0 */
$dead_files_260 = array(
    'templates_c/.htaccess',
    'templates/2k11/preview_backend_fullsize.jpg',
    'templates/clean-blog/backend_templates/default_staticpage_backend.tpl',
    'templates/default/admin/README.txt',
    'templates/timeline/backend_templates/default_staticpage_backend.tpl'
);

/* A list of old or removed directories for 2.6.0 */
$dead_dirs_260 = array(
    $serendipity['serendipityPath'] . 'templates/2k11/admin'
);

/* A list of Styx files, to be removed or renamed by 2.7.0 */
$dead_files_270 = array(
    'include/admin/entries_overview.inc.php',
    'templates/default/admin/entries_overview.inc.tpl'
);

/* A list of Styx files, to be removed or renamed by 3.0.0 */
$dead_files_300 = array(
    'include/db/generic.inc.php',
    'templates/default/admin/js/jquery.cookie.js',
    'sql/db_update_0.2_0.3_mysql.sql',
    'sql/db_update_0.2_0.3_postgres.sql',
    'sql/db_update_0.3_0.4_mysql.sql',
    'sql/db_update_0.3_0.4_postgres.sql',
    'sql/db_update_0.5.1_0.6_mysql.sql',
    'sql/db_update_0.5.1_0.6_postgres.sql',
    'sql/db_update_0.5_0.5.1_mysql.sql',
    'sql/db_update_0.5_0.5.1_postgres.sql',
    'sql/db_update_0.6.10_0.6.11_mysql.sql',
    'sql/db_update_0.6.10_0.6.11_postgres.sql',
    'sql/db_update_0.6.1_0.6.2_mysql.sql',
    'sql/db_update_0.6.1_0.6.2_postgres.sql',
    'sql/db_update_0.6.2_0.6.3_mysql.sql',
    'sql/db_update_0.6.2_0.6.3_postgres.sql',
    'sql/db_update_0.6.3_0.6.4_mysql.sql',
    'sql/db_update_0.6.3_0.6.4_postgres.sql',
    'sql/db_update_0.6.4_0.6.5_mysql.sql',
    'sql/db_update_0.6.4_0.6.5_postgres.sql',
    'sql/db_update_0.6.5_0.6.6_mysql.sql',
    'sql/db_update_0.6.5_0.6.6_postgres.sql',
    'sql/db_update_0.6.6_0.6.7_mysql.sql',
    'sql/db_update_0.6.6_0.6.7_postgres.sql',
    'sql/db_update_0.6.8_0.6.9_mysql.sql',
    'sql/db_update_0.6.8_0.6.9_postgres.sql',
    'sql/db_update_0.6.9_0.7.0_mysql.sql',
    'sql/db_update_0.6.9_0.7.0_postgresql.sql',
    'sql/db_update_0.6_0.6.1_mysql.sql',
    'sql/db_update_0.6_0.6.1_postgres.sql',
    'sql/db_update_0.8-alpha10_0.8-alpha11_mysql.sql',
    'sql/db_update_0.8-alpha11_0.8-alpha12_mysql.sql',
    'sql/db_update_0.8-alpha11_0.8-alpha12_postgres.sql',
    'sql/db_update_0.8-alpha11_0.8-alpha12_sqlite.sql',
    'sql/db_update_0.8-alpha12_0.8-alpha13_mysql.sql',
    'sql/db_update_0.8-alpha12_0.8-alpha13_postgres.sql',
    'sql/db_update_0.8-alpha12_0.8-alpha13_sqlite.sql',
    'sql/db_update_0.8-alpha1_0.8-alpha2_mysql.sql',
    'sql/db_update_0.8-alpha4_0.8-alpha5_mysql.sql',
    'sql/db_update_0.8-alpha4_0.8-alpha5_postgres.sql',
    'sql/db_update_0.8-alpha4_0.8-alpha5_sqlite.sql',
    'sql/db_update_0.8-alpha5_0.8-alpha6_mysql.sql',
    'sql/db_update_0.8-alpha5_0.8-alpha6_postgres.sql',
    'sql/db_update_0.8-alpha5_0.8-alpha6_sqlite.sql',
    'sql/db_update_0.8-beta3_0.8-beta4_mysql.sql',
    'sql/db_update_0.8-beta3_0.8-beta4_postgres.sql',
    'sql/db_update_0.8-beta3_0.8-beta4_sqlite.sql',
    'sql/db_update_0.8-beta5_0.8-beta6_mysql.sql',
    'sql/db_update_0.8-beta5_0.8-beta6_postgres.sql',
    'sql/db_update_0.8-beta5_0.8-beta6_sqlite.sql',
    'sql/db_update_0.9-alpha1_0.9-alpha2_mysql.sql',
    'sql/db_update_0.9-alpha1_0.9-alpha2_postgres.sql',
    'sql/db_update_0.9-alpha1_0.9-alpha2_sqlite.sql',
    'sql/db_update_0.9-alpha2_0.9-alpha3_mysql.sql',
    'sql/db_update_0.9-alpha3_0.9-alpha4_mysql.sql',
    'sql/db_update_0.9-alpha4_0.9-alpha5_mysql.sql',
    'sql/db_update_1.1-alpha1_1.1-alpha2_mysql.sql',
    'sql/db_update_1.1-alpha2_1.1-alpha3_mysql.sql',
    'sql/db_update_1.1-alpha3_1.1-alpha4_mysql.sql',
    'sql/db_update_1.1-alpha4_1.1-alpha5_mysql.sql',
    'sql/db_update_1.1-alpha4_1.1-alpha5_postgres.sql',
    'sql/db_update_1.1-alpha4_1.1-alpha5_sqlite.sql',
    'sql/db_update_1.1-alpha5_1.1-alpha6_mysql.sql',
    'sql/db_update_1.1-alpha5_1.1-alpha6_postgres.sql',
    'sql/db_update_1.1-alpha5_1.1-alpha6_sqlite.sql',
    'sql/db_update_1.1-beta3_1.1-beta4_mysql.sql',
    'sql/db_update_1.1-beta3_1.1-beta4_postgres.sql',
    'sql/db_update_1.1-beta3_1.1-beta4_sqlite.sql',
    'sql/db_update_1.2-alpha1_1.2_alpha2_mysql.sql',
    'sql/db_update_1.2-alpha1_1.2_alpha2_postgres.sql',
    'sql/db_update_1.2-alpha1_1.2_alpha2_sqlite.sql',
    'sql/db_update_1.2-alpha2_1.2-alpha3_mysql.sql',
    'sql/db_update_1.2-alpha2_1.2-alpha3_postgres.sql',
    'sql/db_update_1.2-alpha2_1.2-alpha3_sqlite.sql',
    'sql/db_update_1.2-alpha3_1.2_alpha4_mysql.sql',
    'sql/db_update_1.2-alpha3_1.2_alpha4_postgres.sql',
    'sql/db_update_1.2-alpha3_1.2_alpha4_sqlite.sql',
    'sql/db_update_1.5-alpha1_1.5-alpha2_mysql.sql',
    'sql/db_update_1.5-alpha1_1.5-alpha2_postgres.sql',
    'sql/db_update_1.5-alpha1_1.5-alpha2_sqlite.sql',
    'templates/pure/modernizr.min.js'
);

/* A list of old or removed directories for 3.0.0 */
$dead_dirs_300 = array(
    $serendipity['serendipityPath'] . 'bundled-libs/paragonie/random_compat',
    $serendipity['serendipityPath'] . 'bundled-libs/cryptor',
    $serendipity['serendipityPath'] . 'bundled-libs/zendframework',
    $serendipity['serendipityPath'] . 'htmlarea',
    $serendipity['serendipityPath'] . 'templates/2styx',
    $serendipity['serendipityPath'] . 'templates_c/2styx'
);

/* A list of Styx files, to be removed or renamed by 3.1.0 */
$dead_files_310 = array(
    'templates/default/admin/serendipity_editor.js',
    'templates/default/admin/serendipity_editor.js.php',
    'templates/default/admin/serendipity_editor.js.tpl',
    'templates/default-php/admin/serendipity_editor.js.tpl'
);

/* A list of old or removed directories for 3.1.0 */
$dead_dirs_310 = array(
    $serendipity['serendipityPath'] . 'cache'
);

/* A list of Styx files, to be removed or renamed by 3.2.0 */
$dead_files_320 = array(
    'plugins/serendipity_event_autoupdate/UTF-8/lang_en.inc.php',
    'templates/pure/legal.txt',
    'templates/pure19/legal.txt'
);

/* A list of old or removed directories for 3.3.0 */
$dead_dirs_330 = array(
    $serendipity['serendipityPath'] . 'templates/bulletproof',
    $serendipity['serendipityPath'] . 'templates/pure19'
);

/* A list of Styx files, to be removed or renamed by 3.3.0 */
$dead_files_330 = array(
    'include/db/mysql.inc.php',
    'include/db/sqlrelay.inc.php',
    'templates/default/feed_atom0.3.tpl',
    'templates/default/feed_0.91.tpl'
);

/* A list of old or removed directories for 3.4.0 */
$dead_dirs_340 = array(
    $serendipity['serendipityPath'] . 'templates/b46/css',
    $serendipity['serendipityPath'] . 'templates/b5blog/UTF-8'
);

/* A list of Styx files, to be removed or renamed by 3.4.0 */
$dead_files_340 = array(
    'templates/b46/js/bootstrap.min.js',
    'templates/b46/js/bootstrap.min.js.map',
    'templates/b5blog/commentform.tpl',
    'templates/b5blog/comments_by_author.tpl',
    'templates/b5blog/content.tpl',
    'templates/b5blog/entries_archives.tpl',
    'templates/b5blog/entries_summary.tpl',
    'templates/b5blog/plugin_calendar.tpl',
    'templates/b5blog/plugin_categories.tpl',
    'templates/b5blog/plugin_commentsearch_searchresults.tpl',
    'templates/b5blog/plugin_contactform.tpl',
    'templates/b5blog/plugin_staticpage.tpl',
    'templates/b5blog/plugin_staticpage_searchresults.tpl',
    'templates/b5blog/preview_iframe.tpl',
    'templates/b5blog/trackbacks.tpl',
    'templates/b5blog/comments.tpl',
    'templates/b5blog/pcomments.tpl',
    'templates/b5blog/lang_de.inc.php',
    'templates/b5blog/lang_en.inc.php',
    'templates/bootstrap4/theme.js'
);

/* A list of Styx files, to be removed or renamed by 3.10.0 / 4.0.0 */
$dead_files_400 = array(
    'bundled-libs/Smarty/SMARTY_3.1_NOTES.txt',
    'bundled-libs/Smarty/COMPOSER_RELEASE_NOTES.txt',
    'bundled-libs/Smarty/error_reporting.ini',
    'bundled-libs/Smarty/INHERITANCE_RELEASE_NOTES.txt',
    'bundled-libs/Smarty/NEW_FEATURES.txt',
    'bundled-libs/Smarty/README',
    'bundled-libs/Smarty/README_SMARTY_CACHING_PURPOSES.txt',
    'bundled-libs/Smarty/SMARTY_2_BC_NOTES.txt',
    'bundled-libs/Smarty/SMARTY_3.0_BC_NOTES.txt',
    'bundled-libs/Smarty/libs/SmartyBC.class.php',
    'bundled-libs/Smarty/libs/sysplugins/smarty_internal_compile_include_php.php',
    'bundled-libs/Smarty/libs/sysplugins/smarty_internal_compile_private_php.php',
    'bundled-libs/Smarty/libs/sysplugins/smarty_internal_resource_registered.php',
    'include/admin/importers/bblog.inc.php',
    'include/admin/importers/bmachine.inc.php',
    'include/admin/importers/lifetype.inc.php',
    'include/admin/importers/nucleus.inc.php',
    'include/admin/importers/nuke.inc.php',
    'include/admin/importers/old_blogger.inc.php',
    'include/admin/importers/pivot.inc.php',
    'include/admin/importers/pmachine.inc.php',
    'include/admin/importers/sunlog.inc.php',
    'include/admin/importers/voodoopad.inc.php',
    'templates/2k11/oldie.css',
    'templates/next/oldie.css'
);

/* A list of old or removed directories for 3.10.0 / 4.0.0 */
$dead_dirs_400 = array(
    $serendipity['serendipityPath'] . 'bundled-libs/simplepie/SimplePie'
);

/* A list of Styx files, to be removed or renamed by 4.2.0 */
$dead_files_420 = array(
    'templates/styx/s.t.y.x.png',
    'templates/2k11/oldie.css',
    'templates/next/oldie.css'
);

/* A list of Styx files, to be removed or renamed by 4.4.0 */
$dead_files_440 = array(
    'templates/default/admin/guess_input.tpl'
);

/* A list of old or removed directories for 4.4.0 */
$dead_dirs_440 = array(
    $serendipity['serendipityPath'] . 'templates/b53/css',
    $serendipity['serendipityPath'] . 'templates/b53/js'
);

/* A list of Styx files, to be removed or renamed by 5.0.0 */
$dead_files_500 = array(
    'bundled-libs/Net/BUNDLE_NOTICE',
    'bundled-libs/Net/CheckIP2.php',
    'bundled-libs/Net/DNSBL.php',
    'bundled-libs/Net/Socket2.php',
    'lang/serendipity_lang_cs.inc.php',
    'templates/s9y_banner_small.png',
    'templates/_assets/ckebasic_plugin.js',
    'templates/_assets/wysiwyg-style.css',
    'templates/default/admin/doc/quicktip_cs.tpl',
    'templates/default/admin/wysiwyg_init.tpl'
);

/* A list of old or removed directories for 5.0.0 */
$dead_dirs_500 = array(
    $serendipity['serendipityPath'] . 'bundled-libs/Cache',
    $serendipity['serendipityPath'] . 'bundled-libs/Net/DNSBL',
    $serendipity['serendipityPath'] . 'bundled-libs/Net/Socket2',
    $serendipity['serendipityPath'] . 'lang/UTF-8',
    $serendipity['serendipityPath'] . 'plugins/serendipity_event_ckeditor',
    $serendipity['serendipityPath'] . 'plugins/serendipity_event_smartymarkup',
    $serendipity['serendipityPath'] . 'plugins/serendipity_event_spamblock_rbl',
    $serendipity['serendipityPath'] . 'plugins/serendipity_event_spamblock_surbl',
    $serendipity['serendipityPath'] . 'plugins/serendipity_plugin_feedburnersidebar',
    $serendipity['serendipityPath'] . 'templates/_assets/ckebasic',
    $serendipity['serendipityPath'] . 'templates/default/admin/doc/UTF-8'/*,
    $serendipity['serendipityPath'] . 'plugins/serendipity_event_todooooo/UTF-8',
    $serendipity['serendipityPath'] . 'plugins/serendipity_plugin_todooooo/UTF-8',
    $serendipity['serendipityPath'] . 'plugins/serendipity_plugin_todooooo/UTF-8'*/
);

/* A list of old or removed directories for 5.1.0 */
$dead_dirs_510 = array(
    $serendipity['serendipityPath'] . 'bundled-libs/XML',
    $serendipity['serendipityPath'] . 'plugins/serendipity_event_ljupdate',
    $serendipity['serendipityPath'] . 'plugins/serendipity_event_weblogping',
    $serendipity['serendipityPath'] . 'plugins/serendipity_event_xmlrpc'
);

/* A list of old or removed directories for 5.2.0 */
$dead_dirs_520 = array(
    $serendipity['serendipityPath'] . 'templates/default-php',
    $serendipity['serendipityPath'] . 'templates/default-xml'
);

/* A list of Styx files, to be removed or renamed by 5.2.0 */
$dead_files_520 = array(
    'include/template_api.inc.php',
    'templates/default/admin/serendipity_styx.js.php',
    'templates/default/admin/serendipity_styx.js.tpl',
    'templates/default/admin/media_galleryinsert.tpl',
    'templates/default/admin/img/activity.png',
    'templates/default/admin/js/progress-polyfill.min.js',
    'templates/default/admin/js/accessifyhtml5.js',
    'templates/default/admin/js/canvas-toBlob.js',
    'templates/default/admin/js/jquery.details.js',
    'templates/default/admin/js/jquery.sortable.js',
    'templates/default/admin/js/plugins.js',
    'templates/default/admin/js/jquery.magnific-popup.js',
    'templates/default/admin/js/jquery.autoscroll.js',
    'templates/default/admin/js/modernizr.min.js',
    'templates/default/admin/js/jquery.syncheight.js',
    'templates/default/admin/js/gruntipity.php',
    'templates/default/admin/js/jquery.tabs.js',
    'templates/default/admin/js/js.cookie.min.js'
);

/* Dependency PLUGIN API configurated cleanup since 5.0 for removed plugins
   which had been installed to avoid having to delete them manually from plugin list. */
$plugin_config_cleanup = array(
    'serendipity_event_ckeditor',
    'serendipity_event_smartymarkup',
    'serendipity_event_spamblock_rbl',
    'serendipity_event_spamblock_surbl',
    'serendipity_plugin_feedburnersidebar',
    'serendipity_event_ljupdate',
    'serendipity_event_weblogping',
    'serendipity_event_xmlrpc'
);

/**
 * Hidden cleanup for removed plugins that were installed
 *
 * Args:
 *      - Array of plugin names
 * Returns:
 *      - Void
 * @access private
 */
function recursive_config_iterator(iterable $plugins = array()) : void {
    if (null === $plugins) {
        return;
    }
    global $serendipity;

    foreach ($plugins AS $plugin) {
        serendipity_db_query("DELETE FROM {$serendipity['dbPrefix']}plugins
                               WHERE path = '". serendipity_db_escape_string($plugin) . "'");
    }
}

/**
 * Styx 5 recursive directory call to purge old UTF-8 directories in 'plugins' or 'templates'
 *
 * Args:
 *      - The directory base name to check underneath serendipityPath [valid are 'plugins', 'templates']
 *      - Negate core items to identify others [default = false]
 * Returns:
 *      - possible exception msg
 * @access private
 */
function recursive_UTF8dir_iterator(?string $startdir, bool $negate = false) : ?string {
    global $serendipity;

    if ($startdir === null || !in_array($startdir, ['plugins', 'templates'])) {
        return null;
    }
    $dir = $serendipity['serendipityPath'] . $startdir;

    if (null === $startdir || !str_ends_with($dir, $startdir)) {
        return trigger_error('<span class="msg_error">Wrong start directory: ' . $startdir . ' in recursive_UTF8dir_iterator() upgrade task function. Fix it, and re-run the upgrade OR get some help.</span>', E_USER_WARNING);
    }
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    ); // path, mode, flag

    if ($startdir == 'plugins') {
        // In case of _spamblock, avoid true return for spamblock_bee, etc w/ . DIRECTORY_SEPARATOR
        // Some of the old internal plugins don't even have have a UTF-8 directory since based on core lang files. But better check them included.
        $check = ['serendipity_event_bbcode', 'serendipity_event_changelog', 'serendipity_event_emoticate',
                 'serendipity_event_entryproperties', 'serendipity_event_mailer', 'serendipity_event_mlorphans',
                 'serendipity_event_modemaintain', 'serendipity_event_nl2br', 'serendipity_event_plugup',
                 'serendipity_event_s9ymarkup', 'serendipity_event_spamblock'. DIRECTORY_SEPARATOR, 'serendipity_event_spartacus',
                 'serendipity_event_xhtmlcleanup',
                 'serendipity_plugin_archives', 'serendipity_plugin_authors', 'serendipity_plugin_calendar',
                 'serendipity_plugin_categories', 'serendipity_plugin_comments', 'serendipity_plugin_entrylinks',
                 'serendipity_plugin_eventwrapper', 'serendipity_plugin_history', 'serendipity_plugin_html_nugget',
                 'serendipity_plugin_plug', 'serendipity_plugin_quicksearch', 'serendipity_plugin_recententries',
                 'serendipity_plugin_remoterss', 'serendipity_plugin_superuser', 'serendipity_plugin_syndication'];
    }
    if ($startdir == 'templates') {
        // For case of styx theme, avoid true return for all others if serendipity root dir is *styx* w/ . DIRECTORY_SEPARATOR
        // Some of the core themes don't even have have a UTF-8 directory since based on engine themes lang files. But better check them included.
        $check = ['2k11', 'b5blog', 'b46', 'b53', 'boot', 'bootstrap4', 'clean-blog', 'default', 'dude', 'next', 'psg', 'pure', 'skeleton', 'sliver', 'styx'. DIRECTORY_SEPARATOR, 'timeline'];
    }

    // SplFileInfo(object)
    foreach($files AS $path) {
        // Negate the $negate to fetch the opposite. The last two checks are to prevent other true matching subdirectories, i.e. 2k11/js or default/admin/docs/UTF-8
        if ($path->isDir() && !($negate) === serendipity_contains((string) $path, $check) && str_ends_with((string) $path, 'UTF-8') && !str_contains((string) $path, 'default' . DIRECTORY_SEPARATOR . 'admin')) {
            serendipity_removeDeadFiles_SPL((string) $path);
            if (is_dir((string) $path)) @rmdir((string) $path);
        }
    }

    return null;
}

/**
 * Recursively deletes files with a given name from a starting directory.
 *
 * Args:
 *      - $startDir Directory string to start searching from
 *      - $filename File name string to delete
 * Returns:
 *      - void
 * @access private
 */
function recursive_file_delete_iterator(string $startDir, string $filename) : void
{
    global $serendipity;

    if (!is_dir($serendipity['serendipityPath'] . $startDir) || empty($startDir) || $startDir == '/' || str_starts_with($startDir, '.') || empty($filename)) {
        return;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($startDir, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator AS $fileInfo) {
        if ($fileInfo->isFile() && $fileInfo->getFilename() === $filename) {
            @unlink($fileInfo->getPathname());
        }
    }
}

/**
 * recursive directory call to purge files and directories
 *
 * Args:
 *      - array $dir directories
 * Returns:
 *      - void
 * @access private
 */
function recursive_directory_iterator(iterable $dir = array()) : void {
    if (null === $dir) {
        return;
    }
    foreach($dir AS $path) {
        serendipity_removeDeadFiles_SPL($path);
        if (is_dir($path)) @rmdir($path);
    }
}

/**
 * Recursive local plugins purging DB call that have been removed physically
 *
 * Args:
 *      - $locals directories array
 * Returns:
 *      - void
 * @access private
 */
function recursive_local_iterator(iterable $locals = array()) : void {
    if (null === $locals) {
        return;
    }
    global $serendipity;

    foreach($locals AS $local) {
        serendipity_db_query("DELETE FROM {$serendipity['dbPrefix']}pluginlist
                               WHERE class_name = '". serendipity_db_escape_string($local) . "'
                                 AND pluginlocation = 'local'");
    }
}

/**
 * Set/change config variables; Fix pluginlist for upgrade cases.
 *
 * Args:
 *      - conditional string to fix specific tasks
 * Returns:
 *      - boolean
 * @access private
 */
function serendipity_fixPlugins(string $case) : bool {
    global $serendipity;

    switch($case) {
        case 'wrong_upgrade_version':
            // ZARATHUSTRA - Temporary Repair Service for wrong set (local) pluginlocation upgrade_version - keep for future repairs
            $rows = serendipity_db_query("SELECT a.class_name, a.version, a.upgrade_version, b.upgrade_version AS new_version, a.plugintype, a.pluginlocation
                                            FROM {$serendipity['dbPrefix']}pluginlist a
                                       LEFT JOIN {$serendipity['dbPrefix']}pluginlist b
                                              ON a.pluginlocation = 'local' AND b.pluginlocation = 'Spartacus' AND a.upgrade_version < b.upgrade_version
                                           WHERE a.class_name = b.class_name");
            if (is_array($rows)) {
                foreach($rows AS $row) {
                    serendipity_db_query("UPDATE {$serendipity['dbPrefix']}pluginlist
                                             SET upgrade_version = '" . serendipity_db_escape_string($row['new_version']) . "'
                                           WHERE class_name = '". serendipity_db_escape_string($row['class_name']) . "'
                                             AND pluginlocation = 'local'");
                }
                unset($rows);
            }
            // second case where remote plugins do not have a upgrade_version and the version is the latest Spartacus version
            $rows = serendipity_db_query("SELECT a.class_name, a.version, a.upgrade_version, b.version AS new_version, a.plugintype, a.pluginlocation
                                            FROM {$serendipity['dbPrefix']}pluginlist a
                                       LEFT JOIN {$serendipity['dbPrefix']}pluginlist b
                                              ON a.pluginlocation = 'local' AND b.pluginlocation = 'Spartacus' AND
                                                (b.upgrade_version IS NULL OR b.upgrade_version = '') AND a.upgrade_version < b.version
                                           WHERE a.class_name = b.class_name");
            if (is_array($rows)) {
                foreach($rows AS $row) {
                    serendipity_db_query("UPDATE {$serendipity['dbPrefix']}pluginlist
                                             SET upgrade_version = '" . serendipity_db_escape_string($row['new_version']) . "'
                                           WHERE class_name = '". serendipity_db_escape_string($row['class_name']) . "'
                                             AND pluginlocation = 'local'");
                }
                unset($rows);
            }
            return true;
            break;

        case 'change_backend_name':
            if ($serendipity['template_backend'] == '2styx') {
                global $dead_dirs_300;

                serendipity_db_query("UPDATE {$serendipity['dbPrefix']}config
                                         SET value = 'styx'
                                       WHERE name = 'template_backend'
                                         AND value = '2styx'");
                recursive_directory_iterator($dead_dirs_300);
            }
            return true;
            break;

        case 'spartacus_custom_reset':
            serendipity_db_query("UPDATE {$serendipity['dbPrefix']}config
                                     SET value = ''
                                   WHERE name LIKE '%custommirror'
                                     AND value = 'https://raw.githubusercontent.com/ophian/additional_plugins/master/'");
            return true;
            break;

        // Styx 2.4 moved some core plugins to the additional_plugins Spartacus repository. This checks for a proper upgrade version. It will also fix some older issues with moved plugins.
        // To catch em all, a plugin list sync should already have run before !!
        case 'moved_to_spartacus':
            $rows = serendipity_db_query("SELECT a.class_name, a.version, a.upgrade_version, b.version AS new_version, a.plugintype, a.pluginlocation
                                            FROM {$serendipity['dbPrefix']}pluginlist a
                                       LEFT JOIN {$serendipity['dbPrefix']}pluginlist b
                                              ON (a.pluginlocation = 'local' AND a.upgrade_version != '' AND b.pluginlocation = 'Spartacus' AND b.upgrade_version = '')
                                           WHERE a.class_name = b.class_name AND a.upgrade_version < b.version");
            if (!is_array($rows)) {
                return false;
            }

            foreach($rows AS $row) {
                serendipity_db_query("UPDATE {$serendipity['dbPrefix']}pluginlist
                                         SET upgrade_version = '" . serendipity_db_escape_string($row['new_version']) . "'
                                       WHERE class_name = '". serendipity_db_escape_string($row['class_name']) . "'
                                         AND pluginlocation = 'local'");
            }
            unset($rows);
            return true;
            break;

        case 'cleanup_default_widgets':
            serendipity_db_query("DELETE FROM {$serendipity['dbPrefix']}config WHERE name = 'default_widgets'");
            return true;
            break;

        // Styx 5.2 simplifies modal vs embedding
        case 'cleanup_enableBackendPopup':
            serendipity_db_query("DELETE FROM {$serendipity['dbPrefix']}config WHERE name = 'enablePopup'"); // some old occurence of frontend popup behaviour w/o real option
            serendipity_db_query("DELETE FROM {$serendipity['dbPrefix']}config WHERE name = 'enableBackendPopup'");
            return true;
            break;
    }
}

/**
 * Create an UNIQUE INDEX to avoid duplicates
 *
 * Args:
 *      -
 * Returns:
 *      - silenced
 * @access private
 */
function update_table_authorgroups() : string|bool {
    global $serendipity;

    return serendipity_db_query("CREATE UNIQUE INDEX authorgroup_idx ON {$serendipity['dbPrefix']}authorgroups (groupid, authorid)", single: true, expectError: true); // table is known to fail when unique key is a duplicate on error resumes for example
}


/**
 * DELETEs a plugin name value in the database by name
 *
 * Args:
 *      - $name string
 * Returns:
 *      - void
 * @access private
 */
function serendipity_killPlugin(string $name) : void {
    global $serendipity;

    serendipity_db_query("DELETE FROM {$serendipity['dbPrefix']}plugins WHERE name LIKE '" . serendipity_db_escape_string($name) . "%'");
    // also purge all plugin configuration options placed into the config table
    serendipity_db_query("DELETE FROM {$serendipity['dbPrefix']}config WHERE name LIKE '" . serendipity_db_escape_string($name) . "%'");
}

/**
 * Nukes old 'sysinfo_ticker' hash message items from database set by Styx 4.3.0 for refactored Styx 4.3.1
 *
 * Args:
 *      -
 * Returns:
 *      - void
 * @access private
 */
function serendipity_nuke_okey_sys_tick_items() : void {
    global $serendipity;

    // delete the overview.inc set 'sysinfo_ticker' hash message item from database that is not of current length with 4.3.1
    @serendipity_db_query("DELETE FROM {$serendipity['dbPrefix']}options WHERE name = 'sysinfo_ticker' AND okey LIKE 'l_sysinfo_%' AND length(okey) != 42"); // current length of 4.3.1
}

/**
 * Empty a given directory recursively using the Standard PHP Library (SPL) iterator
 * Use as full purge by serendipity_removeDeadFiles_SPL(/path/to/dir)
 * Or strict by serendipity_removeDeadFiles_SPL('/path/to/dir', $filelist, $directorylist, true)
 *
 * Args:
 *      - $dir directory
 *      - $deadfiles dead files list
 *      - $purgedir dead directories list
 *      - $list_only run list only else recursive default
 * Returns:
 *      - void
 * @access private
 */
function serendipity_removeDeadFiles_SPL(?string $dir = null, string|iterable|null $deadfiles = null, string|iterable|null $purgedir = null, bool $list_only = false) : void {
    if (!is_dir($dir)) {
        return;
    }
    try {
        $_dir = new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS);
    } catch (\Throwable $t) {
        return;
    }

    // Check (possible future) Traversable objects to materialize to Array types
    if ($deadfiles instanceof Traversable) {
        $deadfiles = iterator_to_array($deadfiles, false);
    }
    if ($purgedir instanceof Traversable) {
        $purgedir = iterator_to_array($purgedir, false);
    }

    $debugSPL = false; // DEV debug only
    $iterator = new RecursiveIteratorIterator($_dir, RecursiveIteratorIterator::CHILD_FIRST, RecursiveIteratorIterator::CATCH_GET_CHILD); // path, mode, flag
    $search   = array("\\", '//');
    $replace  = array('/');

    foreach($iterator AS $file) {
        $thisfile = str_replace($search, $replace, $file->__toString());
        if ($file->isFile()) {
            if (is_array($deadfiles) && !empty($deadfiles)) {
                foreach($deadfiles AS $deadfile) {
                    if ($debugSPL) {
                        if (basename($deadfile) == basename($thisfile)) echo 'LIST FILE: ' . $dir . '/' . $deadfile . ' == ' . $thisfile . ' && basename(file) == ' . basename($thisfile) . "<br>\n";
                    }
                    if ($dir . '/' . $deadfile === $thisfile) {
                        if ($debugSPL) {
                            echo '<b>LIST & REMOVE FILE</b>: ' . basename($deadfile) . ' == <b>REAL FILE</b>: ' . basename($thisfile) . '<br><u>Remove</u>: ' . $thisfile . "<br>\n";
                        }
                        @unlink($thisfile);
                        continue;
                    }
                }
            } else {
                // this is original file purge
                if ($debugSPL) {
                    echo '<b>FULL PURGE EACH FILE</b>: ' . $thisfile . "<br>\n";
                }
                @unlink($thisfile);
            }
        } else {
            if (is_array($purgedir) && !empty($purgedir) ) {
                foreach($purgedir AS $pdir) {
                    if (basename($thisfile) == $pdir) {
                        if ($debugSPL) {
                            echo '<b><u>LIST & REMOVE EMPTY DIRECTORY</u></b>: ' . $thisfile . "<br><br>\n";
                        }
                        @rmdir($thisfile);
                        continue;
                    }
                }
            }
            // this is original directory purge
            if (!$list_only) {
                if ($debugSPL) {
                    echo '<b><u>FULL PURGE DIRECTORY</u></b>: ' . $thisfile . "<br>\n";
                }
                @rmdir($thisfile);
            }
        }
    }
}

/**
 * Remove and cleanup empty directories using the Standard PHP Library (SPL) iterator
 * Use as a standard upgrade task on every release!
 *
 * Args:
 *      - $path parent directory
 * Returns:
 *      - True OR NULL
 * @access private
 */
function serendipity_cleanUpDirectories_SPL(?string $path = null) : ?true {
    if (!is_dir($path)) {
        return null;
    }
    try {
        $files = array();
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                    $path,
                    RecursiveDirectoryIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $fileinfo) {
            if (!$fileinfo->isDir()) {
                continue;
            }

            $children = new FilesystemIterator(
                $fileinfo->getRealPath(),
                FilesystemIterator::SKIP_DOTS
            );

            if (iterator_count($children) === 0) {
                #DEBUG#echo $fileinfo->getRealPath()."\n<br>";
                @rmdir($fileinfo->getRealPath());
            }
        }
        return true;
    } catch (\Throwable $t) {
        return null;
    }
}

/**
 * Remove and cleanup old compiled Smarty2 files using the Standard PHP Library (SPL) iterator
 * Use as an upgrade task probably only once!
 *
 * Args:
 *      - $path parent directory string
 * Returns:
 *      - void
 * @access private
 */
function serendipity_cleanUpOldCompilerFiles_SPL(?string $path = null) : void {
    if (!is_dir($path)) {
        return;
    }
    foreach(new DirectoryIterator($path) AS $iterator) {
        if ($iterator->isDot() || $iterator->isDir() || $iterator->getFilename()[0] === '.' ||
                (false === stripos($iterator->getFilename(), '.tpl.php') &&
                    (strlen($iterator->getFilename()) !== 9 && !empty($iterator->getExtension()) || false !== stripos($iterator->getFilename(), 'cache_'))
                )
            ) continue;
            // removes wrtFWSSdg and name^%%4A^4AD^4AD14682%%content.tpl.php example files only
        #echo  $path . '/' . $iterator->getFilename() . "<br>\n";
        @unlink($path. '/' . $iterator->getFilename());
    }
    return;
}

/**
 * Select and rename old plugin (class) name values in the database by name
 * due to plugin naming convention (serendipity_plugin_* and serendipity_event_*)
 * and now being filed and removed into '/plugins' with 2.0
 *
 * Args:
 *      -
 * Returns:
 *      - void
 * @access private
 */
function serendipity_upgrader_rename_plugins() : void {
    global $serendipity;

    $plugs = serendipity_db_query("SELECT name FROM {$serendipity['dbPrefix']}plugins WHERE name LIKE '@%' OR name LIKE 'serendipity_html_nugget_plugin%'");

    if (is_array($plugs)) {
        foreach($plugs AS $plugin) {
            $origname = $plugin['name'];
            $plugin['name'] = str_replace('@', '', $plugin['name']);
            $plugin['name'] = preg_replace('@serendipity_([^_]+)_plugin@i', 'serendipity_plugin_\1', $plugin['name']); // force old (core) plugins to plugin naming convention with 2.0+
            $plugin['name'] = str_replace('serendipity_html_nugget_plugin', 'serendipity_plugin_html_nugget', $plugin['name']); // ditto force renaming of old nugget plugin name explicitly
#            $plugin['name'] = str_replace('serendipity_plugin_topreferers', 'serendipity_plugin_topreferrers', $plugin['name']); // ditto old plugin now lives as topreferrers plugin
            $pluginparts = explode(':', $plugin['name']);

            #echo "<!-- " . htmlspecialchars($origname) . " &gt;&gt; " . htmlspecialchars($plugin['name']) . "-->\n";
            serendipity_db_query("UPDATE {$serendipity['dbPrefix']}plugins SET name = '" . serendipity_db_escape_string($plugin['name']) . "', path = '" . serendipity_db_escape_string($pluginparts[0]) . "' WHERE name = '" . serendipity_db_escape_string($origname) . "'");
        }
    }

    $configs = serendipity_db_query("SELECT * FROM {$serendipity['dbPrefix']}config WHERE name LIKE '@%' OR name LIKE 'serendipity_html_nugget_plugin%'");

    if (is_array($configs)) {
        foreach($configs AS $config) {
            $origname = $config['name'];
            $config['name'] = str_replace('@', '', $config['name']);
            $config['name'] = preg_replace('@serendipity_([^_]+)_plugin@i', 'serendipity_plugin_\1', $config['name']);
            $config['name'] = str_replace('serendipity_html_nugget_plugin', 'serendipity_plugin_html_nugget', $config['name']);
            #$configparts = explode(':', $config['name']);

            #echo "<!--[C] " . htmlspecialchars($origname) . " &gt;&gt; " . htmlspecialchars($config['name']) . "-->\n";
            serendipity_db_query("UPDATE {$serendipity['dbPrefix']}config SET name = '" . serendipity_db_escape_string($config['name']) . "' WHERE name = '" . serendipity_db_escape_string($origname) . "'");
        }
    }
}

/**
 * Select and rewrite the syndication plugin feed icon path value in the database with 2.0+
 *
 * Args:
 *      -
 * Returns:
 *      - void
 * @access private
 */
function serendipity_upgrader_rewriteFeedIcon() : void {
    global $serendipity;

    $path = serendipity_db_query("SELECT value FROM {$serendipity['dbPrefix']}config WHERE name LIKE '%serendipity_plugin_syndication%big_img'", true);
    if (is_array($path)) {
        $path = $path[0];
    }
    $path = preg_replace('#' . $serendipity['serendipityHTTPPath'] . 'templates/[^/]*/#', '', $path);
    serendipity_db_query("UPDATE {$serendipity['dbPrefix']}config SET value = '" . serendipity_db_escape_string($path) . "' WHERE name LIKE '%serendipity_plugin_syndication%big_img'");
}

/**
 * Select and rewrite syndication plugin feed config value names in the database with 2.0+
 *
 * Args:
 *      -
 * Returns:
 *      - void
 * @access private
 */
function serendipity_upgrader_move_syndication_config() : void {
    global $serendipity;

    $optionsToPort = array( 'bannerURL'             => 'feedBannerURL',
                            'fullfeed'              => 'feedFull',
                            'bannerWidth'           => 'feedBannerWidth',
                            'bannerHeight'          => 'feedBannerHeight',
                            'show_mail'             => 'feedShowMail',
                            'field_managingEditor'  => 'feedManagingEditor',
                            'field_webMaster'       => 'feedWebmaster',
                            'field_ttl'             => 'feedTtl',
                            'field_pubDate'         => 'feedPubDate'
                    );
    foreach($optionsToPort AS $oldPluginOption => $newGeneralOption) {
        $value = serendipity_db_query("SELECT value FROM {$serendipity['dbPrefix']}config WHERE name LIKE 'serendipity_plugin_syndication%{$oldPluginOption}'", true);
        if (is_array($value)) {
            serendipity_db_query("INSERT INTO {$serendipity['dbPrefix']}config (name, value) VALUES ('$newGeneralOption', '". serendipity_db_escape_string($value[0]) ."')");
        }
        serendipity_db_query("DELETE FROM {$serendipity['dbPrefix']}config WHERE name LIKE 'serendipity_plugin_syndication%{$oldPluginOption}'");
    }

    $fbid = serendipity_db_query("SELECT value FROM {$serendipity['dbPrefix']}config WHERE name LIKE 'serendipity_plugin_syndication%fb_id'", true);
    $show_feedburner = serendipity_db_query("SELECT value FROM {$serendipity['dbPrefix']}config WHERE name LIKE 'serendipity_plugin_syndication%show_feedburner'");
    if ($show_feedburner == 'force') {
        if (!empty($fbid[0])) {
            $fburl = 'https://feeds.feedburner.com/' . $fbid[0];
            serendipity_db_query("INSERT INTO {$serendipity['dbPrefix']}config (name, value) VALUES ('feedCustom', '" . serendipity_db_escape_string($fburl) ."')");
        }
    }
    serendipity_db_query("DELETE FROM {$serendipity['dbPrefix']}config WHERE name LIKE 'serendipity_plugin_syndication%show_feedburner'");
}

/**
 * Purge files in the template_cache directory per Upgrade task to allow fetching new preview images.
 *       OR delete single theme previews per Maintenance Theme Clearance Spot request
 *
 * Args:
 *      - All themes is true, else array of themes, else default false
 * Returns:
 *      - boolean
 * @access private
 */
function serendipity_purgeTemplatesCache(bool|iterable $themes = false) : bool {
    global $serendipity;

    $path = $serendipity["serendipityPath"] . PATH_SMARTY_COMPILE . '/template_cache';
    if ($themes === true) {
        // check Styx 3.0 current first items - the jpg file is there, all others are 3.0 dev + only
        if (file_exists($path . '/1024px.jpg') && !file_exists($path . '/1024px_preview.png') && !file_exists($path . '/1024px.webp') && !file_exists($path . '/1024px_preview.webp')) {
            serendipity_removeDeadFiles_SPL($path); // returns void
            return true;
        }
    } else {
        $files = @scandir($path);
        if (is_array($themes) && !empty($themes)) {
            foreach ($themes AS $theme) {
                $themename = basename($theme);
                if (is_array($files) && in_array($themename . '.jpg', $files)) {
                    @unlink($path . '/' . $themename); // possible old empty occurrences which were placed when no valid image was available
                    @unlink($path . '/' . $themename . '.jpg'); // the fullsize
                    @unlink($path . '/' . $themename . '.webp'); // the fullsize variation
                    @unlink($path . '/' . $themename . '_preview.png'); // the preview
                    @unlink($path . '/' . $themename . '_preview.webp'); // the preview variation
                }
            }
            return true;
        }
    }
    return false;
}

/**
 * Rename a Serendipity global variable
 *
 * Args:
 *      - The old name to search for
 *      - The new name to SET to
 *      - The authorid as optional strict parameter search
 * Returns:
 *      - void
 * @access private
 */
function serendipity_renameConfigVar(string $old = '', string $new = '', ?int $authorid = null) : void {
    global $serendipity;

    if (!is_null($authorid)) {
        serendipity_db_query("UPDATE {$serendipity['dbPrefix']}config
                                 SET name     = '$new'
                               WHERE name     = '$old'
                                 AND authorid = '$authorid'");
    } else {
        serendipity_db_query("UPDATE {$serendipity['dbPrefix']}config
                                 SET name     = '$new'
                               WHERE name     = '$old'");
    }
}

/**
 * Delete old config Plugin Variables that have completely been removed.
 *
 * Args:
 *      - config variable string
 * Returns:
 *      - void
 * @access private
 */
function serendipity_cleanupConfigVars(string $name = '') : void {
    global $serendipity;

    serendipity_db_query("DELETE FROM {$serendipity['dbPrefix']}config WHERE name = '" . serendipity_db_escape_string($name) . "'");
}
