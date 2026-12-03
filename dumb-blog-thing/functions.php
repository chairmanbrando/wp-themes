<?php

define('CHILD_URL', get_stylesheet_directory_uri());
define('CHILD_DIR', get_stylesheet_directory());

// ----- @functions --------------------------------------------------------- //

// Add a callback to multiple hooks at once.
function add_filters($names, $callback, $priority = 10, $args = 1) {
    $names = (! is_array($names)) ? [$names] : $names;

    foreach ($names as $name) {
        add_filter($name, $callback, $priority, $args);
    }
}

function add_actions($names, $callback, $priority = 10, $args = 1) {
    $names = (! is_array($names)) ? [$names] : $names;

    foreach ($names as $name) {
        add_action($name, $callback, $priority, $args);
    }
}

// Given a font value like `gfont:Merriweather, serif`, prints the Google Fonts
// stylesheet for that family in regular, bold, and italic, then returns the
// value as usable CSS: `'Merriweather', serif`. Others are returned untouched.
function google_font_family($value) {
    static $loaded = [];

    if (strpos($value, 'gfont:') !== 0) return $value;

    $parts  = array_map('trim', explode(',', substr($value, 6), 2));
    $family = $parts[0];

    if (! $loaded) {
        echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
        echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    }

    if (! in_array($family, $loaded)) {
        $query = str_replace(' ', '+', $family) . ':ital,wght@0,400;0,700;1,400;1,700';
        printf('<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=%s&display=swap">', esc_attr($query));
        $loaded[] = $family;
    }

    return isset($parts[1]) ? "'{$family}', {$parts[1]}" : "'{$family}'";
}

// Copy-pasted from the parent to preemptively override this function so I can
// update it to include the post's modified date. Such is how it goes when
// there's no hooks to use!
function twenty_twenty_one_posted_on() {
    $times = sprintf(
        '<time class="entry-date published" datetime="%1$s">%2$s</time>',
        esc_attr(get_the_date(DATE_W3C)),
        esc_html(get_the_date())
    );

    $modis = sprintf(
        '<time class="entry-date updated" datetime="%1$s">%2$s</time>',
        esc_attr(get_the_modified_date(DATE_W3C)),
        esc_html(get_the_modified_date())
    );

    echo '<span class="posted-on">';
    printf(esc_html__('Published %s', 'twentytwentyone'), $times);

    if (has_tag('updated')) {
        echo '<br>' . sprintf(esc_html__('Updated %s', 'twentytwentyone'), $modis);
    }

    echo '</span>';
}

// ----- @setup ------------------------------------------------------------- //

// Replace dumb shit in the admin bar with links to your posts and pages.
add_action('admin_bar_menu', function ($bar) {
    $bar->remove_node('wp-logo');
    $bar->remove_node('themes');
    $bar->remove_node('widgets');

    $bar->add_node([
        'id'     => 'site-pages',
        'parent' => 'site-name',
        'title'  => 'Pages',
        'href'   => admin_url('edit.php?post_type=page')
    ]);

    $bar->add_node([
        'id'     => 'site-posts',
        'parent' => 'site-name',
        'title'  => 'Posts',
        'href'   => admin_url('edit.php')
    ]);

    $bar->add_node([
        'id'     => 'theme-settings',
        'parent' => 'site-name',
        'title'  => 'Theme Settings',
        'href'   => admin_url('themes.php?page=theme-shit')
    ]);
}, 99);

// Add the current date to the admin bar. It just looks nice.
add_action('admin_bar_menu', function ($bar) {
    $bar->add_menu([
        'id'     => 'adminbar-date',
        'parent' => 'top-secondary',
        'group'  => null,
        'title'  => date('M j, Y', time() + HOUR_IN_SECONDS * get_option('gmt_offset')),
        'href'   => 'https://www.time.gov/',
        'meta'   => ['target' => '_blank']
    ]);
}, 5);

add_action('admin_enqueue_scripts', function () {
    wp_enqueue_style('admin', CHILD_URL . '/css/admin.css', [], filemtime(CHILD_DIR . '/css/admin.css'));
}, 99);

// add_action('admin_init', function () {});

