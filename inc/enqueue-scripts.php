<?php
/**
 * WordPress Development functions
 */
function enqueue_vite_assets() {
    $dev_mode = true; // Set False when Production

    // Only check for dev server when in local environment
    if ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_NAME'] === '127.0.0.1') {
        // Check if Vite dev server is running
        $vite_dev_server = @fsockopen("localhost", 3000, $errno, $errstr, 1);
        if ($vite_dev_server) {
            fclose($vite_dev_server);
            $dev_mode = true;
        }
    }

    if ($dev_mode) {
        add_action('wp_head', function () {
            echo '<script type="module" crossorigin src="http://localhost:3000/@vite/client"></script>';
        });

        // Enqueue common assets
        enqueue_dev_assets('main', 'src/main.css', 'src/main.js');
        enqueue_dev_assets('background', null, 'src/background.js');
        
        // Page-specific assets
        $page_handle = is_front_page() || is_home() ? 'homepage' : 'single';
        enqueue_dev_assets($page_handle, "src/{$page_handle}.css", "src/{$page_handle}.js");

        // Add type="module" to scripts
        add_filter('script_loader_tag', function ($tag, $handle, $src) {
            return strpos($handle, '-js') !== false 
                ? '<script type="module" src="' . esc_url($src) . '"></script>'
                : $tag;
        }, 10, 3);

    } else {
        $manifest_path = get_template_directory() . '/bundle/manifest.json';
        
        if (file_exists($manifest_path)) {
            $manifest = json_decode(file_get_contents($manifest_path), true);
            
            if ($manifest === null) {
                error_log('Error parsing manifest.json: ' . json_last_error_msg());
                return;
            }
            
            $template_dir_uri = get_template_directory_uri();

            // Debug output
            error_log('Template Directory URI: ' . $template_dir_uri);
            error_log('Loading production assets from manifest');

            // Enqueue common assets
            enqueue_prod_assets('src/main.js', $manifest, $template_dir_uri);
            enqueue_prod_assets('src/background.js', $manifest, $template_dir_uri);
            
            // Page-specific assets
            $page_entry = is_front_page() || is_home() ? 'src/homepage.js' : 'src/single.js';
            enqueue_prod_assets($page_entry, $manifest, $template_dir_uri);
        } else {
            error_log('Manifest file not found at: ' . $manifest_path);
        }
    }
}
add_action('wp_enqueue_scripts', 'enqueue_vite_assets');


/**
 * Enqueue assets for development mode.
 */
function enqueue_dev_assets($handle, $css_path = null, $js_path = null) {
    if ($css_path) {
        wp_enqueue_style($handle . '-css', 'http://localhost:3000/' . $css_path);
    }
    if ($js_path) {
        wp_enqueue_script($handle . '-js', 'http://localhost:3000/' . $js_path, [], null, true);
    }
}

/**
 * Enqueue assets for production mode.
 */
function enqueue_prod_assets($entry, $manifest, $template_dir_uri) {
    if (!isset($manifest[$entry])) return;
    
    $asset = $manifest[$entry];
    
    // Handle JavaScript
    if (isset($asset['file'])) {
        wp_enqueue_script(
            $entry, 
            $template_dir_uri . '/bundle/' . $asset['file'],
            [],
            null,
            true
        );
    }
    
    // Handle CSS
    if (isset($asset['css'])) {
        foreach ($asset['css'] as $index => $cssFile) {
            wp_enqueue_style(
                $entry . '-style-' . $index,
                $template_dir_uri . '/bundle/' . $cssFile,
                [],
                null
            );
        }
    }

    // Handle imported assets
    if (isset($asset['imports'])) {
        foreach ($asset['imports'] as $import) {
            if (isset($manifest[$import]['file'])) {
                wp_enqueue_script(
                    $import,
                    $template_dir_uri . '/bundle/' . $manifest[$import]['file'],
                    [],
                    null,
                    true
                );
            }
        }
    }
}

// Add this debug function at the bottom of the file
function debug_vite_manifest() {
    if (is_admin()) return;
    
    $manifest_path = get_template_directory() . '/bundle/manifest.json';
    if (file_exists($manifest_path)) {
        error_log('Manifest exists at: ' . $manifest_path);
        $manifest = json_decode(file_get_contents($manifest_path), true);
        error_log('Manifest content: ' . print_r($manifest, true));
    } else {
        error_log('Manifest file not found at: ' . $manifest_path);
    }
}
add_action('init', 'debug_vite_manifest');