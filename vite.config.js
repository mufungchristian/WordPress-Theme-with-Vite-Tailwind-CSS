import { defineConfig } from 'vite';
import purgecss from 'vite-plugin-purgecss';
import liveReload from 'vite-plugin-live-reload';
import path from 'path';
import tailwindcss from '@tailwindcss/vite'


export default defineConfig(({ mode }) => {
  const isProduction = mode === 'production'; // Automatically Determine if the app is in production mode

  return {
    base: isProduction ? './' : './', // Base URL for assets
    build: {
      outDir: 'bundle', // Output directory for build
      manifest: 'manifest.json', // Ensure manifest is generated in the output directory
      rollupOptions: {
        input: {
          main: './src/main.js', // Entry point for the main JavaScript file
        },
        output: {
          entryFileNames: 'js/[name].min.js', // Output JS file names
          assetFileNames: (assetInfo) => {
            if (/\.(woff|woff2|eot|ttf|otf)$/.test(assetInfo.name)) {
              return 'fonts/[name][extname]'; // Place font files in the 'fonts' directory
            }
            if (/\.(css)$/.test(assetInfo.name)) {
              return 'css/[name].min.css'; // Ensure CSS files are placed in the 'css' directory
            }
            return '[name].[ext]'; // Default fallback
          },
        },
      },
      cssCodeSplit: true, // Ensure CSS is split per entry point
    },
    css: {
      transformer: 'lightningcss', // Use LightningCSS for CSS processing
      lightningcss: {
        minify: true, // Minify the CSS
      },
    },
    resolve: {
      alias: {
        '@': path.resolve(__dirname, 'src'),
      },
    },
    plugins: [
      isProduction && purgecss(purgecssConfig()), // PurgeCSS for production builds
      liveReload(['./**/*.php', './**/*.css', './**/*.js', 'bundle/**/*']), // Watch all PHP files for changes
      tailwindcss(), // Tailwind CSS plugin
    ],
    server: {
      port: 3000,
      strictPort: true,
      cors: true,
      origin: 'http://localhost:3000',
      hmr: {
        host: 'localhost',
        protocol: 'ws',
      },
    },
  };
});

/**
 * PurgeCSS Configuration function
 */
function purgecssConfig() {
  return {
    content: [
      './**/*.php',          // Include PHP files
      './src/**/*.js',        // Include JavaScript files
      './plugins/**/*.php'    // Include plugin PHP files
    ],
    safelist: {
      standard: ['is-active', 'has-dropdown', 'active'], // Explicitly whitelist specific classes
      deep: [
        /^wp-/,
        /^mark$/,
      ],         // Whitelist all classes starting with "wp-"
      patterns: [
        /has-black-color/,
        /mark/
      ],
      greedy: [/font-/],       // Whitelist all classes starting with "font-"
    },
    rejected: true,           // Log rejected selectors for debugging
  };
}