add_action('after_setup_theme', function () {
    if (is_admin()) {
        add_action('enqueue_block_assets', function () {
            wp_enqueue_style('editor', CHILD_URL . '/css/editor.css', [], filemtime(CHILD_DIR . '/css/editor.css'));
        });
    }
});

// Enqueue assets. One day I'll use GSAP for something...
add_action('wp_enqueue_scripts', function () {
    // wp_enqueue_script('gsapc', 'https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js', [], '3.12.5', true);
    // wp_enqueue_script('gsaps', 'https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js', ['gsapc'], '3.12.5', true);

    wp_enqueue_style('child', CHILD_URL . '/css/main.css', [], filemtime(CHILD_DIR . '/css/main.css'));
    wp_enqueue_script('child', CHILD_URL . '/script.js', ['jquery'], filemtime(CHILD_DIR . '/script.js'));

    if ($fgMain = get_field('main_color', 'option')) {
        printf('<style>body { --fgMain: %s }</style>', $fgMain);
    }

    if ($fontHead = get_field('font_heading', 'option')) {
        printf('<style>body { --fontHead: %s }</style>', google_font_family($fontHead));
    }

    if ($fontBody = get_field('font_body', 'option')) {
        printf('<style>body { --fontBody: %s }</style>', google_font_family($fontBody));
    }

    if ($fontCode = get_field('font_code', 'option')) {
        printf('<style>body { --fontCode: %s }</style>', google_font_family($fontCode));
    }

    if ($fontSize = get_field('font_size', 'option')) {
        printf('<style>body { --fontSize: %spx }</style>', $fontSize);
    }

    if ($fontSizeCode = get_field('font_size_code', 'option')) {
        printf('<style>body { --fontSizeCode: %spx }</style>', $fontSizeCode);
    }

    if ($lineHt = get_field('line_height', 'option')) {
        printf('<style>body { --lineHeight: %s }</style>', $lineHt);
    }

    if ($letSpa = get_field('letter_spacing', 'option')) {
        printf('<style>body { --letterSpacing: %s }</style>', $letSpa);
    }
}, 99);

// Put every stylesheet but ours into one `base` cascade layer. Unlayered rules
// beat layered ones regardless of specificity, so main.css wins without IDs or
// `!important`. Sharing one layer keeps how the others fight among themselves.
add_filter('style_loader_tag', function ($tag, $handle, $href, $media) {
    if (is_admin() || $handle === 'child')    return $tag;
    if (strpos($tag, 'stylesheet') === false) return $tag;

    $href  = esc_url_raw(html_entity_decode($href));
    $media = ($media && $media !== 'all') ? " {$media}" : '';

    return sprintf("<style id=\"%s-css\">@import url(\"%s\") layer(base)%s;</style>\n", esc_attr($handle), $href, $media);
}, 10, 4);

// Inline styles attached to those handles need the same treatment.
add_actions(['wp_print_styles', 'wp_print_footer_scripts'], function () {
    if (is_admin()) return;

    foreach (wp_styles()->registered as $handle => $style) {
        if ($handle === 'child' || empty($style->extra['after'])) continue;

        // Strip any earlier wrapping so late additions end up inside too.
        $after = array_values(array_diff($style->extra['after'], ['@layer base {', '}']));
        $style->extra['after'] = array_merge(['@layer base {'], $after, ['}']);
    }
}, 1, 0);

// Removes most emoji-related things.
remove_action('wp_head',             'print_emoji_detection_script', 7);
remove_action('admin_print_scripts', 'print_emoji_detection_script');
remove_action('embed_head',          'print_emoji_detection_script');
remove_action('wp_print_styles',     'print_emoji_styles');
remove_action('admin_print_styles',  'print_emoji_styles');
remove_filter('the_content_feed',    'wp_staticize_emoji');
remove_filter('comment_text_rss',    'wp_staticize_emoji');
remove_filter('wp_mail',             'wp_staticize_emoji_for_email');

// Removes emojis from the classic editor.
add_filter('tiny_mce_plugins', function ($plugins) {
    return (is_array($plugins)) ? array_diff($plugins, ['wpemoji']) : [];
});

