import { resolve } from 'path'
import { defineConfig } from 'vite'

// The website embed: a single classic script, since other origins load it
// with a plain <script src> (module scripts would need CORS on static files).
// Runs after the app build, which empties js/ first.
export default defineConfig({
	build: {
		outDir: 'js',
		emptyOutDir: false,
		copyPublicDir: false,
		lib: {
			entry: resolve('src', 'embed', 'attendance-embed.js'),
			formats: ['iife'],
			name: 'AttendanceEmbed',
			fileName: () => 'attendance-embed.js',
		},
	},
})