// Disables emoji prefetch requests.
add_filter('wp_resource_hints', function ($hints, $relation_type) {
    if ($relation_type === 'dns-prefetch') {
        return array_diff($hints, preg_grep('/emoji/', $hints));
    }

    return $hints;
}, 10, 2);

// ----- @hooks ------------------------------------------------------------- //

add_action('acf/render_field/type=url', function ($field) {
    $style = 'position: absolute; right: 0.7em; top: 50%; translate: 0 -50%';

    if ($field['value']) {
        printf('<a href="%s" target="_blank" style="%s">Revisit</a>', $field['value'], $style);
    }
});

// Put some words into the otherwise empty comment textarea.
add_filter('comment_form_field_comment', function ($field) {
    $placeholder = __('Add a comment here if you must.');
    $placeholder = sprintf('placeholder="%s"', $placeholder);

    return str_replace('<textarea', "<textarea {$placeholder}", $field);
});

// Body massage? No, probably just classes.
add_filter('body_class', function ($classes) {
    if (get_field('unified_nav', 'option')) {
        $classes[] = 'unified-nav';
    }

    return $classes;
});

// Add announcement bar if it has content.
add_action('get_template_part', function ($slug) {
    if ($slug !== 'template-parts/header/site-header') return;

    if ($text = get_field('announcement', 'option')) {
        if ($url = get_field('announcement_url', 'option')) {
            $text .= sprintf(' <a href="%s">🛈</a>', $url);
        }

        printf('<div id="announcement">%s</div>', __($text));
    }
});

// Unlink the site title. The branding part is loaded right before the nav part,
// so the title already exists when this inline script runs mid-parse. Is this
// dumb? Yes. Overriding the template parts is the obvious solution. Do I care,
// though? Nope.
add_action('get_template_part', function ($slug) {
    if ($slug !== 'template-parts/header/site-nav') return;

    echo "<script>document.querySelectorAll('.site-title a').forEach(a => a.replaceWith(...a.childNodes));</script>";
});

// I'm too lazy to the use "more" tag even though I should. This filter cuts the
// excerpts down to their first paragraph -- however long or short it may be.
add_filter('get_the_excerpt', function ($excerpt, $post) {
    if ($post->post_excerpt) return $excerpt;

    // Grab the "continue" link generated before we attached to this hook.
    preg_match('#<a.+a>$#', $excerpt, $matches);
    $continue = str_replace('Continue', 'Keep on', $matches[0]);
    $continue = str_replace('reading', 'readin\' on', $continue);
    $continue = str_replace('</a>', '&xrarr;</a>', $continue);

    // Cut the first paragraph out of the post content.
    preg_match('#<!-- wp:paragraph -->[\s\S]+?<!-- /wp:paragraph -->#', $post->post_content, $matches);
    $excerpt = preg_replace('#<!-- /?wp:paragraph -->#', '', $matches[0]);
    $excerpt = str_replace(' -- ', ' ⸺ ', $excerpt);
    $excerpt = wp_strip_all_tags($excerpt);

    return trim($excerpt) . "<p>{$continue}</p>";
}, 99, 2);

// Do we need a shortcode or two? Perhaps.
add_action('init', function () {
    // Given, e.g. `[keys Cmd-Shift-P]`, returns `⌘ Cmd`+`Shift`+`P`.
    add_shortcode('keys', function ($atts) {
        $keys = explode('-', $atts[0]);
        $out  = '';

        foreach ($keys as $key) {
            switch (strtolower($key)) {
                case 'alt' :
                    $out .= '<kbd>⎇&hairsp;Alt</kbd>+';
                    break;
                case 'cmd' :
                case 'command' :
                    $out .= '<kbd>⌘&hairsp;Cmd</kbd>+';
                    break;
                case 'ctrl' :
                case 'control' :
                    $out .= '<kbd>⌃&hairsp;Ctrl</kbd>+';
                    break;
                case 'del' :
                case 'delete' :
                    $out .= '<kbd>⌫&hairsp;Del</kbd>+';
                    break;
                case 'opt' :
                case 'option' :
                    $out .= '<kbd>⌥&hairsp;Opt</kbd>+';
                    break;
                case 'shift' :
                    $out .= '<kbd>⇧&hairsp;Shift</kbd>+';
                    break;
                case 'win' :
                case 'windows' :
                    $out .= '<kbd>⊞&hairsp;Win</kbd>+';
                    break;
                default :
                    $out .= sprintf('<kbd>%s</kbd>+', $key);
            }
        }

        return rtrim($out, '+');
    });

    // Güts will `&amp;` HTML entities.
    add_shortcode('nbsp', function () {
        return '&nbsp;';
    });

    // Güts will `&amp;` HTML entities.
    add_shortcode('shy', function () {
        return '&shy;';
    });

    // Converts `[win i]` to `⊞ Win`+`i`. @deprecated Use `[keys Win-I]` instead.
    add_shortcode('win', function ($atts) {
        return sprintf('<kbd>⊞&hairsp;Win</kbd>+<kbd>%s</kbd>', $atts[0]);
    });
});

// Why can you only nest under published pages without code intervention?!
add_filters([
    'page_attributes_dropdown_pages_args',
    'quick_edit_dropdown_pages_args',
    'rest_page_query'
], function ($args) {
    return array_merge($args, ['post_status' => ['publish', 'draft', 'private']]);
});

// Move drafts to the top of your post list. Private stuff will come next.
add_filter('posts_orderby', function ($orderby) {
    if (! is_admin())                       return $orderby;
    if ($GLOBALS['pagenow'] !== 'edit.php') return $orderby;

    return 'post_status ASC, ' . $orderby;
});

// Disable "texturization" of the text -- i.e. no curly quotes and the like.
add_filter('run_wptexturize', '__return_false');

// I wanted to redirect to a page, but keeping the 404 intact and not sending a
// 302 is proving troublesome. `wp_redirect()` only allows status codes in the
// 300s or it would be the play. Perhaps I need to copy its code and adjust...
add_action('template_redirect', function () {
    if (is_404()) {
        echo file_get_contents(CHILD_DIR . '/404.txt');
        exit;
    }
}, 99);

// Do various content things here...
add_filter('the_content', function ($content) {
    if (is_admin()) return $content;

    // Since texturization is disabled above, we get no ellipses.
    $content = str_replace('...', '&hellip;', $content);

    // WPE fucks inline code that links somewhere, so let's undo that.
    // $content = preg_replace('/<code>&lt;a(.+?)&gt;/', '<a$1><code>', $content);
    // $content = str_replace('&lt;/a&gt;</code>', '</code></a>', $content);
    // $content = str_replace('=&quot;', '="', $content);
    // $content = str_replace('&quot;>', '">', $content);

    // They also fuck article tags even when put into code tags.
    $content = str_replace('<article><code></code>', '<code>&lt;article></code>', $content);

    // Maybe double em dashes are cool? Don't know if browsers or fonts use it.
    return str_replace(' -- ', ' ⸺ ', $content);
});

// Output any per-post CSS after the content.
add_filter('the_content', function ($content) {
    if (! is_singular())                  return $content;
    if (! $css = get_field('custom_css')) return $content;

    return "{$content}\n<style>{$css}</style>";
});

// @@ Adjust post text on save for shortcuts? For instance, `w:Thing` could be-
// come a Wikipedia link to Thing's page. The function with either need to do a
// check for the content first or disable itself to prevent infinite loops.
add_action('disabled__save_post', function ($pid, $post) {
    $content = $post->post_content;
    $content = preg_replace(';w:([A-Za-z0-9_-]+);', 'https://en.wikipedia.org/wiki/$1', $content);
    $post->post_content = $content;

    wp_update_post($post, false, false);
}, 99, 2);

// No featured images in archive views.
add_filter('twenty_twenty_one_can_show_post_thumbnail', function ($allowed) {
    return (! is_singular()) ? false : $allowed;
});

// Output any per-post JS way down at the bottom.
add_action('wp_footer', function () {
    if (! is_singular())                return;
    if (! $js = get_field('custom_js')) return;

?>
    <script>
        (function ($) { <?= $js ?> })(jQuery);
    </script>
<?php
}, 99);

// Test shit here.
add_action('wp_footer', function () {
    if (! current_user_can('administrator')) return;
});
